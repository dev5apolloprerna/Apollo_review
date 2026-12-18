<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PolicyPage;
use App\Models\SubscriptionPlan;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\PricingService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use App\Services\PolicyService;
use App\Services\Tax\TaxService;
use App\Support\Gstin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Checkout: the browser only sends item identifiers. Pricing, discounts, GST and totals are computed on the
 * server (CheckoutService) and payment is confirmed server-side before anything is activated.
 */
class CheckoutController extends Controller
{
    private function cart(Request $request): array
    {
        if ($raw = $request->input('cart')) {
            $cart = json_decode(base64_decode($raw, true) ?: '[]', true);

            return is_array($cart) ? array_slice($cart, 0, 10) : [];
        }
        if ($request->filled('plan') && $request->query('plan') !== 'pick') {
            return [['type' => 'plan', 'plan_id' => (int) $request->query('plan'), 'campaign_id' => (int) $request->query('campaign')]];
        }
        if ($request->filled('package')) {
            return [['type' => 'ai_package', 'package_id' => (int) $request->query('package'), 'campaign_id' => (int) $request->query('campaign')]];
        }

        if ($request->filled('whatsapp_package')) {
            return [['type' => 'whatsapp_package', 'whatsapp_package_id' => (int) $request->query('whatsapp_package')]];
        }

        return [];
    }

    /** Own purchases only. An order the reseller placed for this business does not exist for the business. */
    private function ownOrder(Order $order): void
    {
        $this->own($order);
        abort_unless($order->purchaser_type === 'customer', 404);
    }

    public function show(Request $request, CheckoutService $checkout, PricingService $pricing)
    {
        $account = current_business();
        $cart = $this->cart($request);
        $billing = $account->billingProfiles()->orderByDesc('is_default')->get();
        $preview = null;
        $error = null;
        if ($cart && $billing->isNotEmpty()) {
            try {
                // Build an unsaved preview by running the same pricing engine inside a rolled-back transaction.
                DB::beginTransaction();
                $preview = $checkout->build($cart, TaxService::billingSnapshot($billing->firstWhere('id', $request->integer('billing_profile_id')) ?? $billing->first()),
                    $this->shipping($request), $this->ctx($request));
                $preview = $preview->toArray() + ['items' => $preview->items->toArray()];
            } catch (ValidationException $e) {
                $error = collect($e->errors())->flatten()->first();
            } finally {
                DB::rollBack();
            }
        }

        return view('customer.checkout', [
            'cart' => $cart, 'cartToken' => base64_encode(json_encode($cart)), 'preview' => $preview, 'error' => $error,
            'billingProfiles' => $billing, 'policies' => PolicyPage::requiredFor('checkout'), 'states' => Gstin::STATES,
            'billingPrefill' => $billing->isEmpty() ? BillingProfileController::prefill($account) : null,
            'plans' => SubscriptionPlan::where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get()->filter(fn ($p) => $pricing->planAvailableTo($p, $account->id)),
            'campaigns' => $account->campaigns, 'campaignId' => $request->integer('campaign'),
            'autoRenewEligible' => collect($cart)->contains(fn ($c) => $c['type'] === 'plan'),
        ]);
    }

    private function ctx(Request $request): array
    {
        $account = current_business();
        $reseller = $account->currentReseller();

        return ['business_account_id' => $account->id, 'reseller' => $reseller, 'purchaser' => 'customer',
            'channel' => $reseller ? 'reseller_referral' : 'direct', 'payment_method' => 'gateway',
            'coupon' => $request->input('coupon'), 'auto_renew' => $request->boolean('auto_renew')];
    }

    private function shipping(Request $request): ?array
    {
        if (! $request->filled('ship_address')) {
            return null;
        }
        $code = $request->input('ship_state_code');

        return ['name' => $request->input('ship_name'), 'address' => $request->input('ship_address'), 'city' => $request->input('ship_city'),
            'state' => Gstin::STATES[$code] ?? '', 'state_code' => $code, 'pin_code' => $request->input('ship_pin'), 'mobile' => $request->input('ship_mobile')];
    }

    public function store(Request $request, CheckoutService $checkout, PolicyService $policies)
    {
        $request->validate([
            'cart' => 'required|string', 'billing_profile_id' => 'required|integer', 'coupon' => 'nullable|string|max:40',
            'accept_terms' => 'accepted', 'auto_renew' => 'boolean',
            'ship_name' => 'nullable|string|max:120', 'ship_address' => 'nullable|string|max:255', 'ship_city' => 'nullable|string|max:100',
            'ship_state_code' => 'nullable|in:'.implode(',', array_keys(Gstin::STATES)), 'ship_pin' => ['nullable', 'regex:/^\d{6}$/'], 'ship_mobile' => 'nullable|string|max:20',
        ]);
        $billing = current_business()->billingProfiles()->findOrFail($request->integer('billing_profile_id'));
        $order = $checkout->build($this->cart($request), TaxService::billingSnapshot($billing), $this->shipping($request), $this->ctx($request));
        $policies->recordRequired('customer', auth('web')->id(), 'checkout', $request->ip());

        return redirect()->route('orders.pay', $order);
    }

    public function pay(Order $order, PaymentService $payments)
    {
        $this->ownOrder($order);
        if ($order->status !== 'pending_payment') {
            return redirect()->route('orders.show', $order);
        }
        try {
            $checkout = $payments->startGatewayCheckout($order);
        } catch (PaymentException $e) {
            return redirect()->route('orders.show', $order)->withErrors(['payment' => $e->getMessage()]);
        }

        return view('customer.pay', ['order' => $order->load('items'), 'checkout' => $checkout, 'callback' => route('orders.callback', $order), 'user' => auth('web')->user()]);
    }

    public function callback(Request $request, Order $order, PaymentService $payments)
    {
        $this->ownOrder($order);
        $data = $request->validate(['razorpay_payment_id' => 'required|string', 'razorpay_order_id' => 'required|string', 'razorpay_signature' => 'required|string']);
        $ok = $payments->handleCheckoutCallback($order, $data['razorpay_payment_id'], $data['razorpay_order_id'], $data['razorpay_signature']);

        return redirect()->route('orders.show', $order)->with('status', $ok ? 'Payment received — thank you! Your purchase is active.' : 'Payment is being confirmed. This page will update shortly.');
    }

    public function orders()
    {
        return view('customer.orders.index', ['orders' => current_business()->orders()->where('purchaser_type', 'customer')->with('items', 'physicalOrder.shipments')->latest()->paginate(20)]);
    }

    public function order(Order $order)
    {
        $this->ownOrder($order);

        return view('customer.orders.show', ['order' => $order->load('items', 'invoice', 'physicalOrder.shipments', 'payments', 'refunds')]);
    }
}
