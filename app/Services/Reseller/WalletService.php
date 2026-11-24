<?php

namespace App\Services\Reseller;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ReceiptVoucher;
use App\Models\Reseller;
use App\Models\ResellerWalletTransaction;
use App\Services\AuditLogger;
use App\Services\Billing\DocumentSequence;
use App\Services\Tax\TaxService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Closed-loop reseller purchasing balance (Model B). Immutable credit/debit ledger; the balance is never an
 * editable number — it is the running balance_after of the latest row, computed under a reseller row lock.
 * No transfers, no third-party payments, no cash withdrawal.
 */
class WalletService
{
    public function __construct(private AuditLogger $audit, private DocumentSequence $sequence, private TaxService $tax) {}

    public function balance(Reseller $reseller): int
    {
        return (int) (ResellerWalletTransaction::where('reseller_id', $reseller->id)->where('status', 'confirmed')->latest('id')->value('balance_after') ?? 0);
    }

    public function credit(Reseller $reseller, int $amount, string $type, ?Model $reference, string $idempotencyKey, ?string $reason = null, ?int $adminId = null, ?string $supportingRef = null): ResellerWalletTransaction
    {
        return $this->post($reseller, 'credit', $amount, $type, $reference, $idempotencyKey, $reason, $adminId, $supportingRef);
    }

    /** @throws InsufficientBalanceException */
    public function debit(Reseller $reseller, int $amount, string $type, ?Model $reference, string $idempotencyKey, ?string $reason = null, ?int $adminId = null, ?string $supportingRef = null): ResellerWalletTransaction
    {
        return $this->post($reseller, 'debit', $amount, $type, $reference, $idempotencyKey, $reason, $adminId, $supportingRef);
    }

    private function post(Reseller $reseller, string $dir, int $amount, string $type, ?Model $ref, string $key, ?string $reason, ?int $adminId, ?string $supportingRef): ResellerWalletTransaction
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Amount must be positive.');
        }

        return DB::transaction(function () use ($reseller, $dir, $amount, $type, $ref, $key, $reason, $adminId, $supportingRef) {
            Reseller::whereKey($reseller->id)->lockForUpdate()->first(); // serialises all ledger writes for this reseller
            if ($existing = ResellerWalletTransaction::where('idempotency_key', $key)->first()) {
                return $existing;
            }
            $balance = $this->balance($reseller);
            $new = $dir === 'credit' ? $balance + $amount : $balance - $amount;
            if ($new < 0) {
                throw new InsufficientBalanceException('Insufficient wallet balance.');
            }

            return ResellerWalletTransaction::create([
                'reseller_id' => $reseller->id, 'direction' => $dir, 'amount' => $amount, 'balance_after' => $new, 'type' => $type,
                'status' => 'confirmed', 'reference_type' => $ref?->getMorphClass(), 'reference_id' => $ref?->getKey(),
                'idempotency_key' => $key, 'reason' => $reason, 'admin_id' => $adminId, 'supporting_reference' => $supportingRef,
            ]);
        });
    }

    /** Admin adjustment: reason, permission (checked by controller), supporting reference and audit are mandatory. */
    public function adminAdjust(Reseller $reseller, int $adminId, string $direction, int $amount, string $reason, string $supportingRef): ResellerWalletTransaction
    {
        $tx = $this->post($reseller, $direction, $amount, 'adjustment', null, 'adj:'.$reseller->id.':'.uniqid('', true), $reason, $adminId, $supportingRef);
        $this->audit->log('wallet.adjusted', $reseller, null, ['direction' => $direction, 'amount' => $amount, 'balance_after' => $tx->balance_after, 'ref' => $supportingRef], $reason);

        return $tx;
    }

    /** Wallet funding is an advance — a receipt voucher is issued, not a sales invoice. */
    public function issueReceiptVoucher(Order $order, ?Payment $payment): ?ReceiptVoucher
    {
        if (! $payment || ReceiptVoucher::where('payment_id', $payment->id)->exists()) {
            return null;
        }
        $prefix = $this->tax->company()->receipt_prefix ?: 'RV';
        $seq = $this->sequence->next($prefix);

        return ReceiptVoucher::create([
            'number' => $seq['number'], 'financial_year' => $seq['fy'], 'reseller_id' => $order->reseller_id, 'payment_id' => $payment->id,
            'amount' => $order->total_amount, 'recipient_snapshot' => $order->billing_snapshot, 'issued_at' => now(),
        ]);
    }

    /** Reconciliation check: running balances must equal Σcredits − Σdebits. */
    public function reconcile(Reseller $reseller): array
    {
        $credits = (int) ResellerWalletTransaction::where('reseller_id', $reseller->id)->where('status', 'confirmed')->where('direction', 'credit')->sum('amount');
        $debits = (int) ResellerWalletTransaction::where('reseller_id', $reseller->id)->where('status', 'confirmed')->where('direction', 'debit')->sum('amount');

        return ['ledger' => $credits - $debits, 'balance' => $this->balance($reseller), 'ok' => $credits - $debits === $this->balance($reseller)];
    }
}
