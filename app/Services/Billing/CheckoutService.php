<?php

namespace App\Services\Billing;

use App\Models\AiAllowancePackage;
use App\Models\ApprovedPrintDesign;
use App\Models\Order;
use App\Models\PhysicalProduct;
use App\Models\Reseller;
use App\Models\ReviewCampaign;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\WhatsappPackage;
use App\Services\Tax\TaxService;
use App\Support\Gst\GstCalculator;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Builds a priced, taxed order entirely server-side. The browser only sends identifiers and quantities.
 *
 * Cart line shapes:
 *   ['type'=>'plan', 'plan_id'=>, 'campaign_id'=>]                 → subscription_new | subscription_renewal | additional_qr
 *   ['type'=>'ai_package', 'package_id'=>, 'campaign_id'=>]
 *   ['type'=>'whatsapp_package', 'whatsapp_package_id'=>]                (for the business account, not one campaign)
 *   ['type'=>'acrylic_stand', 'product_id'=>, 'campaign_id'=>, 'quantity'=>, 'design_id'=>]
 *   ['type'=>'combo', 'code'=>, 'campaign_id'=>, 'design_id'=>]
 *   ['type'=>'extension', 'campaign_id'=>, 'days'=>, 'price'=>]    (admin-created paid extension only)
 *   ['type'=>'wallet_topup', 'amount'=>]                           (reseller only)
 *
 * ctx['reseller_pays'] = true → the reseller pays online for its own customer: the customer price minus the
 * reseller's product-wise discount (taken up front, so no commission is recorded later). Coupons don't apply.
 *
 * GST is optional (Admin → Settings → Tax & invoicing → "Charge GST on sales"). When it is OFF every line is
 * calculated at 0% GST: the customer pays the listed price and no CGST / SGST / IGST is charged.
 */
class CheckoutService
{
    public function __construct(
        private PricingService $pricing,
        private TaxService $tax,
        private CouponService $coupons,
        private GstCalculator $gst,
    ) {}

    /**
     * @param  array{business_account_id:?int,reseller:?Reseller,purchaser:string,channel:string,payment_method:string,coupon?:?string,auto_renew?:bool,admin?:bool,reseller_pays?:bool}  $ctx
     */
    public function build(array $cart, array $billing, ?array $shipping, array $ctx): Order
    {
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }
        if (! empty($ctx['reseller_pays'])) {
            if (! $ctx['reseller'] || ! $ctx['business_account_id'] || ! $ctx['reseller']->ownsCustomer($ctx['business_account_id'])) {
                abort(404);
            }
            $ctx['coupon'] = null;          // the reseller discount replaces coupons
            $ctx['auto_renew'] = false;     // a card mandate can only be set up by the customer
        }
        $lines = [];
        foreach ($cart as $item) {
            array_push($lines, ...$this->resolve($item, $ctx));
        }
        $hasGoods = collect($lines)->contains(fn ($l) => $l['item_type'] === 'acrylic_stand');
        if ($hasGoods) {
            if (! $shipping) {
                throw ValidationException::withMessages(['shipping' => 'A shipping address is required for physical products.']);
            }
            $shippingLine = $this->shippingLine($lines);
            if ($shippingLine['unit_price'] > 0) {
                $lines[] = $shippingLine;
            }
        }

        $pos = GstCalculator::placeOfSupply($billing, $shipping, $hasGoods);
        $company = $this->tax->company();
        $interstate = GstCalculator::isInterstate($company->state_code, $pos);

        // Coupon discount is allocated across eligible lines in proportion to their GST-inclusive value.
        $couponId = null;
        if (! empty($ctx['coupon'])) {
            $eval = $this->coupons->evaluate($ctx['coupon'], array_map(fn ($l) => ['item_type' => $l['item_type'], 'item_id' => $l['item_id'], 'net' => $l['unit_price'] * $l['quantity']], $lines),
                $ctx['business_account_id'], $ctx['reseller']?->id, $ctx['channel'] === 'direct' ? 'direct' : 'reseller');
            $couponId = $eval['coupon']->id;
            $weights = [];
            foreach ($eval['eligible'] as $i) {
                $weights[$i] = $lines[$i]['unit_price'] * $lines[$i]['quantity'];
            }
            foreach (Money::allocate($eval['discount'], $weights) as $i => $d) {
                $lines[$i]['discount'] = ($lines[$i]['discount'] ?? 0) + $d;
            }
        }

        return DB::transaction(function () use ($lines, $billing, $shipping, $ctx, $pos, $interstate, $couponId) {
            $order = Order::create([
                'number' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'business_account_id' => $ctx['business_account_id'],
                'reseller_id' => $ctx['reseller']?->id,
                'purchaser_type' => $ctx['purchaser'],
                'channel' => $ctx['channel'],
                'payment_method' => $ctx['payment_method'],
                'status' => 'pending_payment',
                'billing_snapshot' => $billing,
                'shipping_snapshot' => $shipping,
                'place_of_supply' => $pos,
                'is_interstate' => $interstate,
                'is_b2b' => ! empty($billing['gstin']),
                'coupon_id' => $couponId,
                'auto_renew_requested' => (bool) ($ctx['auto_renew'] ?? false),
            ]);
            $totals = array_fill_keys(['gross_amount', 'discount_amount', 'taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'total_amount'], 0);
            $shippingAmt = 0;
            foreach ($lines as $l) {
                if ($l['item_type'] === 'wallet_topup') {
                    $calc = ['gross_amount' => $l['unit_price'], 'discount_amount' => 0, 'taxable_amount' => $l['unit_price'], 'cgst_amount' => 0, 'sgst_amount' => 0, 'igst_amount' => 0, 'total_amount' => $l['unit_price'], 'gst_rate' => '0.00'];
                    $hsn = null;
                } else {
                    $cat = $this->tax->category($l['tax_category_code']);
                    // GST optional: rateFor() returns 0 when "Charge GST on sales" is switched off.
                    $calc = $this->gst->line($l['unit_price'], $l['quantity'], $this->tax->rateFor($cat), $cat->is_inclusive, $interstate, $l['discount'] ?? 0)->toArray();
                    $hsn = $cat->hsn_sac;
                }
                $order->items()->create([
                    'item_type' => $l['item_type'], 'item_id' => $l['item_id'], 'review_campaign_id' => $l['campaign_id'] ?? null,
                    'subscription_id' => $l['subscription_id'] ?? null, 'description' => $l['description'],
                    'tax_category_code' => $l['tax_category_code'], 'hsn_sac' => $hsn, 'quantity' => $l['quantity'],
                    'unit_price' => $l['unit_price'], 'meta' => $l['meta'] ?? null,
                ] + $calc);
                foreach ($totals as $k => $_) {
                    $totals[$k] += $calc[$k];
                }
                if ($l['item_type'] === 'shipping') {
                    $shippingAmt += $calc['total_amount'];
                }
            }
            $order->update($totals + ['shipping_amount' => $shippingAmt]);

            return $order->load('items');
        });
    }

    private function resolve(array $item, array $ctx): array
    {
        $accountId = $ctx['business_account_id'];
        $reseller = $ctx['reseller'];
        $wallet = $ctx['channel'] === 'reseller_wallet';
        $resellerPays = ! empty($ctx['reseller_pays']);
        $campaign = null;
        if (! empty($item['campaign_id'])) {
            $campaign = ReviewCampaign::where('business_account_id', $accountId)->findOr($item['campaign_id'], fn () => throw ValidationException::withMessages(['cart' => 'Campaign not found.']));
        }
        if ($resellerPays && ! in_array($item['type'], ['plan', 'whatsapp_package', 'acrylic_stand'], true)) {
            throw ValidationException::withMessages(['cart' => 'Only subscriptions, renewals, WhatsApp packages and acrylic stands can be paid for a customer here.']);
        }

        switch ($item['type']) {
            case 'plan':
                $plan = SubscriptionPlan::where('is_active', true)->findOrFail($item['plan_id']);
                if (! $campaign) {
                    throw ValidationException::withMessages(['cart' => 'Choose the QR campaign this plan is for.']);
                }
                $hadPaid = Subscription::where('review_campaign_id', $campaign->id)->where('is_trial', false)->whereIn('source', ['direct', 'reseller_wallet'])->exists();
                if ($hadPaid && $plan->offer_customer_limit !== null) {
                    // Limited introductory plans renew at the configured regular plan.
                    $plan = SubscriptionPlan::where('code', Setting::get('commerce.intro_renews_as_plan_code', 'annual'))->firstOrFail();
                }
                if (! $hadPaid && ! $this->pricing->planAvailableTo($plan, $accountId)) {
                    throw ValidationException::withMessages(['cart' => "{$plan->name} is not available for this account."]);
                }
                if ($wallet && ! $plan->reseller_eligible) {
                    throw ValidationException::withMessages(['cart' => "{$plan->name} cannot be purchased through a reseller wallet."]);
                }
                $price = $wallet ? $this->requireWholesale($reseller, 'plan', $plan->id) : $this->pricing->planPrice($plan);
                if (isset($item['authorized_amount']) && ! empty($ctx['system'])) {
                    $price = (int) $item['authorized_amount']; // auto-renew charges exactly what the customer authorised
                }
                $type = $plan->kind === 'additional_qr' && ! $hadPaid ? 'additional_qr' : ($hadPaid ? 'subscription_renewal' : 'subscription_new');
                $line = [
                    'item_type' => $type, 'item_id' => $plan->id, 'campaign_id' => $campaign->id,
                    'description' => "{$plan->name} — Apollo Review subscription ({$plan->duration} {$plan->duration_unit}s) for QR \"{$campaign->name}\"",
                    'tax_category_code' => $plan->tax_category_code, 'quantity' => 1, 'unit_price' => $price,
                    'meta' => ['plan_code' => $plan->code, 'plan_name' => $plan->name, 'regular_price' => $plan->regular_price, 'whatsapp_messages' => (int) ($plan->whatsapp_messages ?? 0)],
                ];
                if ($resellerPays) {
                    $discount = $this->pricing->resellerDiscount($reseller, $type, $plan->id, $price);
                    $line['discount'] = $discount;
                    $line['meta'] += ['paid_by_reseller' => true, 'reseller_discount' => $discount];
                }

                return [$line];

            case 'ai_package':
                $pkg = AiAllowancePackage::where('is_active', true)->findOrFail($item['package_id']);
                $sub = $campaign ? app(\App\Services\Subscription\EntitlementService::class)->currentFor($campaign) : null;
                if (! $sub || $sub->is_trial) {
                    throw ValidationException::withMessages(['cart' => 'AI packages can be added to an active paid subscription.']);
                }
                $price = $wallet ? $this->requireWholesale($reseller, 'ai_package', $pkg->id) : $this->pricing->aiPackagePrice($pkg);

                return [['item_type' => 'ai_package', 'item_id' => $pkg->id, 'campaign_id' => $campaign->id, 'subscription_id' => $sub->id,
                    'description' => "{$pkg->name} — {$pkg->generations} additional AI review generations", 'tax_category_code' => 'ai_allowance',
                    'quantity' => 1, 'unit_price' => $price, 'meta' => ['generations' => $pkg->generations]]];

            case 'whatsapp_package':
                $pkg = WhatsappPackage::onSale()->find($item['whatsapp_package_id'] ?? 0);
                if (! $pkg || ! $accountId || ($ctx['purchaser'] === 'reseller' && ! $pkg->reseller_eligible)) {
                    throw ValidationException::withMessages(['cart' => 'This WhatsApp package is not available any more. Please choose another one.']);
                }
                $price = $wallet ? $this->requireWholesale($reseller, 'whatsapp_package', $pkg->id) : $pkg->price;
                $discount = $resellerPays ? $this->pricing->resellerDiscount($reseller, 'whatsapp_package', $pkg->id, $price) : 0;

                // Everything needed after payment is copied here, so later changes to the package do not matter.
                return [['item_type' => 'whatsapp_package', 'item_id' => $pkg->id,
                    'description' => "{$pkg->name}: ".number_format($pkg->messages)." WhatsApp messages, {$pkg->validityLabel()}", 'tax_category_code' => 'whatsapp_messages',
                    'quantity' => 1, 'unit_price' => $price, 'discount' => $discount,
                    'meta' => ['package_name' => $pkg->name, 'messages' => $pkg->messages, 'validity_days' => $pkg->validity_days]
                        + ($resellerPays ? ['paid_by_reseller' => true, 'reseller_discount' => $discount] : [])]];

            case 'acrylic_stand':
                $product = PhysicalProduct::where('is_available', true)->findOrFail($item['product_id']);
                $qty = (int) ($item['quantity'] ?? 1);
                if ($qty < $product->min_quantity || $qty > $product->max_quantity) {
                    throw ValidationException::withMessages(['quantity' => "Quantity must be between {$product->min_quantity} and {$product->max_quantity}."]);
                }
                $design = $this->design($item, $campaign);
                $price = $wallet ? $this->requireWholesale($reseller, 'physical_product', $product->id, $qty) : $this->pricing->productPrice($product);
                // Reseller paying online for its customer: its stand discount comes off up front (as for plans and WhatsApp packages).
                $discount = $resellerPays ? $this->pricing->resellerDiscount($reseller, 'acrylic_stand', $product->id, $price, $qty) : 0;

                return [['item_type' => 'acrylic_stand', 'item_id' => $product->id, 'campaign_id' => $campaign->id,
                    'description' => "{$product->name} (4×6 in, 3 mm acrylic) with QR for \"{$campaign->name}\"", 'tax_category_code' => $product->tax_category_code,
                    'quantity' => $qty, 'unit_price' => $price, 'discount' => $discount,
                    'meta' => ['design_id' => $design->id, 'shipping_charge' => $product->shipping_charge] + ($resellerPays ? ['paid_by_reseller' => true, 'reseller_discount' => $discount] : [])]];

            case 'combo':
                $combo = collect($this->pricing->combos())->firstWhere('code', $item['code']) ?? throw ValidationException::withMessages(['cart' => 'Offer not found.']);
                $plan = SubscriptionPlan::where('code', $combo['plan_code'])->firstOrFail();
                $product = PhysicalProduct::where('slug', $combo['product_slug'])->firstOrFail();
                $planLines = $this->resolve(['type' => 'plan', 'plan_id' => $plan->id, 'campaign_id' => $campaign?->id], $ctx);
                $standLines = $this->resolve(['type' => 'acrylic_stand', 'product_id' => $product->id, 'campaign_id' => $campaign?->id, 'quantity' => 1, 'design_id' => $item['design_id'] ?? null], $ctx);
                // Bundle price is split across components by standalone value so each keeps its own HSN/SAC & rate.
                [$pPrice, $sPrice] = Money::allocate((int) $combo['price'], [$planLines[0]['unit_price'], $standLines[0]['unit_price']]);
                $planLines[0]['unit_price'] = $pPrice;
                $standLines[0]['unit_price'] = $sPrice;
                $planLines[0]['meta']['combo'] = $standLines[0]['meta']['combo'] = $combo['code'];

                return [$planLines[0], $standLines[0]];

            case 'extension':
                if (empty($ctx['admin'])) {
                    abort(403);
                }
                $sub = Subscription::where('review_campaign_id', $campaign->id)->orderByDesc('expires_at')->firstOrFail();

                return [['item_type' => 'extension', 'item_id' => null, 'campaign_id' => $campaign->id, 'subscription_id' => $sub->id,
                    'description' => "Paid subscription extension — {$item['days']} days for QR \"{$campaign->name}\"", 'tax_category_code' => 'extension',
                    'quantity' => 1, 'unit_price' => Money::fromRupees($item['price']), 'meta' => ['days' => (int) $item['days'], 'additional_ai' => (int) ($item['additional_ai'] ?? 0)]]];

            case 'wallet_topup':
                $amount = Money::fromRupees($item['amount']);
                $min = Setting::int('wallet.min_topup', 100000);
                $max = Setting::int('wallet.max_topup', 50000000);
                if (! $reseller || ! $reseller->wallet_enabled || $amount < $min || $amount > $max) {
                    throw ValidationException::withMessages(['amount' => 'Top-up must be between '.inr($min).' and '.inr($max).'.']);
                }

                return [['item_type' => 'wallet_topup', 'item_id' => null, 'description' => 'Reseller purchasing balance top-up (advance)', 'tax_category_code' => 'wallet_advance', 'quantity' => 1, 'unit_price' => $amount]];
        }
        throw ValidationException::withMessages(['cart' => 'Unsupported item.']);
    }

    private function shippingLine(array $lines): array
    {
        $charge = collect($lines)->where('item_type', 'acrylic_stand')->max(fn ($l) => $l['meta']['shipping_charge'] ?? 0);
        $principal = collect($lines)->firstWhere('item_type', 'acrylic_stand');
        $code = Setting::bool('tax.shipping_follows_principal', true) ? $principal['tax_category_code'] : 'shipping';

        return ['item_type' => 'shipping', 'item_id' => null, 'description' => 'Delivery charges', 'tax_category_code' => $code, 'quantity' => 1, 'unit_price' => (int) $charge];
    }

    private function design(array $item, ?ReviewCampaign $campaign): ApprovedPrintDesign
    {
        if (! $campaign) {
            throw ValidationException::withMessages(['cart' => 'Choose the QR campaign for the stand.']);
        }
        $design = ApprovedPrintDesign::where('review_campaign_id', $campaign->id)->find($item['design_id'] ?? 0);
        if (! $design) {
            throw ValidationException::withMessages(['design' => 'Please preview and approve the stand artwork first.']);
        }

        return $design;
    }

    private function requireWholesale(?Reseller $reseller, string $type, int $id, int $qty = 1): int
    {
        $p = $reseller ? $this->pricing->wholesale($reseller, $type, $id, $qty) : null;
        if ($p === null) {
            throw ValidationException::withMessages(['cart' => 'No wholesale price is configured for this item on your reseller pricing profile.']);
        }

        return $p;
    }
}
