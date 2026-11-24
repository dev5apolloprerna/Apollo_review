<?php

namespace App\Services\Subscription;

use App\Models\BusinessAccount;
use App\Models\ReviewCampaign;
use App\Models\Subscription;

/**
 * Single source of truth for "is this campaign entitled right now?" — evaluated on every protected request,
 * so access never depends solely on scheduled expiry jobs.
 */
class EntitlementService
{
    public function currentFor(ReviewCampaign $campaign): ?Subscription
    {
        return Subscription::where('review_campaign_id', $campaign->id)
            ->whereIn('status', ['trial', 'active', 'grace_period', 'payment_failed'])
            ->orderByDesc('expires_at')->get()
            ->first(fn (Subscription $s) => $s->isUsable());
    }

    /** Latest subscription regardless of state (for display / renewal). */
    public function latestFor(ReviewCampaign $campaign): ?Subscription
    {
        return Subscription::where('review_campaign_id', $campaign->id)->whereNotIn('status', ['pending_payment', 'cancelled'])
            ->orderByDesc('expires_at')->first();
    }

    public function canGenerateAi(ReviewCampaign $campaign): bool
    {
        if ($campaign->status !== 'active' || ! $campaign->businessAccount?->isActive()) {
            return false;
        }
        $sub = $this->currentFor($campaign);

        return $sub !== null && $sub->aiRemaining() > 0;
    }

    public function profileAllowance(BusinessAccount $account): int
    {
        $allowance = Subscription::where('business_account_id', $account->id)->get()
            ->filter(fn ($s) => $s->isUsable())
            ->sum(fn ($s) => (int) $s->snapshot('profile_allowance', 1));

        return max(1, (int) $allowance);
    }

    public function trialSubscription(BusinessAccount $account): ?Subscription
    {
        return Subscription::where('business_account_id', $account->id)->where('is_trial', true)->latest()->first();
    }
}
