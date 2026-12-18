<?php

namespace App\Services\Billing;

use App\Models\Admin;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\PhysicalOrder;
use App\Models\Refund;
use App\Models\Subscription;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\Payments\RazorpayGateway;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\WalletService;
use App\Services\Tax\TaxService;
use App\Services\Whatsapp\WhatsappCredits;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Refund workflow: request → approve → gateway refund (or wallet credit) → verify → credit note
 * → entitlement adjustment → commission reversal → notify. Original invoices/payments are never altered
 * except their running "credited/refunded" counters.
 */
class RefundService
{
    public function __construct(
        private RazorpayGateway $gateway,
        private DocumentSequence $sequence,
        private TaxService $tax,
        private CommissionService $commissions,
        private WalletService $wallet,
        private AuditLogger $audit,
        private Notifier $notifier,
    ) {}

    /** @param array<int,int> $itemAmounts order_item_id => GST-inclusive amount to refund */
    public function request(Order $order, array $itemAmounts, string $reason, Admin $admin, bool $revokeEntitlement = true): Refund
    {
        return DB::transaction(function () use ($order, $itemAmounts, $reason, $admin, $revokeEntitlement) {
            $order = Order::whereKey($order->id)->lockForUpdate()->with('items')->first();
            if (! in_array($order->status, ['fulfilled', 'paid', 'partially_refunded'], true)) {
                throw ValidationException::withMessages(['refund' => 'Only paid orders can be refunded.']);
            }
            $alloc = [];
            $total = 0;
            foreach ($itemAmounts as $itemId => $amount) {
                $item = $order->items->firstWhere('id', (int) $itemId);
                $amount = (int) $amount;
                if (! $item || $amount <= 0) {
                    continue;
                }
                $already = Refund::where('order_id', $order->id)->whereNotIn('status', ['rejected', 'failed'])->get()
                    ->sum(fn ($r) => collect($r->item_allocation)->where('order_item_id', $item->id)->sum('amount'));
                if ($amount + $already > $item->total_amount) {
                    throw ValidationException::withMessages(['refund' => "Refund exceeds the refundable amount for \"{$item->description}\"."]);
                }
                $alloc[] = ['order_item_id' => $item->id, 'amount' => $amount];
                $total += $amount;
            }
            if ($total <= 0 || $total + $order->refunded_amount > $order->total_amount) {
                throw ValidationException::withMessages(['refund' => 'Invalid refund amount.']);
            }

            $refund = Refund::create([
                'order_id' => $order->id, 'payment_id' => $order->payments()->where('status', '!=', 'failed')->latest()->value('id'),
                'amount' => $total, 'item_allocation' => $alloc, 'status' => 'requested', 'reason' => $reason,
                'revoke_entitlement' => $revokeEntitlement, 'requested_by_admin' => $admin->id,
            ]);
            $order->physicalOrder?->update(['status' => 'refund_requested']);
            $owner = $this->payer($order);
            $this->notifier->send('refund_requested', $owner, ['name' => $owner?->name, 'order' => $order->number, 'amount' => inr($total)], "refund_req:{$refund->id}");

            return $refund;
        });
    }

    public function approveAndProcess(Refund $refund, Admin $approver): Refund
    {
        if ($refund->status !== 'requested') {
            throw new \DomainException('Refund is not awaiting approval.');
        }
        $refund->update(['status' => 'approved', 'approved_by' => $approver->id]);
        $order = $refund->order;

        if ($order->payment_method === 'wallet') {
            $this->wallet->credit($order->reseller, $refund->amount, 'refund', $refund, 'refund:'.$refund->id, 'Refund for '.$order->number);

            return $this->complete($refund, null);
        }
        $payment = $refund->payment;
        if (! $payment) {
            throw new \DomainException('No captured payment found for this order.');
        }
        $refund->update(['status' => 'processing']);
        $rz = $this->gateway->refund($payment->gateway_payment_id, $refund->amount, ['refund_id' => (string) $refund->id]);
        $refund->update(['gateway_refund_id' => $rz['id']]);
        if (($rz['status'] ?? '') === 'processed') {
            return $this->complete($refund, $rz);
        }

        return $refund; // refund.processed webhook completes it
    }

    public function complete(Refund $refund, ?array $gatewayEntity): Refund
    {
        return DB::transaction(function () use ($refund) {
            $refund = Refund::whereKey($refund->id)->lockForUpdate()->first();
            if ($refund->status === 'processed') {
                return $refund;
            }
            $order = Order::whereKey($refund->order_id)->lockForUpdate()->with('items')->first();
            $refund->update(['status' => 'processed', 'processed_at' => now()]);
            $order->increment('refunded_amount', $refund->amount);
            $order->update(['status' => $order->refunded_amount >= $order->total_amount ? 'refunded' : 'partially_refunded']);
            if ($refund->payment) {
                $p = $refund->payment;
                $p->increment('refunded_amount', $refund->amount);
                $p->update(['status' => $p->refunded_amount >= $p->amount ? 'refunded' : 'partially_refunded']);
            }
            if ($invoice = $order->invoice) {
                $this->creditNote($invoice, $refund);
            }
            if ($refund->revoke_entitlement) {
                $this->adjustEntitlements($order, $refund);
            }
            $this->commissions->reverseForRefund($refund);
            if ($po = $order->physicalOrder) {
                $po->update(['status' => $order->status === 'refunded' ? 'refunded' : 'partially_refunded']);
            }
            $this->audit->log('refund.processed', $refund, null, ['amount' => $refund->amount, 'order' => $order->number]);
            $owner = $this->payer($order);
            DB::afterCommit(fn () => $this->notifier->send('refund_processed', $owner, ['name' => $owner?->name, 'order' => $order->number, 'amount' => inr($refund->amount)], "refund_done:{$refund->id}"));

            return $refund;
        });
    }

    /** GST credit note against the original invoice, proportional per line (taxable & tax reversed exactly). */
    private function creditNote(Invoice $invoice, Refund $refund): CreditNote
    {
        $prefix = $this->tax->company()->credit_note_prefix ?: 'CN';
        $seq = $this->sequence->next($prefix);
        $cn = CreditNote::create([
            'number' => $seq['number'], 'financial_year' => $seq['fy'], 'invoice_id' => $invoice->id, 'refund_id' => $refund->id,
            'reason' => $refund->reason, 'supplier_snapshot' => $invoice->supplier_snapshot, 'recipient_snapshot' => $invoice->recipient_snapshot,
            'issued_at' => now(), 'is_gst_adjustment' => true,
        ]);
        $sum = array_fill_keys(['gross_amount', 'taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'total_amount'], 0);
        foreach ($refund->item_allocation as $a) {
            $ii = $invoice->items->firstWhere('order_item_id', $a['order_item_id']);
            if (! $ii) {
                continue;
            }
            $ratio = fn (int $v) => Money::divRound($v * $a['amount'], max(1, $ii->total_amount));
            $taxable = $ratio($ii->taxable_amount);
            $cgst = $ratio($ii->cgst_amount);
            $igst = $ratio($ii->igst_amount);
            $sgst = $a['amount'] - $taxable - $cgst - $igst; // remainder keeps the line exactly reconciled
            if ((int) $ii->sgst_amount === 0) {
                $taxable += $sgst;
                $sgst = 0;
            }
            $row = ['gross_amount' => $a['amount'], 'taxable_amount' => $taxable, 'cgst_amount' => $cgst, 'sgst_amount' => $sgst, 'igst_amount' => $igst, 'total_amount' => $a['amount']];
            $cn->items()->create($row + ['invoice_item_id' => $ii->id, 'description' => $ii->description, 'hsn_sac' => $ii->hsn_sac, 'gst_rate' => $ii->gst_rate]);
            foreach ($sum as $k => $_) {
                $sum[$k] += $row[$k];
            }
        }
        // Totals are written once at creation-time semantics: CreditNote is immutable except pdf_path,
        // so build totals via a raw update inside the same transaction before anyone can read it.
        DB::table('credit_notes')->where('id', $cn->id)->update($sum);
        $credited = $invoice->credited_amount + $sum['total_amount'];
        $invoice->update(['credited_amount' => $credited, 'status' => $credited >= $invoice->total_amount ? 'fully_credited' : 'partially_credited']);

        return $cn->fresh();
    }

    /** Whoever paid is told about the refund; a customer never hears about its reseller's purchases. */
    private function payer(Order $order)
    {
        return $order->purchaser_type === 'reseller' ? $order->reseller?->users()->first() : $order->businessAccount?->owner;
    }

    private function adjustEntitlements(Order $order, Refund $refund): void
    {
        foreach ($refund->item_allocation as $a) {
            $item = $order->items->firstWhere('id', $a['order_item_id']);
            if (! $item) {
                continue;
            }
            $full = $a['amount'] >= $item->total_amount;
            if (in_array($item->item_type, ['subscription_new', 'subscription_renewal', 'additional_qr'], true) && $item->subscription_id && $full) {
                $sub = Subscription::whereKey($item->subscription_id)->lockForUpdate()->first();
                $days = (int) $sub->snapshot('duration', 0);
                $unit = $sub->snapshot('duration_unit', 'day');
                $newExpiry = match ($unit) {
                    'month' => $sub->expires_at->copy()->subMonthsNoOverflow($days),
                    'year' => $sub->expires_at->copy()->subYearsNoOverflow($days),
                    default => $sub->expires_at->copy()->subDays($days),
                };
                $sub->expires_at = $newExpiry;
                $sub->ai_allowance = max($sub->ai_used, $sub->ai_allowance - (int) $sub->snapshot('ai_allowance', 0));
                if ($newExpiry <= now()) {
                    $sub->transitionTo('expired');
                }
                $sub->save();
            }
            if ($item->item_type === 'ai_package' && $full && $item->subscription_id) {
                $sub = Subscription::whereKey($item->subscription_id)->lockForUpdate()->first();
                $sub->update(['ai_allowance' => max($sub->ai_used + $sub->ai_reserved, $sub->ai_allowance - (int) ($item->meta['generations'] ?? 0) * $item->quantity)]);
            }
            // A fully refunded package, or a fully refunded plan with WhatsApp messages included: what is left can't be used.
            if (in_array($item->item_type, ['whatsapp_package', 'subscription_new', 'subscription_renewal', 'additional_qr'], true) && $full) {
                app(WhatsappCredits::class)->revoke($item);
            }
            if ($item->item_type === 'acrylic_stand' && $order->physicalOrder && in_array($order->physicalOrder->status, ['order_received', 'design_approved', 'refund_requested'], true) && $full) {
                $order->physicalOrder->update(['status' => 'cancelled']);
            }
        }
    }

    public function creditNotePdf(CreditNote $cn): string
    {
        $disk = Storage::disk(config('apollo.documents_disk'));
        if ($cn->pdf_path && $disk->exists($cn->pdf_path)) {
            return $disk->get($cn->pdf_path);
        }
        $pdf = Pdf::loadView('pdf.credit-note', ['cn' => $cn->load('items', 'invoice'), 'words' => \App\Support\AmountInWords::inr($cn->total_amount)])->setPaper('a4')->output();
        $path = 'credit-notes/'.$cn->financial_year.'/'.str_replace('/', '-', $cn->number).'.pdf';
        $disk->put($path, $pdf);
        $cn->update(['pdf_path' => $path]);

        return $pdf;
    }
}
