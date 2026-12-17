<?php

namespace App\Services\Subscription;

use App\Models\BusinessAccount;
use App\Models\OrderItem;
use App\Models\ReviewCampaign;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Collection;

/**
 * What a business sees of its subscriptions. A term its reseller bought is never shown to the business: no plan name,
 * price, dates or history. The QR keeps working (EntitlementService does not look at the buyer), so the panel only
 * says that the QR is active through the partner; otherwise the business would be asked to pay for it again.
 */
class CustomerPlanVisibility
{
    public function __construct(private EntitlementService $entitlements) {}

    /**
     * Sets on the campaign: subscription (what the business may see, or null), plan_managed (the current or last term
     * was bought by a reseller) and plan_running (the QR works right now).
     */
    public function apply(ReviewCampaign $campaign): ReviewCampaign
    {
        $latest = $this->entitlements->latestFor($campaign);
        $visible = $latest ? $this->visible($latest) : null;
        $running = (bool) $latest?->isUsable();

        return $campaign->setAttribute('subscription', $visible)->setAttribute('plan_running', $running)
            ->setAttribute('plan_managed', $latest !== null && $this->managed($latest, $visible));
    }

    /**
     * The subscription as the business may see it. If both the reseller and the business paid for terms, this is a
     * read-only copy that holds only the business's own latest term.
     */
    public function visible(Subscription $s): ?Subscription
    {
        $items = $this->purchases($s);
        if (! $items->contains(fn ($i) => $i->order->purchaser_type === 'reseller')) {
            return $s;
        }
        $own = $items->last(fn ($i) => $i->order->purchaser_type === 'customer' && $i->order->status !== 'refunded');
        if (! $own) {
            return null;
        }
        [$start, $end] = $this->term($own, $s, $items);
        if ($end->isPast() && $s->isUsable()) {
            return null; // its own term is over; the QR runs on a later term of the reseller
        }
        $copy = clone $s;

        return $copy->forceFill(['starts_at' => $start, 'expires_at' => $end, 'plan_snapshot' => ['name' => $this->planName($own), 'plan_id' => $own->item_id, 'price_paid' => $own->total_amount] + (array) $s->plan_snapshot]);
    }

    /** History rows: one per subscription, or one per own purchase when a reseller also paid for that subscription. */
    public function history(BusinessAccount $account): Collection
    {
        return Subscription::where('business_account_id', $account->id)->with('campaign', 'extensions', 'purchases.order')->latest()->get()->flatMap(function (Subscription $s) {
            $items = $this->purchases($s);
            $row = ['campaign' => $s->campaign?->name, 'extensions' => $s->extensions->count()];
            if (! $items->contains(fn ($i) => $i->order->purchaser_type === 'reseller')) {
                return [$row + ['plan' => $s->snapshot('name'), 'source' => label($s->source), 'start' => $s->starts_at, 'end' => $s->expires_at, 'status' => $s->status]];
            }

            return $items->filter(fn ($i) => $i->order->purchaser_type === 'customer')->reverse()->map(function ($i) use ($row, $s, $items) {
                [$start, $end] = $this->term($i, $s, $items);
                $status = match (true) {
                    $i->order->status === 'refunded' => 'refunded', $end->isPast() => 'expired', $start->isFuture() => 'scheduled', default => 'active',
                };

                return ['extensions' => 0, 'plan' => $this->planName($i), 'source' => 'Direct', 'start' => $start, 'end' => $end, 'status' => $status] + $row;
            });
        })->values();
    }

    /** The business may switch on auto-renew only for a subscription whose last term it bought itself. */
    public function mayManage(Subscription $s): bool
    {
        return $s->lastPaidBy() !== 'reseller';
    }

    private function managed(Subscription $s, ?Subscription $visible): bool
    {
        return $visible === null || ($visible !== $s && $s->isUsable() && $visible->starts_at->isFuture());
    }

    private function purchases(Subscription $s): Collection
    {
        $s->loadMissing('purchases.order');

        return $s->purchases->filter(fn ($i) => $i->order !== null)->values();
    }

    /** Purchases made before terms were recorded have no dates: use the subscription's own, or payment date + plan length. */
    private function term(OrderItem $item, Subscription $s, Collection $items): array
    {
        $start = $item->term_starts_at ?? $item->order->paid_at ?? $item->created_at;
        if ($items->last()->is($item)) {
            return [$start, $s->expires_at]; // includes extensions granted by Admin
        }
        $plan = $item->term_ends_at ? null : SubscriptionPlan::find($item->item_id);

        return [$start, $item->term_ends_at ?? SubscriptionService::addDuration($start->toImmutable(), (int) ($plan->duration ?? 30), $plan->duration_unit ?? 'day')];
    }

    private function planName(OrderItem $item): string
    {
        return $item->meta['plan_name'] ?? SubscriptionPlan::whereKey($item->item_id)->value('name') ?? 'Subscription';
    }
}
