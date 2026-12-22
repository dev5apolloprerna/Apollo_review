<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\Order;
use App\Models\Reseller;
use App\Models\SubscriptionPlan;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\PricingService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use App\Services\Subscription\EntitlementService;
use App\Services\Tax\TaxService;
use App\Support\Gstin;
use Illuminate\Http\Request;

/**
 * Reseller pays online (Razorpay — card / UPI / net-banking) for a NEW subscription or a RENEWAL of one of
 * its own customers. Price = customer price − the reseller's product-wise discount. Apollo's invoice is
 * issued to the reseller (who is the payer); the customer's subscription is activated/extended as usual and the
 * QR code becomes downloadable on the customer's setup page.
 *
 * GST details are OPTIONAL: when the reseller has not saved billing details, the invoice uses the reseller's
 * company profile (name, address, state) and is issued as unregistered (no GSTIN).
 */
class CustomerPaymentController extends Controller
{
    private function account(int $id): BusinessAccount
    {
        abort_unless(current_reseller()->ownsCustomer($id), 404);

        return BusinessAccount::findOrFail($id);
    }

    private function ownOrder(Order $order): void
    {
        abort_unless($order->reseller_id === current_reseller()->id && $order->purchaser_type === 'reseller'
            && $order->channel === 'reseller_referral' && $order->business_account_id, 404);
    }

    /** Billing details for the invoice: saved billing profile, or the reseller's own company details (GST optional). */
    public static function billingSnapshot(Reseller $r): array
    {
        $billing = $r->billingProfiles()->where('is_default', true)->first() ?? $r->billingProfiles()->first();
        if ($billing) {
            return TaxService::billingSnapshot($billing);
        }
        $stateCode = str_pad((string) ($r->state_code ?: app(TaxService::class)->company()->state_code), 2, '0', STR_PAD_LEFT);
        $registered = $r->gst_registered && $r->gstin && Gstin::isValid($r->gstin);

        return [
            'legal_name' => $r->company_name, 'gstin' => $registered ? strtoupper($r->gstin) : null, 'is_registered' => $registered,
            'address' => $r->address, 'city' => $r->city, 'state' => $r->state ?: (Gstin::STATES[$stateCode] ?? ''), 'state_code' => $stateCode,
            'pin_code' => $r->pin_code, 'country' => 'India', 'email' => $r->email ?: auth('reseller')->user()?->email, 'mobile' => $r->mobile,
        ];
    }

    public function form(Request $request, int $account, EntitlementService $e, PricingService $pricing)
    {
        $acc = $this->account($account);
        $r = current_reseller();
        $campaigns = $acc->campaigns->each(fn ($c) => $c->setAttribute('subscription', $e->latestFor($c)));
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get()
            ->filter(fn ($p) => $p->offer_customer_limit === null || $pricing->planAvailableTo($p, $acc->id))
            ->each(function ($p) use ($pricing, $r) {
                $price = $pricing->planPrice($p);
                $p->setAttribute('customer_price', $price);
                $p->setAttribute('net_new', $price - $pricing->resellerDiscount($r, $p->kind === 'additional_qr' ? 'additional_qr' : 'subscription_new', $p->id, $price));
                $p->setAttribute('net_renewal', $price - $pricing->resellerDiscount($r, 'subscription_renewal', $p->id, $price));
            });

        return view('reseller.customers.pay', [
            'account' => $acc, 'campaigns' => $campaigns, 'plans' => $plans,
            'selectedCampaign' => $request->integer('campaign') ?: $campaigns->first()?->id,
            'selectedPlan' => $request->integer('plan') ?: null,
            'hasBilling' => $r->billingProfiles()->exists(),
            'billTo' => self::billingSnapshot($r),
        ]);
    }

    public function store(Request $request, int $account, CheckoutService $checkout)
    {
        $acc = $this->account($account);
        $r = current_reseller();
        $data = $request->validate(['plan_id' => 'required|integer', 'campaign_id' => 'required|integer', 'confirm' => 'accepted']);
        $billing = self::billingSnapshot($r);
        if (empty($billing['legal_name']) || empty($billing['state_code'])) {
            return redirect()->route('reseller.profile')->withErrors(['billing' => 'Add your company name and address in Profile first (GST details are optional).']);
        }

        $order = $checkout->build(
            [['type' => 'plan', 'plan_id' => $data['plan_id'], 'campaign_id' => $data['campaign_id']]],
            $billing, null,
            ['business_account_id' => $acc->id, 'reseller' => $r, 'purchaser' => 'reseller', 'channel' => 'reseller_referral',
                'payment_method' => 'gateway', 'reseller_pays' => true],
        );

        return redirect()->route('reseller.customer-payments.pay', $order);
    }

    public function pay(Order $order, PaymentService $payments)
    {
        $this->ownOrder($order);
        if ($order->status !== 'pending_payment') {
            return redirect()->route('reseller.customers.show', $order->business_account_id);
        }
        try {
            $checkout = $payments->startGatewayCheckout($order);
        } catch (PaymentException $e) {
            return redirect()->route('reseller.customers.show', $order->business_account_id)->withErrors(['payment' => $e->getMessage()]);
        }

        return view('reseller.customer-pay', [
            'order' => $order->load('items', 'businessAccount'), 'checkout' => $checkout,
            'callback' => route('reseller.customer-payments.callback', $order), 'user' => auth('reseller')->user(),
        ]);
    }

    public function callback(Request $request, Order $order, PaymentService $payments)
    {
        $this->ownOrder($order);
        $d = $request->validate(['razorpay_payment_id' => 'required|string', 'razorpay_order_id' => 'required|string', 'razorpay_signature' => 'required|string']);
        $ok = $payments->handleCheckoutCallback($order, $d['razorpay_payment_id'], $d['razorpay_order_id'], $d['razorpay_signature']);

        if ($order->items()->where('item_type', 'acrylic_stand')->exists()) {
            return redirect()->route('reseller.sales', 'acrylic_stand')->with('status', $ok
                ? 'Payment received ('.$order->number.'). The acrylic stand order is confirmed; Apollo will print and ship it.'
                : 'Payment is being confirmed. The stand order is confirmed automatically as soon as it is verified.');
        }
        if ($order->items()->where('item_type', 'whatsapp_package')->exists()) {
            return redirect()->route('reseller.customers.whatsapp', $order->business_account_id)->with('status', $ok
                ? 'Payment received ('.$order->number.'). The WhatsApp messages were added to this customer.'
                : 'Payment is being confirmed. The messages are added automatically as soon as it is verified.');
        }

        // After payment → straight to the customer's setup page, where the QR code is now ready to download.
        $campaignId = $order->items()->whereNotNull('review_campaign_id')->value('review_campaign_id');
        $profileId = $campaignId ? \App\Models\ReviewCampaign::whereKey($campaignId)->value('business_profile_id') : null;

        return redirect()->route('reseller.customers.setup', [$order->business_account_id, 'profile' => $profileId, 'step' => 'qr'])->with('status', $ok
            ? 'Payment received ('.$order->number.'). The QR code is ready below — download it and give it to the customer.'
            : 'Payment is being confirmed. The QR code appears here automatically as soon as it is verified.');
    }
}
