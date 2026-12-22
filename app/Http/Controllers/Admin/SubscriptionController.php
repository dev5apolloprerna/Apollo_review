<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComplimentaryEntitlement;
use App\Models\Subscription;
use App\Models\SubscriptionExtension;
use App\Services\Billing\CheckoutService;
use App\Services\Subscription\ExtensionService;
use App\Services\Tax\TaxService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private ExtensionService $extensions) {}

    public function index(Request $request)
    {
        $q = Subscription::with('businessAccount', 'campaign', 'purchases.order.reseller')->latest('expires_at');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->whereHas('businessAccount', fn ($a) => $a->where('name', 'like', "%{$s}%")->orWhereHas('users', fn ($u) => $u->where('email', 'like', "%{$s}%")->orWhere('mobile', 'like', "%{$s}%")))
                ->orWhereHas('campaign', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('public_id', $s)));
        }
        foreach (['status', 'source'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }
        if ($request->query('trial') !== null && $request->query('trial') !== '') {
            $q->where('is_trial', $request->boolean('trial'));
        }
        if ($request->boolean('expiring')) {
            $q->whereBetween('expires_at', [now(), now()->addDays(30)]);
        }

        return view('admin.subscriptions.index', ['subs' => $q->paginate(40)->withQueryString()]);
    }

    public function show(Subscription $subscription)
    {
        return view('admin.subscriptions.show', ['sub' => $subscription->load('businessAccount.owner', 'campaign', 'extensions.admin', 'mandate', 'purchases.order.reseller', 'purchases.order.payments')]);
    }

    private function input(Request $request): array
    {
        return $request->validate([
            'mode' => 'required|in:days,months,until_date', 'days' => 'required_if:mode,days|nullable|integer|min:1|max:3650',
            'months' => 'required_if:mode,months|nullable|integer|min:1|max:120', 'until' => 'required_if:mode,until_date|nullable|date|after:today',
            'start_from' => 'nullable|date', 'additional_ai' => 'nullable|integer|min:0|max:100000', 'reason' => 'required|string|max:500',
            'mandate_resolution' => 'nullable|in:cancel_mandate,gateway_updated',
        ]) + ['type' => 'complimentary'];
    }

    /** Step 1: show the computed result and require confirmation. */
    public function preview(Request $request, Subscription $subscription)
    {
        $input = $this->input($request);
        try {
            $p = $this->extensions->preview($subscription, $input);
        } catch (\DomainException $e) {
            return back()->withErrors(['extend' => $e->getMessage()])->withInput();
        }

        return view('admin.subscriptions.extend-confirm', ['sub' => $subscription->load('businessAccount', 'campaign', 'mandate'), 'p' => $p, 'input' => $input]);
    }

    /** Step 2: apply (complimentary). */
    public function extend(Request $request, Subscription $subscription)
    {
        $request->validate(['confirm' => 'accepted']);
        try {
            $this->extensions->extend($subscription, $request->user('admin'), $this->input($request));
        } catch (\DomainException $e) {
            return redirect()->route('admin.subscriptions.show', $subscription)->withErrors(['extend' => $e->getMessage()]);
        }

        return redirect()->route('admin.subscriptions.show', $subscription)->with('status', 'Subscription extended, audit-logged and customer notified.');
    }

    /** Paid extension: creates a normal order the customer pays (GST invoice issued on verified payment). */
    public function paidExtension(Request $request, Subscription $subscription, CheckoutService $checkout)
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:3650', 'price' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'], 'additional_ai' => 'nullable|integer|min:0']);
        $account = $subscription->businessAccount;
        $billing = $account->billingProfiles()->orderByDesc('is_default')->first();
        if (! $billing) {
            return back()->withErrors(['extend' => 'The customer has no billing profile yet.']);
        }
        $order = $checkout->build([['type' => 'extension', 'campaign_id' => $subscription->review_campaign_id] + $data], TaxService::billingSnapshot($billing), null,
            ['business_account_id' => $account->id, 'reseller' => $account->currentReseller(), 'purchaser' => 'customer',
                'channel' => $account->currentReseller() ? 'reseller_referral' : 'direct', 'payment_method' => 'gateway', 'admin' => true]);
        app(\App\Services\Notifier::class)->send('payment_link', $account->owner, ['name' => $account->owner?->name, 'amount' => inr($order->total_amount), 'action_url' => route('orders.pay', $order)], "paylink:{$order->id}");

        return back()->with('status', 'Payment link sent for '.inr($order->total_amount).'. The extension applies only after verified payment.');
    }

    public function aiCredits(Request $request, Subscription $subscription)
    {
        $data = $request->validate(['credits' => 'required|integer|min:1|max:100000', 'reason' => 'required|string|max:500']);
        $this->extensions->grantAiCredits($subscription, $request->user('admin'), $data['credits'], $data['reason']);

        return back()->with('status', 'AI credits granted.');
    }

    public function extensions(Request $request)
    {
        $q = SubscriptionExtension::with('subscription.businessAccount', 'admin')->latest();
        if ($s = trim((string) $request->query('q'))) {
            $q->whereHas('subscription.businessAccount', fn ($a) => $a->where('name', 'like', "%{$s}%"));
        }

        // Extensions are added from the subscription itself (Customer Subscriptions → Open → "Extend subscription").
        $canExtend = $request->user('admin')->hasPermission('subscriptions.extend');

        return view('admin.simple-table', ['title' => 'Subscription extensions', 'searchPlaceholder' => 'Customer name', 'rows' => $q->paginate(40)->withQueryString(),
            'action' => $canExtend ? ['+ Extend a subscription', route('admin.subscriptions.index')] : null,
            'intro' => 'To add an extension: open Customer Subscriptions, find the customer, click Open, then use "Extend subscription" (add days or months, or choose a new end date; extra AI credits are optional). You see a preview before it is saved. Extensions bought by customers appear here too.',
            'empty' => 'No extensions yet. Use “+ Extend a subscription” to give a customer extra time.',
            'columns' => [
            'Customer' => fn ($e) => $e->subscription->businessAccount->name, 'Type' => fn ($e) => label($e->extension_type),
            'Previous expiry' => fn ($e) => $e->previous_expires_at?->format('d M Y'), 'New expiry' => fn ($e) => $e->new_expires_at->format('d M Y'),
            'AI' => fn ($e) => $e->previous_ai_allowance.' → '.$e->new_ai_allowance, 'Admin' => fn ($e) => $e->admin?->name ?? 'System', 'Reason' => fn ($e) => $e->reason,
            'When' => fn ($e) => $e->created_at->format('d M Y H:i'),
        ], 'link' => fn ($e) => route('admin.subscriptions.show', $e->subscription_id)]);
    }

    /** Free (complimentary) subscriptions and QR codes given by Admin. */
    public function complimentary(Request $request)
    {
        $q = ComplimentaryEntitlement::with('businessAccount', 'admin')->latest();
        if ($s = trim((string) $request->query('q'))) {
            $q->whereHas('businessAccount', fn ($a) => $a->where('name', 'like', "%{$s}%"));
        }

        return view('admin.simple-table', ['title' => 'Free (complimentary) subscriptions', 'searchPlaceholder' => 'Customer name', 'rows' => $q->paginate(40)->withQueryString(), 'columns' => [
            'Customer' => fn ($c) => $c->businessAccount->name, 'Type' => fn ($c) => label($c->type), 'Days' => fn ($c) => $c->days, 'Quantity/AI' => fn ($c) => $c->quantity,
            'Used' => fn ($c) => $c->type === 'qr_campaign' ? ($c->consumed ? 'Yes' : 'No') : '—', 'Admin' => fn ($c) => $c->admin?->name, 'Reason' => fn ($c) => $c->reason,
            'When' => fn ($c) => $c->created_at->format('d M Y'),
        ], 'link' => fn ($c) => route('admin.customers.show', $c->business_account_id)]);
    }
}
