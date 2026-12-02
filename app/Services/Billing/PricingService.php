<?php

namespace App\Services\Billing;

use App\Models\AiAllowancePackage;
use App\Models\Order;
use App\Models\PhysicalProduct;
use App\Models\Reseller;
use App\Models\ResellerPlanPrice;
use App\Models\ResellerProductDiscount;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Support\Money;

/** Every price comes from the database at checkout time and is snapshotted on the order. */
class PricingService
{
    public function planPrice(SubscriptionPlan $plan): int
    {
        if ($plan->offer_price !== null && $this->offerLive($plan)) {
            return $plan->offer_price;
        }

        return $plan->regular_price;
    }

    public function offerLive(SubscriptionPlan $plan): bool
    {
        if ($plan->offer_starts_at && $plan->offer_starts_at->isFuture()) {
            return false;
        }
        if ($plan->offer_ends_at && $plan->offer_ends_at->isPast()) {
            return false;
        }

        return $plan->offer_customer_limit === null || $plan->offer_customers_used < $plan->offer_customer_limit;
    }

    /** Introductory/limited plans: only for accounts that have never paid before, while the counter allows. */
    public function planAvailableTo(SubscriptionPlan $plan, ?int $businessAccountId): bool
    {
        if (! $plan->is_active) {
            return false;
        }
        if ($plan->offer_customer_limit === null) {
            return true;
        }
        if (! $this->offerLive($plan)) {
            return false;
        }

        return ! $businessAccountId || ! Order::where('business_account_id', $businessAccountId)->whereIn('status', ['paid', 'fulfilled', 'partially_refunded'])->exists();
    }

    public function productPrice(PhysicalProduct $p): int
    {
        return $p->offer_price ?? $p->regular_price;
    }

    public function aiPackagePrice(AiAllowancePackage $p): int
    {
        return $p->price;
    }

    /**
     * Reseller pays on behalf of a customer: their product-wise discount is taken off the GST-inclusive
     * customer price up front (paise). Percent → % of the price; fixed → ₹ per unit. Never more than the price.
     * A renewal gets no discount when the reseller's discount for that plan is marked "not on renewals".
     *
     * @param  string  $itemType  order item type (subscription_new | subscription_renewal | additional_qr | ai_package | acrylic_stand)
     */
    public function resellerDiscount(Reseller $reseller, string $itemType, int $itemId, int $unitPrice, int $qty = 1): int
    {
        $d = ResellerProductDiscount::forItem($reseller->id, $itemType, $itemId);
        if (! $d || ($itemType === 'subscription_renewal' && ! $d->applies_to_renewal)
            || ($itemType === 'subscription_renewal' && ! $reseller->renewal_commission_enabled)) {
            return 0;
        }
        $gross = $unitPrice * $qty;
        $amount = $d->discount_type === 'percent'
            ? Money::percentOf($gross, $d->value)
            : Money::fromRupees(number_format((float) $d->value, 2, '.', '')) * $qty;

        return max(0, min($amount, $gross));
    }

    /** Wholesale price for a reseller on its assigned pricing profile (effective-dated). */
    public function wholesale(Reseller $reseller, string $itemType, int $itemId, int $qty = 1): ?int
    {
        if (! $reseller->reseller_pricing_profile_id) {
            return null;
        }
        $today = now()->toDateString();
        $row = ResellerPlanPrice::where('reseller_pricing_profile_id', $reseller->reseller_pricing_profile_id)
            ->where('item_type', $itemType)->where('item_id', $itemId)
            ->where('effective_from', '<=', $today)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $today))
            ->where('min_quantity', '<=', $qty)
            ->orderByDesc('min_quantity')->orderByDesc('effective_from')->first();

        return $row?->wholesale_price;
    }

    /** @return array<int,array{code:string,name:string,plan_code:string,product_slug:string,price:int,limited:bool}> */
    public function combos(): array
    {
        return array_values(array_filter((array) Setting::get('commerce.combos', []), fn ($c) => ($c['active'] ?? true)));
    }
}
