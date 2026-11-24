<?php

namespace App\Services\Reseller;

use App\Models\Admin;
use App\Models\Reseller;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerPayoutRequest;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Payouts reserve specific commission entries (status payout_requested) under a reseller lock, so concurrent
 * requests can't withdraw the same commission twice. Rejection/failure releases them. "Paid" only after a
 * confirmed bank/UPI reference is recorded.
 */
class PayoutService
{
    public function __construct(private CommissionService $commissions, private AuditLogger $audit, private Notifier $notifier) {}

    public function request(Reseller $reseller): ResellerPayoutRequest
    {
        return DB::transaction(function () use ($reseller) {
            Reseller::whereKey($reseller->id)->lockForUpdate()->first();
            if (ResellerPayoutRequest::where('reseller_id', $reseller->id)->whereIn('status', ['requested', 'under_review', 'approved', 'processing'])->exists()) {
                throw ValidationException::withMessages(['payout' => 'You already have a payout request in progress.']);
            }
            $profile = $reseller->payoutProfile;
            if (! $profile || (! $profile->account_number && ! $profile->upi_id)) {
                throw ValidationException::withMessages(['payout' => 'Add your payout bank details first.']);
            }
            $entries = ResellerCommissionTransaction::where('reseller_id', $reseller->id)->where('status', 'available')
                ->whereIn('entry_type', ['earning', 'adjustment'])->whereNull('reseller_payout_request_id')->lockForUpdate()->get();
            $available = $this->commissions->availableBalance($reseller);
            $min = Setting::int('reseller.min_payout', 50000);
            if ($available < $min) {
                throw ValidationException::withMessages(['payout' => 'Minimum payout is '.inr($min).'. Available: '.inr($available).'.']);
            }
            [$gst, $tds] = $this->taxes($reseller, $available);
            $req = ResellerPayoutRequest::create([
                'reseller_id' => $reseller->id, 'gross_amount' => $available, 'gst_amount' => $gst, 'tds_amount' => $tds,
                'net_amount' => $available + $gst - $tds, 'status' => 'requested',
            ]);
            ResellerCommissionTransaction::whereIn('id', $entries->pluck('id'))->update(['status' => 'payout_requested', 'reseller_payout_request_id' => $req->id]);
            // Reversals of reserved earnings move with them.
            ResellerCommissionTransaction::where('entry_type', 'reversal')->whereIn('parent_id', $entries->pluck('id'))->update(['reseller_payout_request_id' => $req->id]);
            $this->notifier->send('payout_requested', Admin::whereHas('role', fn ($q) => $q->where('is_super', true))->first(), ['reseller' => $reseller->company_name, 'amount' => inr($available)], "payout_req:{$req->id}");

            return $req;
        });
    }

    /**
     * Configurable, CA-approved tax treatment. Rates are settings, never hardcoded:
     *  reseller.commission_gst_rate (applies only to GST-registered resellers), reseller.tds_rate, reseller.tds_threshold.
     */
    public function taxes(Reseller $reseller, int $gross): array
    {
        $gst = $reseller->gst_registered ? Money::percentOf($gross, (string) Setting::get('reseller.commission_gst_rate', 0)) : 0;
        $tdsRate = (string) Setting::get('reseller.tds_rate', 0);
        $threshold = Setting::int('reseller.tds_threshold', 0);
        $fyPaid = (int) ResellerPayoutRequest::where('reseller_id', $reseller->id)->where('status', 'paid')
            ->where('paid_at', '>=', \App\Support\FinancialYear::bounds(\App\Support\FinancialYear::code(now()))[0])->sum('gross_amount');
        $tds = ($fyPaid + $gross) > $threshold ? Money::percentOf($gross, $tdsRate) : 0;

        return [$gst, $tds];
    }

    public function transition(ResellerPayoutRequest $req, string $to, Admin $admin, ?string $reference = null, ?string $notes = null): void
    {
        $allowed = [
            'requested' => ['under_review', 'approved', 'rejected', 'cancelled'],
            'under_review' => ['approved', 'rejected'],
            'approved' => ['processing', 'paid', 'rejected'],
            'processing' => ['paid', 'failed'],
        ];
        if (! in_array($to, $allowed[$req->status] ?? [], true)) {
            throw new \DomainException("Cannot move payout from {$req->status} to {$to}.");
        }
        if ($to === 'paid' && ! $reference) {
            throw ValidationException::withMessages(['payment_reference' => 'A UTR / transaction reference is required to mark as paid.']);
        }
        if (in_array($to, ['approved', 'processing', 'paid'], true) && ! $req->reseller->payoutProfile?->verified) {
            throw ValidationException::withMessages(['payout' => 'Verify the reseller\'s bank and tax details first.']);
        }
        DB::transaction(function () use ($req, $to, $admin, $reference, $notes) {
            $before = $req->status;
            $req->update(['status' => $to, 'processed_by' => $admin->id, 'payment_reference' => $reference ?? $req->payment_reference,
                'notes' => $notes ?? $req->notes, 'paid_at' => $to === 'paid' ? now() : $req->paid_at]);
            $entries = fn () => ResellerCommissionTransaction::where('reseller_payout_request_id', $req->id);
            if ($to === 'processing') {
                $entries()->where('status', 'payout_requested')->update(['status' => 'processing']);
            } elseif ($to === 'paid') {
                $entries()->whereIn('status', ['payout_requested', 'processing', 'available'])->update(['status' => 'paid']);
            } elseif (in_array($to, ['rejected', 'failed', 'cancelled'], true)) {
                // Release the reserved commission back to the available balance.
                $entries()->whereIn('status', ['payout_requested', 'processing'])->update(['status' => 'available']);
                $entries()->update(['reseller_payout_request_id' => null]);
            }
            $this->audit->log('payout.'.$to, $req, ['status' => $before], ['status' => $to, 'reference' => $reference], $notes);
            $key = ['approved' => 'payout_approved', 'paid' => 'payout_paid', 'failed' => 'payout_failed', 'rejected' => 'payout_failed'][$to] ?? null;
            if ($key) {
                $this->notifier->send($key, $req->reseller->users()->first(), ['amount' => inr($req->net_amount), 'reference' => $reference, 'notes' => $notes], "payout_{$to}:{$req->id}");
            }
        });
    }
}
