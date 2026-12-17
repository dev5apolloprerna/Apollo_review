<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AiAllowancePackage;
use App\Models\PaymentMandate;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\Payments\PaymentException;
use App\Services\Payments\RazorpayGateway;
use App\Services\Subscription\CustomerPlanVisibility;
use App\Services\Subscription\EntitlementService;
use App\Support\RazorpaySignature;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(EntitlementService $e, CustomerPlanVisibility $plans)
    {
        $account = current_business();

        return view('customer.subscriptions', [
            'campaigns' => $account->campaigns()->with('profile')->get()->each(fn ($c) => $plans->apply($c)),
            'history' => $plans->history($account),
            'trial' => $e->trialSubscription($account),
        ]);
    }

    public function buyQr()
    {
        return view('customer.buy-qr', [
            'plans' => SubscriptionPlan::where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get(),
            'drafts' => current_business()->campaigns()->whereIn('status', ['draft', 'active', 'paused'])->get(),
            'profiles' => current_business()->profiles,
        ]);
    }

    public function buyAi(EntitlementService $e)
    {
        return view('customer.buy-ai', [
            'packages' => AiAllowancePackage::where('is_active', true)->orderBy('sort_order')->get(),
            'campaigns' => current_business()->campaigns->filter(fn ($c) => ($s = $e->currentFor($c)) && ! $s->is_trial),
        ]);
    }

    /**
     * Auto-renew requires explicit customer authorisation of a gateway mandate. The first debit is scheduled at the
     * current paid-through date, so the customer is never charged twice for the same period.
     */
    public function enableAutoRenew(Subscription $subscription, RazorpayGateway $gateway, CustomerPlanVisibility $plans)
    {
        $this->own($subscription);
        abort_unless($plans->mayManage($subscription), 404);
        $plan = SubscriptionPlan::find($subscription->snapshot('plan_id'));
        if ($subscription->is_trial || ! $subscription->isUsable() || ! $plan?->auto_renew_eligible || ! $plan->razorpay_plan_id) {
            return back()->withErrors(['auto_renew' => 'Auto-renew is not available for this subscription.']);
        }
        if ($plan->offer_customer_limit !== null) {
            $plan = SubscriptionPlan::where('code', setting('commerce.intro_renews_as_plan_code', 'annual'))->firstOrFail();
        }
        try {
            $rz = $gateway->createSubscription($plan->razorpay_plan_id, (int) setting('subscription.auto_renew_cycles', 10), $subscription->expires_at->timestamp, ['subscription_id' => (string) $subscription->id]);
        } catch (PaymentException $ex) {
            return back()->withErrors(['auto_renew' => $ex->getMessage()]);
        }
        PaymentMandate::create([
            'subscription_id' => $subscription->id, 'gateway_subscription_id' => $rz['id'], 'authorized_amount' => app(\App\Services\Billing\PricingService::class)->planPrice($plan),
            'billing_interval' => $plan->duration.' '.$plan->duration_unit, 'next_billing_at' => $subscription->expires_at, 'status' => 'created',
        ]);

        return view('customer.autorenew', ['subscription' => $subscription, 'rzSubscriptionId' => $rz['id'], 'key' => $gateway->keyId(), 'plan' => $plan]);
    }

    public function confirmAutoRenew(Request $request, Subscription $subscription)
    {
        $this->own($subscription);
        $data = $request->validate(['razorpay_payment_id' => 'required|string', 'razorpay_subscription_id' => 'required|string', 'razorpay_signature' => 'required|string']);
        $mandate = PaymentMandate::where('subscription_id', $subscription->id)->where('gateway_subscription_id', $data['razorpay_subscription_id'])->firstOrFail();
        if (! RazorpaySignature::verifySubscription($data['razorpay_payment_id'], $data['razorpay_subscription_id'], $data['razorpay_signature'], (string) config('services.razorpay.key_secret'))) {
            return redirect()->route('subscriptions.index')->withErrors(['auto_renew' => 'We could not verify the authorisation. Please try again.']);
        }
        $mandate->update(['status' => 'authenticated']);
        $subscription->update(['auto_renew' => true]);

        return redirect()->route('subscriptions.index')->with('status', 'Auto-renew is enabled. You can cancel it anytime.');
    }

    public function cancelAutoRenew(Subscription $subscription, RazorpayGateway $gateway)
    {
        $this->own($subscription);
        $mandate = $subscription->mandate;
        if ($mandate && in_array($mandate->status, ['created', 'authenticated', 'active', 'halted'], true)) {
            try {
                $gateway->cancelSubscription($mandate->gateway_subscription_id);
            } catch (PaymentException $ex) {
                return back()->withErrors(['auto_renew' => 'Could not cancel with the payment gateway: '.$ex->getMessage()]);
            }
            $mandate->update(['status' => 'cancelled']);
        }
        $subscription->update(['auto_renew' => false]);

        return back()->with('status', 'Auto-renew cancelled. Your access continues until '.$subscription->expires_at->format('d M Y').'.');
    }
}
