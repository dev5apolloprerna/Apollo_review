<?php

namespace App\Services\Reseller;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Models\Reseller;
use App\Models\ResellerCommissionRule;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerProductDiscount;
use App\Models\Setting;
use App\Services\Notifier;
use App\Support\CommissionMath;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Commission engine (Model A).
 *  - Only on verified-paid orders of customers attributed to a commission-enabled reseller.
 *  - Basis = GST-exclusive taxable value after discounts; never GST, shipping, refunds, complimentary grants.
 *  - Orders the reseller paid itself get the discount up front instead (see CheckoutService ctx reseller_pays).
 *  - Rate: the reseller's product-wise discount (set by Admin at onboarding) wins; otherwise the generic
 *    Commission Rules (reseller+plan > reseller > global+plan > global).
 *  - One earning per order item (unique dedupe_key) → repeated webhooks cannot duplicate commission.
 *  - Rate snapshot stored on the entry → later rate changes never alter earned commission.
 *  - Refunds create reversal entries; originals are never deleted.
 */
class CommissionService
{
    private const COMMISSIONABLE = ['subscription_new', 'subscription_renewal', 'additional_qr', 'ai_package', 'whatsapp_package', 'acrylic_stand'];

    public function __construct(private Notifier $notifier) {}

    public function recordForOrder(Order $order): void
    {
        if (! $order->reseller_id || $order->channel !== 'reseller_referral') {
            // Wallet (wholesale) purchases earn margin, not commission — unless explicitly enabled.
            if (! ($order->channel === 'reseller_wallet' && Setting::bool('reseller.commission_on_wallet_orders', false))) {
                return;
            }
        }
        // Reseller paid for its customer online: the product-wise discount was already taken off the price,
        // so no commission is earned on top of it (otherwise the reseller would be paid twice).
        if ($order->purchaser_type === 'reseller' && $order->channel === 'reseller_referral') {
            return;
        }
        $reseller = Reseller::find($order->reseller_id);
        if (! $reseller || ! $reseller->commission_enabled || ! $reseller->isOperational()) {
            return;
        }
        if ($order->coupon && ! $order->coupon->commission_eligible) {
            return;
        }
        $holdDays = Setting::int('reseller.commission_hold_days', 15);

        foreach ($order->items as $item) {
            if (! in_array($item->item_type, self::COMMISSIONABLE, true) || $item->taxable_amount <= 0) {
                continue;
            }
            if ($item->item_type === 'subscription_renewal' && ! $reseller->renewal_commission_enabled) {
                continue;
            }
            $terms = $this->termsFor($reseller, $item);
            if (! $terms) {
                continue;
            }
            $basis = $item->taxable_amount;
            if ($terms['deduct_gateway_fees']) {
                $fee = (int) $order->payments()->where('status', 'captured')->sum(DB::raw('COALESCE(gateway_fee,0)'));
                $basis -= Money::divRound($fee * $item->total_amount, max(1, $order->total_amount));
            }
            $amount = CommissionMath::amount(max(0, $basis), $terms['calc_type'], $terms['value'], $item->quantity);
            if ($amount <= 0) {
                continue;
            }
            try {
                $tx = ResellerCommissionTransaction::create([
                    'reseller_id' => $reseller->id, 'business_account_id' => $order->business_account_id,
                    'order_id' => $order->id, 'order_item_id' => $item->id, 'entry_type' => 'earning',
                    'basis_amount' => $basis, 'amount' => $amount, 'status' => 'pending', 'hold_until' => now()->addDays($holdDays),
                    'rule_snapshot' => $terms['snapshot'] + ['item_type' => $item->item_type, 'calc_type' => $terms['calc_type'], 'value' => (string) $terms['value'],
                        'basis' => 'taxable_after_discount'.($terms['deduct_gateway_fees'] ? '_less_gateway_fees' : '')],
                    'dedupe_key' => 'earn:'.$item->id,
                ]);
            } catch (QueryException) {
                continue; // already recorded
            }
            DB::afterCommit(fn () => $this->notifier->send('reseller_commission_pending', $reseller->users()->first(),
                ['amount' => inr($tx->amount), 'customer' => $order->businessAccount?->name, 'release_on' => $tx->hold_until->format('d M Y')], "comm_pending:{$tx->id}"));
        }
    }

    /**
     * Which rate applies to this order item.
     * 1. Reseller's product-wise discount for this exact product (plan / AI package / stand).
     *    If it exists but is marked "not on renewals", a renewal earns nothing for that product.
     * 2. Otherwise the generic Commission Rules.
     *
     * @return array{calc_type:string,value:string|float,deduct_gateway_fees:bool,snapshot:array}|null
     */
    public function termsFor(Reseller $reseller, OrderItem $item): ?array
    {
        $discount = ResellerProductDiscount::forItem($reseller->id, $item->item_type, $item->item_id);
        if ($discount) {
            if ($item->item_type === 'subscription_renewal' && ! $discount->applies_to_renewal) {
                return null;
            }

            return ['calc_type' => $discount->discount_type, 'value' => $discount->value, 'deduct_gateway_fees' => false,
                'snapshot' => ['source' => 'reseller_product_discount', 'discount_id' => $discount->id]];
        }
        $rule = $this->ruleFor($reseller, $item->item_type, $item->item_id);

        return $rule ? ['calc_type' => $rule->calc_type, 'value' => $rule->value, 'deduct_gateway_fees' => (bool) $rule->deduct_gateway_fees,
            'snapshot' => ['source' => 'commission_rule', 'rule_id' => $rule->id]] : null;
    }

    /** Most specific active, approved rule wins: reseller+plan > reseller > global+plan > global. */
    public function ruleFor(Reseller $reseller, string $itemType, ?int $planId): ?ResellerCommissionRule
    {
        return ResellerCommissionRule::where('item_type', $itemType)->where('is_active', true)->whereNotNull('approved_at')
            ->where(fn ($q) => $q->where('reseller_id', $reseller->id)->orWhereNull('reseller_id'))
            ->where(fn ($q) => $q->whereNull('plan_id')->orWhere('plan_id', $planId))
            ->orderByRaw('reseller_id IS NULL')->orderByRaw('plan_id IS NULL')->orderByDesc('id')->first();
    }

    /** Scheduled: pending → available once the hold period passes (if not reversed). */
    public function releaseHolds(): int
    {
        $n = 0;
        ResellerCommissionTransaction::where('entry_type', 'earning')->where('status', 'pending')->where('hold_until', '<=', now())
            ->each(function ($tx) use (&$n) {
                $autoApprove = Setting::bool('reseller.auto_approve_commissions', true);
                $tx->update(['status' => $autoApprove ? 'available' : 'approved']);
                $n++;
                $this->notifier->send('reseller_commission_approved', $tx->reseller->users()->first(), ['amount' => inr($tx->amount)], "comm_appr:{$tx->id}");
            });

        return $n;
    }

    public function approve(ResellerCommissionTransaction $tx): void
    {
        if (! in_array($tx->status, ['pending', 'on_hold', 'approved'], true)) {
            throw new \DomainException('Only pending/on-hold commissions can be approved.');
        }
        $tx->update(['status' => 'available']);
    }

    public function hold(ResellerCommissionTransaction $tx): void
    {
        if (! in_array($tx->status, ['pending', 'approved', 'available'], true)) {
            throw new \DomainException('This commission cannot be put on hold.');
        }
        $tx->update(['status' => 'on_hold']);
    }

    /** Proportional reversal for full/partial refunds. Already-paid commission becomes a negative available adjustment. */
    public function reverseForRefund(Refund $refund): void
    {
        $alloc = collect($refund->item_allocation ?? []);
        $earnings = ResellerCommissionTransaction::where('order_id', $refund->order_id)->where('entry_type', 'earning')->lockForUpdate()->get();
        foreach ($earnings as $earn) {
            $item = $refund->order->items->firstWhere('id', $earn->order_item_id);
            $refundedGross = (int) ($alloc->firstWhere('order_item_id', $earn->order_item_id)['amount'] ?? 0);
            if (! $item || $refundedGross <= 0) {
                continue;
            }
            $refundedTaxable = Money::divRound($item->taxable_amount * $refundedGross, max(1, $item->total_amount));
            $alreadyReversed = -1 * (int) ResellerCommissionTransaction::where('parent_id', $earn->id)->sum('amount');
            $reverse = min($earn->amount - $alreadyReversed, CommissionMath::reversal($earn->amount, $earn->basis_amount ?: $item->taxable_amount, $refundedTaxable));
            if ($reverse <= 0) {
                continue;
            }
            $paidOut = in_array($earn->status, ['paid', 'payout_requested', 'processing'], true);
            try {
                ResellerCommissionTransaction::create([
                    'reseller_id' => $earn->reseller_id, 'business_account_id' => $earn->business_account_id, 'order_id' => $earn->order_id,
                    'order_item_id' => $earn->order_item_id, 'refund_id' => $refund->id, 'parent_id' => $earn->id,
                    'entry_type' => $paidOut ? 'adjustment' : 'reversal', 'basis_amount' => -$refundedTaxable, 'amount' => -$reverse,
                    // A reversal of unpaid commission is settled immediately; a clawback of paid commission is netted from future payouts.
                    'status' => $paidOut ? 'available' : 'reversed', 'dedupe_key' => "rev:{$refund->id}:{$earn->id}",
                ]);
            } catch (QueryException) {
                continue;
            }
            if (! $paidOut && $reverse >= $earn->amount - $alreadyReversed) {
                $earn->update(['status' => 'reversed']);
            }
            $this->notifier->send('reseller_commission_reversed', $earn->reseller->users()->first(), ['amount' => inr($reverse)], "comm_rev:{$refund->id}:{$earn->id}");
        }
    }

    /**
     * Available balance = available earnings net of reversal/adjustment entries not yet tied to a payout.
     * Partially-reversed earnings count only their remaining value.
     */
    public function availableBalance(Reseller $reseller): int
    {
        $earn = (int) ResellerCommissionTransaction::where('reseller_id', $reseller->id)->where('entry_type', 'earning')->where('status', 'available')->whereNull('reseller_payout_request_id')->sum('amount');
        $partial = (int) ResellerCommissionTransaction::where('reseller_id', $reseller->id)->where('entry_type', 'reversal')
            ->whereIn('parent_id', ResellerCommissionTransaction::where('reseller_id', $reseller->id)->where('status', 'available')->whereNull('reseller_payout_request_id')->select('id'))
            ->sum('amount');
        $adjust = (int) ResellerCommissionTransaction::where('reseller_id', $reseller->id)->where('entry_type', 'adjustment')->where('status', 'available')->whereNull('reseller_payout_request_id')->sum('amount');

        return $earn + $partial + $adjust;
    }

    public function summary(Reseller $reseller): array
    {
        $q = fn () => ResellerCommissionTransaction::where('reseller_id', $reseller->id);

        return [
            'pending' => (int) $q()->where('entry_type', 'earning')->whereIn('status', ['pending', 'on_hold'])->sum('amount'),
            'approved' => (int) $q()->where('entry_type', 'earning')->where('status', 'approved')->sum('amount'),
            'available' => $this->availableBalance($reseller),
            'requested' => (int) $q()->whereIn('status', ['payout_requested', 'processing'])->sum('amount'),
            'paid' => (int) $q()->where('status', 'paid')->sum('amount'),
            'reversed' => -1 * (int) $q()->whereIn('entry_type', ['reversal', 'adjustment'])->sum('amount'),
        ];
    }
}
