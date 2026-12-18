<?php

namespace App\Services\Billing;

use App\Models\AiAllowancePackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PhysicalOrder;
use App\Models\ResellerCommissionTransaction;
use App\Models\ReviewCampaign;
use App\Models\Subscription;
use App\Models\SubscriptionExtension;
use App\Models\SubscriptionPlan;
use App\Services\Notifier;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\WalletService;
use App\Services\Subscription\SubscriptionService;
use App\Services\Whatsapp\WhatsappCredits;
use Illuminate\Support\Facades\DB;

/**
 * Turns a verified-paid order into entitlements, documents and commissions — exactly once.
 * Each item carries fulfilled_at, so retries after partial failure never double-activate.
 */
class FulfilmentService
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private InvoiceService $invoices,
        private CouponService $coupons,
        private CommissionService $commissions,
        private WalletService $wallets,
        private Notifier $notifier,
        private WhatsappCredits $whatsapp,
    ) {}

    public function fulfil(Order $order, ?Payment $payment = null): void
    {
        DB::transaction(function () use ($order, $payment) {
            $order = Order::whereKey($order->id)->lockForUpdate()->with('items')->first();
            if ($order->status === 'fulfilled') {
                return;
            }
            foreach ($order->items as $item) {
                if (! $item->fulfilled_at) {
                    $this->fulfilItem($order, $item, $payment);
                    $item->update(['fulfilled_at' => now()]);
                }
            }
            $this->coupons->redeem($order);

            if ($order->isWalletTopup()) {
                $this->wallets->issueReceiptVoucher($order, $payment);
            } else {
                $this->invoices->issueForOrder($order, $payment);
            }
            $this->commissions->recordForOrder($order);
            $order->update(['status' => 'fulfilled', 'fulfilled_at' => now()]);

            DB::afterCommit(fn () => $this->notify($order));
        });
    }

    private function fulfilItem(Order $order, OrderItem $item, ?Payment $payment): void
    {
        $source = $order->channel === 'reseller_wallet' ? 'reseller_wallet' : 'direct';
        switch ($item->item_type) {
            case 'subscription_new':
            case 'subscription_renewal':
            case 'additional_qr':
                $plan = SubscriptionPlan::whereKey($item->item_id)->lockForUpdate()->firstOrFail();
                if ($plan->offer_customer_limit !== null && $item->item_type !== 'subscription_renewal') {
                    $plan->increment('offer_customers_used');
                }
                // The exact period this purchase pays for: after the running term, or from now.
                $running = Subscription::where('review_campaign_id', $item->review_campaign_id)->where('is_trial', false)
                    ->whereNotIn('status', ['pending_payment', 'cancelled'])->orderByDesc('expires_at')->lockForUpdate()->first();
                $start = $running?->isUsable() ? $running->expires_at : now();
                $sub = $this->subscriptions->activatePaidTerm(ReviewCampaign::findOrFail($item->review_campaign_id), $plan, $item->total_amount, $source, $order->auto_renew_requested);
                $item->update(['subscription_id' => $sub->id, 'term_starts_at' => $start, 'term_ends_at' => $sub->expires_at]);
                // WhatsApp messages included in the plan: what was sold (order snapshot), else the plan as it is now.
                $this->whatsapp->grantPlan($order, $item, (int) ($item->meta['whatsapp_messages'] ?? $plan->whatsapp_messages ?? 0) * max(1, (int) $item->quantity), $sub->expires_at, $payment);
                break;

            case 'ai_package':
                $pkg = AiAllowancePackage::findOrFail($item->item_id);
                $this->subscriptions->addAiCredits(Subscription::findOrFail($item->subscription_id), $pkg->generations * $item->quantity);
                break;

            case 'whatsapp_package':
                $this->whatsapp->addPurchase($order, $item, $payment);
                break;

            case 'extension':
                $sub = Subscription::whereKey($item->subscription_id)->lockForUpdate()->firstOrFail();
                $prev = $sub->expires_at;
                $prevAi = $sub->ai_allowance;
                $base = $sub->expires_at && $sub->expires_at->isFuture() ? $sub->expires_at->copy() : now();
                $sub->expires_at = $base->addDays((int) $item->meta['days']);
                $sub->ai_allowance += (int) ($item->meta['additional_ai'] ?? 0);
                if (in_array($sub->status, ['expired', 'grace_period', 'payment_failed'], true)) {
                    $sub->transitionTo('active');
                }
                $sub->save();
                SubscriptionExtension::create([
                    'subscription_id' => $sub->id, 'extension_type' => 'paid', 'mode' => 'days', 'previous_expires_at' => $prev,
                    'new_expires_at' => $sub->expires_at, 'previous_ai_allowance' => $prevAi, 'new_ai_allowance' => $sub->ai_allowance,
                    'reason' => 'Paid extension order '.$order->number, 'payment_reference' => $payment?->gateway_payment_id ?? $order->number,
                ]);
                break;

            case 'acrylic_stand':
                PhysicalOrder::firstOrCreate(['order_id' => $order->id], [
                    'physical_product_id' => $item->item_id, 'review_campaign_id' => $item->review_campaign_id,
                    'approved_print_design_id' => $item->meta['design_id'], 'quantity' => $item->quantity,
                    'status' => 'order_received', 'shipping_address' => $order->shipping_snapshot,
                ]);
                break;

            case 'wallet_topup':
                $this->wallets->credit($order->reseller, $item->total_amount, 'topup', $order, 'topup:'.$order->id, 'Wallet top-up '.$order->number);
                break;

            case 'shipping':
                break;
        }
    }

    private function notify(Order $order): void
    {
        $order->refresh();
        if ($order->purchaser_type === 'reseller' && $order->reseller) {
            $user = $order->reseller->users()->first();
            $this->notifier->send($order->isWalletTopup() ? 'wallet_funded' : 'reseller_purchase_completed', $user, [
                'name' => $user?->name, 'order' => $order->number, 'amount' => inr($order->total_amount),
                'customer' => $order->businessAccount?->name, 'action_url' => route('reseller.orders'),
            ], "order_done_r:{$order->id}");
        }
        if ($order->channel === 'reseller_referral' && $order->reseller
            && Order::where('business_account_id', $order->business_account_id)->whereIn('status', ['fulfilled', 'partially_refunded'])->count() === 1) {
            $this->notifier->send('reseller_customer_converted', $order->reseller->users()->first(), ['customer' => $order->businessAccount?->name], "rs_converted:{$order->business_account_id}");
        }
        $this->notifyResellerOfRenewal($order);
        // A customer never hears about purchases its reseller made for it.
        if ($order->businessAccount && $order->purchaser_type !== 'reseller') {
            $owner = $order->businessAccount->owner;
            $types = $order->items->pluck('item_type');
            $key = match (true) {
                $types->contains('subscription_renewal') => 'renewal_successful',
                $types->contains('additional_qr') => 'additional_qr_purchased',
                $types->contains('subscription_new') => 'subscription_purchased',
                $types->contains('ai_package') => 'ai_package_purchased',
                $types->contains('whatsapp_package') => 'whatsapp_package_purchased',
                $types->contains('acrylic_stand') => 'stand_order_confirmed',
                default => 'subscription_purchased',
            };
            $this->notifier->send($key, $owner, ['name' => $owner?->name, 'order' => $order->number, 'amount' => inr($order->total_amount), 'action_url' => route('billing.index')], "order_done_c:{$order->id}");
        }
    }

    /** A reseller's customer paid a renewal (manual or card auto-renew) → tell the reseller, with the commission earned. */
    private function notifyResellerOfRenewal(Order $order): void
    {
        if ($order->purchaser_type !== 'customer' || ! $order->reseller) {
            return;
        }
        $user = $order->reseller->users()->first();
        foreach ($order->items->where('item_type', 'subscription_renewal') as $item) {
            $commission = ResellerCommissionTransaction::where('order_item_id', $item->id)->where('entry_type', 'earning')->first();
            $sub = $item->subscription_id ? Subscription::find($item->subscription_id) : null;
            $this->notifier->send('reseller_customer_renewed', $user, [
                'name' => $user?->name, 'customer' => $order->businessAccount?->name, 'amount' => inr($item->total_amount),
                'plan' => $item->meta['plan_code'] ?? '', 'campaign' => $item->campaign?->name ?? '', 'order' => $order->number,
                'expires_on' => $sub?->expires_at?->format('d M Y') ?? '—',
                'commission' => $commission ? inr($commission->amount).' (pending, releases '.$commission->hold_until?->format('d M Y').')' : 'not applicable for this renewal',
                'action_url' => route('reseller.renewals'),
            ], "rs_renewed:{$item->id}");
        }
    }
}
