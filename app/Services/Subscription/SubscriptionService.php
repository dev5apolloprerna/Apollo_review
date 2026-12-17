<?php

namespace App\Services\Subscription;

use App\Models\ReviewCampaign;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function __construct(private Notifier $notifier) {}

    public static function planSnapshot(SubscriptionPlan $plan, int $pricePaid): array
    {
        return [
            'plan_id' => $plan->id, 'code' => $plan->code, 'name' => $plan->name, 'kind' => $plan->kind,
            'price_paid' => $pricePaid, 'duration' => $plan->duration, 'duration_unit' => $plan->duration_unit,
            'ai_allowance' => $plan->ai_allowance, 'qr_allowance' => $plan->qr_allowance,
            'profile_allowance' => $plan->profile_allowance, 'regeneration_allowance' => $plan->regeneration_allowance,
            'question_generation_allowance' => $plan->question_generation_allowance, 'usage_reset' => $plan->usage_reset,
            'features' => $plan->features, 'captured_at' => now()->toIso8601String(),
        ];
    }

    public static function addDuration(CarbonImmutable $from, int $duration, string $unit): CarbonImmutable
    {
        return match ($unit) {
            'month' => $from->addMonthsNoOverflow($duration),
            'year' => $from->addYearsNoOverflow($duration),
            default => $from->addDays($duration),
        };
    }

    /**
     * Activate or renew a paid term for a campaign. Active → extend from paid-through expiry.
     * Expired → new period from now. Uses a row lock so concurrent auto + manual renewals cannot double-extend
     * (callers additionally guarantee one call per order item via order_items.fulfilled_at).
     */
    public function activatePaidTerm(ReviewCampaign $campaign, SubscriptionPlan $plan, int $pricePaid, string $source = 'direct', bool $autoRenew = false): Subscription
    {
        return DB::transaction(function () use ($campaign, $plan, $pricePaid, $source, $autoRenew) {
            $current = Subscription::where('review_campaign_id', $campaign->id)->where('is_trial', false)
                ->whereNotIn('status', ['pending_payment', 'cancelled'])->orderByDesc('expires_at')->lockForUpdate()->first();
            $snapshot = self::planSnapshot($plan, $pricePaid);
            $now = CarbonImmutable::now();

            if ($current && $current->isUsable()) {
                $from = CarbonImmutable::parse($current->expires_at);
                $current->expires_at = self::addDuration($from, $plan->duration, $plan->duration_unit);
                $current->transitionTo('active');
                $current->grace_ends_at = null;
                if ($current->snapshot('usage_reset') === 'term' || $plan->usage_reset === 'term') {
                    // Unused allowance carries over within the paid-through window; new term adds its allowance.
                    $current->ai_allowance += $plan->ai_allowance;
                }
                $current->plan_snapshot = $snapshot;
                $current->subscription_plan_id = $plan->id;
                $current->auto_renew = $current->auto_renew || $autoRenew;
                $current->save();
                $sub = $current;
            } else {
                $sub = $current ?? new Subscription(['business_account_id' => $campaign->business_account_id, 'review_campaign_id' => $campaign->id]);
                if ($sub->exists) {
                    $sub->transitionTo('active');
                } else {
                    $sub->status = 'active';
                }
                $sub->fill([
                    'subscription_plan_id' => $plan->id, 'plan_snapshot' => $snapshot, 'is_trial' => false, 'source' => $source,
                    'starts_at' => $now, 'expires_at' => self::addDuration($now, $plan->duration, $plan->duration_unit),
                    'grace_ends_at' => null, 'ai_allowance' => $plan->ai_allowance, 'ai_used' => 0, 'ai_reserved' => 0,
                    'usage_period_started_at' => $now, 'auto_renew' => $autoRenew,
                ]);
                $sub->save();
            }

            // A paid plan supersedes any running trial on the same campaign (preserving history).
            Subscription::where('review_campaign_id', $campaign->id)->where('is_trial', true)->where('status', 'trial')
                ->update(['status' => 'expired']);

            if ($campaign->status === 'draft') {
                $campaign->forceFill(['status' => 'active', 'activated_at' => now()])->save();
            }

            return $sub->fresh();
        });
    }

    public function addAiCredits(Subscription $sub, int $credits): void
    {
        Subscription::whereKey($sub->id)->increment('ai_allowance', $credits);
    }

    public function cancelAutoRenew(Subscription $sub): void
    {
        $sub->update(['auto_renew' => false]);
    }

    /** Scheduled expiry handling with grace period. */
    public function sweepExpiries(): void
    {
        $graceDays = Setting::int('subscription.grace_days', 3);

        Subscription::where('is_trial', false)->where('status', 'active')->where('expires_at', '<=', now())->each(function (Subscription $s) use ($graceDays) {
            DB::transaction(function () use ($s, $graceDays) {
                $s = Subscription::whereKey($s->id)->lockForUpdate()->first();
                if ($s->status !== 'active' || $s->expires_at > now()) {
                    return;
                }
                if ($s->auto_renew && $graceDays > 0) {
                    $s->transitionTo('grace_period');
                    $s->grace_ends_at = $s->expires_at->copy()->addDays($graceDays);
                } else {
                    $s->transitionTo('expired');
                }
                $s->save();
                if ($s->status === 'expired') {
                    $this->notifyExpired($s);
                }
            });
        });

        Subscription::whereIn('status', ['grace_period', 'payment_failed'])->where(fn ($q) => $q->where('grace_ends_at', '<=', now())->orWhere(fn ($q) => $q->whereNull('grace_ends_at')->where('expires_at', '<=', now())))
            ->each(function (Subscription $s) {
                $s->transitionTo('expired');
                $s->save();
                $this->notifyExpired($s);
            });
    }

    private function notifyExpired(Subscription $s): void
    {
        $owner = $s->businessAccount->owner;
        if ($s->lastPaidBy() !== 'reseller') {
            $this->notifier->send('subscription_expired', $owner, ['name' => $owner?->name, 'campaign' => $s->campaign?->name, 'action_url' => route('subscriptions.index')], "sub_expired:{$s->id}:{$s->expires_at?->timestamp}");
        }
        if ($reseller = $s->businessAccount->currentReseller()) {
            $this->notifier->send('reseller_customer_expired', $reseller->users()->first(), ['customer' => $s->businessAccount->name, 'campaign' => $s->campaign?->name], "rs_sub_expired:{$s->id}:{$s->expires_at?->timestamp}");
        }
    }

    public function sendRenewalReminders(): void
    {
        foreach ((array) Setting::get('subscription.reminder_days', [7, 3, 1]) as $days) {
            Subscription::where('is_trial', false)->where('status', 'active')
                ->whereBetween('expires_at', [now()->addDays((int) $days)->startOfDay(), now()->addDays((int) $days)->endOfDay()])
                ->each(function (Subscription $s) use ($days) {
                    $owner = $s->businessAccount->owner;
                    $key = $s->auto_renew ? 'auto_renewal_reminder' : 'subscription_renewal_reminder';
                    $vars = ['name' => $owner?->name, 'campaign' => $s->campaign?->name, 'days' => $days, 'expires_on' => $s->expires_at->format('d M Y'), 'action_url' => route('subscriptions.index')];
                    // A term the reseller bought is the reseller's to renew: only the reseller is reminded.
                    if ($s->lastPaidBy() !== 'reseller') {
                        $this->notifier->send($key, $owner, $vars, "{$key}:{$s->id}:{$days}:{$s->expires_at->timestamp}");
                    }
                    if ($reseller = $s->businessAccount->currentReseller()) {
                        $this->notifier->send('reseller_customer_renewal_upcoming', $reseller->users()->first(), $vars + ['customer' => $s->businessAccount->name], "rs_renew:{$s->id}:{$days}:{$s->expires_at->timestamp}");
                    }
                });
        }
    }

    /** Periodic (monthly) allowance reset for plans configured with usage_reset = monthly. */
    public function resetPeriodicUsage(): void
    {
        Subscription::where('status', 'active')->whereNotNull('plan_snapshot')->get()
            ->filter(fn ($s) => $s->snapshot('usage_reset') === 'monthly' && $s->usage_period_started_at && $s->usage_period_started_at->copy()->addMonthNoOverflow() <= now())
            ->each(function (Subscription $s) {
                DB::transaction(function () use ($s) {
                    $s = Subscription::whereKey($s->id)->lockForUpdate()->first();
                    $monthly = (int) round($s->snapshot('ai_allowance') / max(1, $this->months($s)));
                    $s->update(['ai_used' => 0, 'ai_allowance' => $monthly + $s->ai_reserved, 'usage_period_started_at' => now()]);
                });
            });
    }

    private function months(Subscription $s): int
    {
        return match ($s->snapshot('duration_unit')) {
            'year' => 12 * (int) $s->snapshot('duration'),
            'month' => (int) $s->snapshot('duration'),
            default => max(1, (int) round(((int) $s->snapshot('duration')) / 30)),
        };
    }
}
