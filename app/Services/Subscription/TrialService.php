<?php

namespace App\Services\Subscription;

use App\Models\BusinessAccount;
use App\Models\ReviewCampaign;
use App\Models\Setting;
use App\Models\Subscription;
use App\Services\Notifier;
use Illuminate\Support\Facades\DB;

/**
 * Free trial: starts when the first QR campaign is activated. Ends at N days OR M successful AI generations,
 * whichever comes first. Failed generations never count; regenerations that succeed do count.
 */
class TrialService
{
    public function __construct(private Notifier $notifier) {}

    public function isEligible(BusinessAccount $account): bool
    {
        return Setting::bool('trial.enabled', true) && ! $account->trial_used
            && ! Subscription::where('business_account_id', $account->id)->exists();
    }

    public function start(BusinessAccount $account, ReviewCampaign $campaign): ?Subscription
    {
        return DB::transaction(function () use ($account, $campaign) {
            $acc = BusinessAccount::whereKey($account->id)->lockForUpdate()->first();
            if (! $this->isEligible($acc)) {
                return null;
            }
            $days = Setting::int('trial.days', 7);
            $ai = Setting::int('trial.ai_generations', 5);
            $sub = Subscription::create([
                'business_account_id' => $acc->id,
                'review_campaign_id' => $campaign->id,
                'is_trial' => true,
                'status' => 'trial',
                'source' => 'trial',
                'starts_at' => now(),
                'expires_at' => now()->addDays($days),
                'ai_allowance' => $ai,
                'usage_period_started_at' => now(),
                'plan_snapshot' => ['name' => 'Free Trial', 'days' => $days, 'ai_allowance' => $ai, 'qr_allowance' => 1,
                    'profile_allowance' => Setting::int('trial.business_profiles', 1), 'regeneration_allowance' => Setting::int('trial.regenerations_per_session', 1)],
            ]);
            $acc->update(['trial_used' => true]);
            // Free WhatsApp messages come with the trial (default 5). Added once per business, valid while the trial runs.
            app(\App\Services\Whatsapp\WhatsappCredits::class)->grantTrial($acc->id, $sub->expires_at);
            $this->notifier->send('trial_activated', $acc->owner, [
                'name' => $acc->owner?->name, 'expires_on' => $sub->expires_at->format('d M Y'), 'ai_allowance' => $ai,
                'action_url' => route('dashboard'),
            ], "trial_activated:{$sub->id}");

            return $sub;
        });
    }

    /** Called after each successful generation: close the trial as soon as the AI limit is reached. */
    public function afterGeneration(Subscription $sub): void
    {
        if (! $sub->is_trial) {
            return;
        }
        $sub->refresh();
        $remaining = $sub->ai_allowance - $sub->ai_used;
        $owner = $sub->businessAccount->owner;
        if ($remaining === Setting::int('trial.notify_ai_remaining', 1)) {
            $this->notifier->send('trial_ai_almost_exhausted', $owner, ['name' => $owner?->name, 'remaining' => $remaining, 'action_url' => route('subscriptions.index')], "trial_ai_low:{$sub->id}");
        }
        if ($remaining <= 0 && $sub->status === 'trial') {
            // The draft just generated stays editable/copyable; only subsequent generations are blocked.
            $this->expire($sub, 'ai_limit');
        }
    }

    public function expire(Subscription $sub, string $reason = 'time'): void
    {
        DB::transaction(function () use ($sub, $reason) {
            $s = Subscription::whereKey($sub->id)->lockForUpdate()->first();
            if ($s->status !== 'trial') {
                return;
            }
            $s->transitionTo('expired');
            $s->save();
            $owner = $s->businessAccount->owner;
            $this->notifier->send('trial_expired', $owner, ['name' => $owner?->name, 'reason' => $reason === 'ai_limit' ? 'all trial AI generations were used' : 'the trial period ended', 'action_url' => route('subscriptions.index')], "trial_expired:{$s->id}");
        });
    }

    /** Scheduled: expire by time, and send the "N days left" reminder. */
    public function sweep(): void
    {
        Subscription::where('is_trial', true)->where('status', 'trial')->where('expires_at', '<=', now())->each(fn ($s) => $this->expire($s));
        $days = Setting::int('trial.notify_days_before', 2);
        Subscription::where('is_trial', true)->where('status', 'trial')
            ->whereBetween('expires_at', [now()->addDays($days)->startOfDay(), now()->addDays($days)->endOfDay()])
            ->each(function ($s) use ($days) {
                $owner = $s->businessAccount->owner;
                $this->notifier->send('trial_nearing_expiry', $owner, ['name' => $owner?->name, 'days' => $days, 'expires_on' => $s->expires_at->format('d M Y'), 'action_url' => route('subscriptions.index')], "trial_near:{$s->id}");
            });
    }
}
