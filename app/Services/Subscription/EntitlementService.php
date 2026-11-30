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

    /**
     * How many business profiles an account may create. Profiles are not tied to one plan any more: each profile
     * gets its own QR campaign, and each campaign needs its own subscription (only the very first one gets the free trial).
     */
    public function profileAllowance(BusinessAccount $account): int
    {
        return max(1, \App\Models\Setting::int('profiles.max_per_account', 20));
    }

    public function trialSubscription(BusinessAccount $account): ?Subscription
    {
        return Subscription::where('business_account_id', $account->id)->where('is_trial', true)->latest()->first();
    }
}
