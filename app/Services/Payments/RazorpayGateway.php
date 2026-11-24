<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Thin Razorpay REST client. Amounts are integer paise. Never stores card/UPI credentials. */
class RazorpayGateway
{
    public function configured(): bool
    {
        return (bool) (config('services.razorpay.key_id') && config('services.razorpay.key_secret'));
    }

    public function keyId(): ?string
    {
        return config('services.razorpay.key_id');
    }

    public function isTestMode(): bool
    {
        return str_starts_with((string) $this->keyId(), 'rzp_test_');
    }

    private function http(): PendingRequest
    {
        if (! $this->configured()) {
            throw new PaymentException('Payment gateway is not configured. Add Razorpay test keys in .env.');
        }

        return Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->baseUrl(config('services.razorpay.base_url'))->acceptJson()->timeout(20);
    }

    private function call(string $method, string $uri, array $data = []): array
    {
        $res = $this->http()->{$method}($uri, $data);
        if (! $res->successful()) {
            throw new PaymentException('Gateway error: '.($res->json('error.description') ?? $res->status()));
        }

        return $res->json();
    }

    public function createOrder(int $amount, string $receipt, array $notes = []): array
    {
        return $this->call('post', '/orders', ['amount' => $amount, 'currency' => 'INR', 'receipt' => substr($receipt, 0, 40), 'notes' => $notes, 'payment_capture' => 1]);
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->call('get', "/payments/{$paymentId}");
    }

    public function refund(string $paymentId, int $amount, array $notes = []): array
    {
        return $this->call('post', "/payments/{$paymentId}/refund", ['amount' => $amount, 'speed' => 'normal', 'notes' => $notes]);
    }

    public function fetchRefund(string $paymentId, string $refundId): array
    {
        return $this->call('get', "/payments/{$paymentId}/refunds/{$refundId}");
    }

    public function createSubscription(string $planId, int $totalCount, ?int $startAt, array $notes = []): array
    {
        return $this->call('post', '/subscriptions', array_filter([
            'plan_id' => $planId, 'total_count' => $totalCount, 'customer_notify' => 1, 'start_at' => $startAt, 'notes' => $notes,
        ], fn ($v) => $v !== null));
    }

    public function cancelSubscription(string $subscriptionId, bool $atCycleEnd = false): array
    {
        return $this->call('post', "/subscriptions/{$subscriptionId}/cancel", ['cancel_at_cycle_end' => $atCycleEnd ? 1 : 0]);
    }

    public function settlements(int $year, int $month, int $day, int $skip = 0): array
    {
        return $this->call('get', '/settlements/recon/combined', ['year' => $year, 'month' => $month, 'day' => $day, 'count' => 100, 'skip' => $skip]);
    }
}
