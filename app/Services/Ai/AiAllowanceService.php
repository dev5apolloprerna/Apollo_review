<?php

namespace App\Services\Ai;

use App\Models\AiUsageReservation;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

/**
 * Atomic AI allowance: reserve (row lock) → call AI → consume on success / release on failure.
 * Concurrent requests can never push usage above the allowance. Failed generations never consume.
 */
class AiAllowanceService
{
    /** @throws AllowanceExhaustedException */
    public function reserve(Subscription $subscription, string $idempotencyKey, ?int $feedbackSessionId = null): AiUsageReservation
    {
        return DB::transaction(function () use ($subscription, $idempotencyKey, $feedbackSessionId) {
            $existing = AiUsageReservation::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->status === 'reserved') {
                    throw new DuplicateRequestException('This review is already being generated.');
                }
                if ($existing->status === 'consumed') {
                    throw new DuplicateRequestException('This request was already completed.');
                }
            }
            /** @var Subscription $sub */
            $sub = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if (! $sub->isUsable() || $sub->ai_used + $sub->ai_reserved >= $sub->ai_allowance) {
                throw new AllowanceExhaustedException('AI allowance exhausted.');
            }
            $sub->increment('ai_reserved');

            if ($existing) { // previously released key may be retried
                $existing->update(['status' => 'reserved', 'subscription_id' => $sub->id]);

                return $existing;
            }

            return AiUsageReservation::create([
                'subscription_id' => $sub->id,
                'feedback_session_id' => $feedbackSessionId,
                'idempotency_key' => $idempotencyKey,
                'status' => 'reserved',
            ]);
        });
    }

    public function consume(AiUsageReservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            $r = AiUsageReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'reserved') {
                return;
            }
            $sub = Subscription::whereKey($r->subscription_id)->lockForUpdate()->firstOrFail();
            $sub->ai_reserved = max(0, $sub->ai_reserved - 1);
            $sub->ai_used++;
            $sub->save();
            $r->update(['status' => 'consumed']);
        });
    }

    public function release(AiUsageReservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            $r = AiUsageReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'reserved') {
                return;
            }
            Subscription::whereKey($r->subscription_id)->where('ai_reserved', '>', 0)->decrement('ai_reserved');
            $r->update(['status' => 'released']);
        });
    }

    /** Release reservations stuck by crashed workers (scheduled). */
    public function releaseStale(int $minutes = 10): int
    {
        $n = 0;
        AiUsageReservation::where('status', 'reserved')->where('updated_at', '<', now()->subMinutes($minutes))
            ->each(function ($r) use (&$n) {
                $this->release($r);
                $n++;
            });

        return $n;
    }
}
