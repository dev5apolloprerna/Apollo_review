<?php

namespace App\Services\Subscription;

use App\Models\BusinessAccount;
use App\Models\ReviewCampaign;
use App\Models\Subscription;
use Illuminate\Support\Collection;

/**
 * What a business sees of its subscriptions.
 *
 * From 21 Dec 2026 a plan bought for the business by its reseller is shown in full to the business: plan name, start
 * and expiry dates, status, AI allowance, extensions and history, and the business can renew it (Renew Now, or
 * auto-renew) itself. Only the reseller's ORDER, INVOICE, PAYMENT and the PRICE the reseller paid stay hidden: the
 * customer's order / invoice / payment pages already list only orders the business placed itself
 * (purchaser_type = customer), and no subscription screen shows a price.
 * "partner_bought" (attribute) says the current or last term was bought by the reseller, for a short note.
 */
class CustomerPlanVisibility
{
    public function __construct(private EntitlementService $entitlements) {}

    /**
     * Sets on the campaign: subscription (the latest subscription, or null), plan_running (the QR works right now),
     * partner_bought (the last term was bought by the reseller) and plan_managed (kept for older views: always false now,
     * because the business sees and renews the plan itself).
     */
    public function apply(ReviewCampaign $campaign): ReviewCampaign
    {
        $latest = $this->entitlements->latestFor($campaign);

        return $campaign->setAttribute('subscription', $latest)->setAttribute('plan_running', (bool) $latest?->isUsable())
            ->setAttribute('partner_bought', $latest !== null && $latest->lastPaidBy() === 'reseller')
            ->setAttribute('plan_managed', false);
    }

    /** The subscription as the business may see it: all of it (no price is shown on any business screen). */
    public function visible(Subscription $s): ?Subscription
    {
        return $s;
    }

    /** History rows: one per subscription, with "Through your partner" when the reseller bought a term of it. */
    public function history(BusinessAccount $account): Collection
    {
        return Subscription::where('business_account_id', $account->id)->with('campaign', 'extensions', 'purchases.order')->latest()->get()->map(function (Subscription $s) {
            $byPartner = $this->purchases($s)->contains(fn ($i) => $i->order->purchaser_type === 'reseller');

            return ['campaign' => $s->campaign?->name, 'extensions' => $s->extensions->count(), 'plan' => $s->is_trial ? 'Free trial' : $s->snapshot('name'),
                'source' => $byPartner ? 'Through your partner' : label($s->source), 'start' => $s->starts_at, 'end' => $s->expires_at, 'status' => $s->isUsable() ? $s->status : ($s->status === 'cancelled' ? 'cancelled' : 'expired')];
        })->values();
    }

    /** The business may switch auto-renew on or off for any of its subscriptions, also one its reseller bought. */
    public function mayManage(Subscription $s): bool
    {
        return true;
    }

    private function purchases(Subscription $s): Collection
    {
        $s->loadMissing('purchases.order');

        return $s->purchases->filter(fn ($i) => $i->order !== null)->values();
    }
}
