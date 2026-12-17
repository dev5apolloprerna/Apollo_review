<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMandate;
use App\Models\Subscription;
use App\Services\Billing\FulfilmentService;
use App\Services\Notifier;
use App\Support\RazorpaySignature;
use Illuminate\Support\Facades\DB;

/**
 * Services are activated ONLY after the server has verified a captured payment (signature + gateway fetch,
 * or a signed webhook). Every path funnels into confirmCaptured(), which is idempotent under a row lock.
 */
class PaymentService
{
    public function __construct(private RazorpayGateway $gateway, private FulfilmentService $fulfilment, private Notifier $notifier) {}

    public function startGatewayCheckout(Order $order): array
    {
        if ($order->status !== 'pending_payment' || $order->total_amount <= 0) {
            throw new PaymentException('This order cannot be paid.');
        }
        if (! $order->gateway_order_id) {
            $rz = $this->gateway->createOrder($order->total_amount, $order->number, ['order_id' => (string) $order->id]);
            $order->update(['gateway_order_id' => $rz['id']]);
        }

        return ['key' => $this->gateway->keyId(), 'order_id' => $order->gateway_order_id, 'amount' => $order->total_amount, 'currency' => 'INR'];
    }

    /** Browser callback: verify signature, then confirm with the gateway (never trust the browser alone). */
    public function handleCheckoutCallback(Order $order, string $paymentId, string $gatewayOrderId, string $signature): bool
    {
        if ($gatewayOrderId !== $order->gateway_order_id
            || ! RazorpaySignature::verifyPayment($gatewayOrderId, $paymentId, $signature, (string) config('services.razorpay.key_secret'))) {
            return false;
        }
        $payment = $this->gateway->fetchPayment($paymentId);
        if (($payment['status'] ?? null) === 'captured') {
            return $this->confirmCaptured($payment);
        }

        // Authorized but not yet captured — the payment.captured webhook will complete activation.
        Payment::updateOrCreate(['gateway_payment_id' => $paymentId], [
            'order_id' => $order->id, 'gateway_order_id' => $gatewayOrderId, 'amount' => (int) ($payment['amount'] ?? 0),
            'status' => ($payment['status'] ?? '') === 'authorized' ? 'authorized' : 'pending', 'method' => $payment['method'] ?? null,
        ]);

        return false;
    }

    /** @param array<string,mixed> $p Razorpay payment entity */
    public function confirmCaptured(array $p): bool
    {
        return DB::transaction(function () use ($p) {
            $order = Order::where('gateway_order_id', $p['order_id'] ?? '')->lockForUpdate()->first();
            if (! $order) {
                return false;
            }
            if (in_array($order->status, ['paid', 'fulfilled', 'partially_refunded', 'refunded'], true)) {
                return true; // duplicate webhook / callback — idempotent no-op
            }
            if ((int) $p['amount'] !== (int) $order->total_amount || strtoupper($p['currency'] ?? '') !== 'INR') {
                $order->update(['status' => 'failed']);
                app(\App\Services\AuditLogger::class)->log('payment.amount_mismatch', $order, null, ['paid' => $p['amount'] ?? null, 'expected' => $order->total_amount]);

                return false;
            }
            $payment = Payment::updateOrCreate(['gateway_payment_id' => $p['id']], [
                'order_id' => $order->id, 'gateway_order_id' => $p['order_id'], 'amount' => (int) $p['amount'], 'currency' => 'INR',
                'status' => 'captured', 'method' => $p['method'] ?? null, 'gateway_fee' => $p['fee'] ?? null, 'gateway_fee_tax' => $p['tax'] ?? null,
                'captured_at' => isset($p['created_at']) ? \Carbon\Carbon::createFromTimestamp($p['created_at']) : now(),
                'raw' => array_intersect_key($p, array_flip(['id', 'order_id', 'amount', 'currency', 'status', 'method', 'fee', 'tax', 'created_at', 'bank', 'wallet', 'vpa_masked'])),
            ]);
            $order->update(['status' => 'paid', 'paid_at' => now()]);
            $this->fulfilment->fulfil($order->fresh('items'), $payment);

            return true;
        });
    }

    public function markFailed(array $p): void
    {
        $order = Order::where('gateway_order_id', $p['order_id'] ?? '')->first();
        Payment::updateOrCreate(['gateway_payment_id' => $p['id']], [
            'order_id' => $order?->id, 'gateway_order_id' => $p['order_id'] ?? null, 'amount' => (int) ($p['amount'] ?? 0),
            'status' => 'failed', 'method' => $p['method'] ?? null, 'raw' => ['error' => $p['error_description'] ?? null],
        ]);
        if ($order?->purchaser_type === 'reseller') {
            $user = $order->reseller?->users()->first();
            $this->notifier->send('payment_failed', $user, ['name' => $user?->name, 'order' => $order->number, 'action_url' => route('reseller.orders')], 'payment_failed:'.$p['id']);
        } elseif ($order?->business_account_id) {
            $owner = $order->businessAccount->owner;
            $this->notifier->send('payment_failed', $owner, ['name' => $owner?->name, 'order' => $order->number, 'action_url' => route('subscriptions.index')], 'payment_failed:'.$p['id']);
        }
    }

    /** Auto-renew charge: create a renewal order for the mandate's subscription and fulfil it once. */
    public function handleSubscriptionCharged(array $subscriptionEntity, array $paymentEntity): void
    {
        DB::transaction(function () use ($subscriptionEntity, $paymentEntity) {
            if (Payment::where('gateway_payment_id', $paymentEntity['id'])->where('status', 'captured')->exists()) {
                return;
            }
            $mandate = PaymentMandate::where('gateway_subscription_id', $subscriptionEntity['id'])->lockForUpdate()->first();
            if (! $mandate) {
                return;
            }
            $sub = Subscription::findOrFail($mandate->subscription_id);
            if ((int) $paymentEntity['amount'] !== (int) $mandate->authorized_amount) {
                app(\App\Services\AuditLogger::class)->log('mandate.amount_mismatch', $mandate, null, ['charged' => $paymentEntity['amount']]);

                return;
            }
            $order = app(\App\Services\Billing\RenewalOrderFactory::class)->forMandate($sub, $mandate);
            $order->update(['gateway_order_id' => $paymentEntity['order_id'] ?? ('sub_'.$paymentEntity['id'])]);
            $paymentEntity['order_id'] = $order->gateway_order_id;
            $mandate->update([
                'status' => 'active',
                'next_billing_at' => isset($subscriptionEntity['charge_at']) ? \Carbon\Carbon::createFromTimestamp($subscriptionEntity['charge_at']) : null,
            ]);
            $this->confirmCaptured($paymentEntity);
        });
    }

    public function handleSubscriptionStatus(array $subscriptionEntity, string $event): void
    {
        $mandate = PaymentMandate::where('gateway_subscription_id', $subscriptionEntity['id'])->first();
        if (! $mandate) {
            return;
        }
        $status = match ($event) {
            'subscription.authenticated' => 'authenticated',
            'subscription.activated' => 'active',
            'subscription.halted', 'subscription.pending' => 'halted',
            'subscription.cancelled' => 'cancelled',
            'subscription.completed' => 'completed',
            default => $mandate->status,
        };
        $mandate->update(['status' => $status]);
        $sub = $mandate->subscription;
        if (in_array($status, ['authenticated', 'active'], true)) {
            $sub->update(['auto_renew' => true]);
        }
        if (in_array($status, ['cancelled', 'completed'], true)) {
            $sub->update(['auto_renew' => false]);
        }
        if ($status === 'halted' && in_array($sub->status, ['active', 'grace_period'], true)) {
            $sub->transitionTo('payment_failed');
            $sub->grace_ends_at ??= now()->addDays(\App\Models\Setting::int('subscription.grace_days', 3));
            $sub->save();
            $owner = $sub->businessAccount->owner;
            $this->notifier->send('payment_failed', $owner, ['name' => $owner?->name, 'order' => 'auto-renewal', 'action_url' => route('subscriptions.index')], "renew_failed:{$mandate->id}:".now()->toDateString());
            if ($r = $sub->businessAccount->currentReseller()) {
                $this->notifier->send('reseller_customer_payment_failed', $r->users()->first(), ['customer' => $sub->businessAccount->name], "rs_renew_failed:{$mandate->id}:".now()->toDateString());
            }
        }
    }
}
