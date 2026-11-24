<?php

namespace App\Support;

final class RazorpaySignature
{
    /** Checkout handler signature: HMAC_SHA256(order_id|payment_id, key_secret) */
    public static function verifyPayment(string $orderId, string $paymentId, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $secret), $signature);
    }

    /** Subscription authorisation signature: HMAC_SHA256(payment_id|subscription_id, key_secret) */
    public static function verifySubscription(string $paymentId, string $subscriptionId, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $paymentId.'|'.$subscriptionId, $secret), $signature);
    }

    /** Webhook: HMAC_SHA256(raw_body, webhook_secret) in X-Razorpay-Signature */
    public static function verifyWebhook(string $rawBody, ?string $signature, string $secret): bool
    {
        if ($secret === '' || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }
}
