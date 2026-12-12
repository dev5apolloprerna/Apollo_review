<?php

namespace App\Services;

use App\Models\FeedbackSession;
use App\Notifications\NewReviewReceived;
use App\Services\Ai\ReviewGenerator;
use Illuminate\Support\Facades\Log;

/**
 * "You received a new review" email to the business owner.
 *
 * - Sent right after the customer saves / posts their review (after the HTTP response, so the customer's
 *   page is never slowed down and no queue worker is needed).
 * - Customers who answered the questions but left before writing a review are picked up by
 *   `php artisan apollo:review-alerts` (scheduled every 5 minutes) so the owner still gets the rating.
 * - owner_notified_at is claimed atomically, so each feedback is emailed exactly once.
 */
class ReviewAlertService
{
    public function sendAfterResponse(int $sessionId): void
    {
        app()->terminating(function () use ($sessionId) {
            try {
                $this->send($sessionId);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    public function send(int $sessionId): bool
    {
        $claimed = FeedbackSession::whereKey($sessionId)->whereNull('owner_notified_at')->whereNotNull('completed_at')
            ->update(['owner_notified_at' => now()]);
        if (! $claimed) {
            return false; // already emailed (or not finished)
        }
        $session = FeedbackSession::with('campaign.profile', 'campaign.businessAccount.owner', 'productService')->find($sessionId);
        $owner = $session?->campaign?->businessAccount?->owner;
        if (! $owner || ! $owner->email || ! $session->campaign->businessAccount->isActive()) {
            return false;
        }

        try {
            $owner->notify(new NewReviewReceived($session, app(ReviewGenerator::class)->selections($session)));
            Log::info('Review alert emailed', ['feedback_session' => $sessionId, 'to' => $owner->email]);

            return true;
        } catch (\Throwable $e) {
            // Release the claim so the scheduled sweep retries it.
            FeedbackSession::whereKey($sessionId)->update(['owner_notified_at' => null]);
            report($e);

            return false;
        }
    }

    /** Feedback completed a while ago without a saved review (customer left early) → still email the rating. */
    public function sweep(int $graceMinutes = 15): int
    {
        $ids = FeedbackSession::whereNotNull('completed_at')->whereNull('owner_notified_at')
            ->where('completed_at', '<=', now()->subMinutes($graceMinutes))
            ->where('completed_at', '>=', now()->subDays(2))
            ->orderBy('id')->limit(200)->pluck('id');

        return $ids->filter(fn ($id) => $this->send((int) $id))->count();
    }
}
