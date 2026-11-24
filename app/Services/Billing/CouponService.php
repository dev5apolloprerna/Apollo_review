<?php

namespace App\Services\Billing;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class CouponService
{
    /**
     * @param  array<int,array{item_type:string,item_id:?int,net:int}>  $lines GST-inclusive nets
     * @return array{coupon:Coupon,discount:int,eligible:int[]} eligible = line indexes the discount applies to
     */
    public function evaluate(string $code, array $lines, ?int $businessAccountId, ?int $resellerId, string $channel): array
    {
        $c = Coupon::where('code', strtoupper(trim($code)))->where('is_active', true)->first();
        $fail = fn ($m) => throw ValidationException::withMessages(['coupon' => $m]);
        if (! $c) {
            $fail('This coupon code is not valid.');
        }
        if (($c->starts_at && $c->starts_at->isFuture()) || ($c->expires_at && $c->expires_at->isPast())) {
            $fail('This coupon is not active.');
        }
        if ($c->usage_limit !== null && $c->times_used >= $c->usage_limit) {
            $fail('This coupon has reached its usage limit.');
        }
        if ($c->reseller_id && $c->reseller_id !== $resellerId) {
            $fail('This coupon is not valid for your account.');
        }
        if ($c->channel && $c->channel !== $channel) {
            $fail('This coupon is not valid for this purchase channel.');
        }
        if ($businessAccountId) {
            $used = CouponUsage::where('coupon_id', $c->id)->where('business_account_id', $businessAccountId)->count();
            if ($used >= $c->per_customer_limit) {
                $fail('You have already used this coupon.');
            }
            if ($c->new_customers_only && Order::where('business_account_id', $businessAccountId)->whereIn('status', ['paid', 'fulfilled'])->exists()) {
                $fail('This coupon is for new customers only.');
            }
        }
        $eligible = [];
        $base = 0;
        foreach ($lines as $i => $l) {
            $typeOk = ! $c->applicable_item_types || in_array($l['item_type'], $c->applicable_item_types, true);
            $planOk = ! $c->applicable_plan_ids || ! str_starts_with($l['item_type'], 'subscription') || in_array($l['item_id'], $c->applicable_plan_ids);
            if ($typeOk && $planOk && $l['item_type'] !== 'shipping') {
                $eligible[] = $i;
                $base += $l['net'];
            }
        }
        if (! $eligible) {
            $fail('This coupon does not apply to the items in your cart.');
        }
        if ($c->min_order && $base < $c->min_order) {
            $fail('Minimum order for this coupon is '.inr($c->min_order).'.');
        }
        $discount = $c->type === 'percent' ? Money::percentOf($base, $c->value) : Money::fromRupees(number_format((float) $c->value, 2, '.', ''));
        if ($c->max_discount) {
            $discount = min($discount, $c->max_discount);
        }

        return ['coupon' => $c, 'discount' => min($discount, $base), 'eligible' => $eligible];
    }

    /** Called at fulfilment under lock — prevents concurrent over-redemption. */
    public function redeem(Order $order): void
    {
        if (! $order->coupon_id || CouponUsage::where('order_id', $order->id)->exists()) {
            return;
        }
        $c = Coupon::whereKey($order->coupon_id)->lockForUpdate()->first();
        if ($c->usage_limit !== null && $c->times_used >= $c->usage_limit) {
            // Payment already captured: honour the price paid, but record the over-limit for review.
            app(\App\Services\AuditLogger::class)->log('coupon.over_limit_redemption', $order, null, ['coupon' => $c->code]);
        }
        $c->increment('times_used');
        CouponUsage::create(['coupon_id' => $c->id, 'order_id' => $order->id, 'business_account_id' => $order->business_account_id, 'discount_amount' => $order->discount_amount]);
    }
}
