<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Refund;
use App\Services\Billing\RefundService;
use App\Services\Payments\PaymentService;
use App\Support\RazorpaySignature;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Signed, idempotent webhook endpoint. Each Razorpay event id is stored once (unique), so redelivery
 * never double-activates, double-invoices or double-commissions.
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments, RefundService $refunds)
    {
        $raw = $request->getContent();
        $valid = RazorpaySignature::verifyWebhook($raw, $request->header('X-Razorpay-Signature'), (string) config('services.razorpay.webhook_secret'));
        if (! $valid) {
            Log::warning('Razorpay webhook with invalid signature', ['ip' => $request->ip()]);

            return response()->json(['ok' => false], 400);
        }
        $payload = json_decode($raw, true) ?: [];
        $eventId = $request->header('X-Razorpay-Event-Id') ?: hash('sha256', $raw);
        try {
            $hook = PaymentWebhook::create(['event_id' => $eventId, 'event' => $payload['event'] ?? 'unknown', 'signature_valid' => true, 'payload' => $payload]);
        } catch (QueryException) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        try {
            $event = $payload['event'] ?? '';
            $p = data_get($payload, 'payload.payment.entity');
            match (true) {
                $event === 'payment.captured' || $event === 'order.paid' => $p && $payments->confirmCaptured($p),
                $event === 'payment.failed' => $p && $payments->markFailed($p),
                $event === 'subscription.charged' => $payments->handleSubscriptionCharged(data_get($payload, 'payload.subscription.entity'), $p),
                str_starts_with($event, 'subscription.') => $payments->handleSubscriptionStatus(data_get($payload, 'payload.subscription.entity'), $event),
                $event === 'refund.processed' => $this->refundProcessed(data_get($payload, 'payload.refund.entity'), $refunds),
                $event === 'refund.failed' => Refund::where('gateway_refund_id', data_get($payload, 'payload.refund.entity.id'))->update(['status' => 'failed']),
                str_starts_with($event, 'payment.dispute') => Payment::where('gateway_payment_id', data_get($payload, 'payload.dispute.entity.payment_id'))->update(['status' => 'disputed']),
                default => null,
            };
            $hook->update(['processed_at' => now()]);
        } catch (\Throwable $e) {
            $hook->update(['error' => mb_substr($e->getMessage(), 0, 1000)]);
            report($e);
            // Allow the gateway to retry: remove the idempotency row so the redelivery is processed.
            $hook->delete();

            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }

    private function refundProcessed(?array $entity, RefundService $refunds): void
    {
        $refund = $entity ? Refund::where('gateway_refund_id', $entity['id'])->first() : null;
        if ($refund) {
            $refunds->complete($refund, $entity);
        }
    }
}
