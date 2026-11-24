<?php

namespace App\Services\Subscription;

use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\ComplimentaryEntitlement;
use App\Models\ReviewCampaign;
use App\Models\Subscription;
use App\Models\SubscriptionExtension;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\Payments\RazorpayGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin manual extensions & complimentary entitlements.
 * - Time and AI allowance are independent: a time-only extension never restores exhausted AI.
 * - Complimentary changes create no payment, order, revenue or invoice.
 * - Every change writes subscription_extensions (immutable) + audit_logs, and notifies the customer.
 */
class ExtensionService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier, private RazorpayGateway $gateway) {}

    /**
     * @param  array{mode:string,days?:int,months?:int,until?:string,start_from?:string,additional_ai?:int,reason:string,type?:string,payment_reference?:string,mandate_resolution?:string}  $input
     */
    public function preview(Subscription $sub, array $input): array
    {
        $now = CarbonImmutable::now();
        $usable = $sub->expires_at && $sub->expires_at > $now;
        $base = $usable ? CarbonImmutable::parse($sub->expires_at) : $now;
        if (! $usable && ! empty($input['start_from'])) {
            $base = CarbonImmutable::parse($input['start_from']);
        }
        $newExpiry = match ($input['mode']) {
            'days' => $base->addDays((int) $input['days']),
            'months' => $base->addMonthsNoOverflow((int) $input['months']),
            'until_date' => CarbonImmutable::parse($input['until'])->endOfDay(),
            default => throw new \InvalidArgumentException('Unknown extension mode'),
        };
        if ($newExpiry <= $now || ($sub->expires_at && $newExpiry <= $sub->expires_at)) {
            throw new \DomainException('The new expiry date must be later than both today and the current expiry.');
        }

        return [
            'starts_at' => $sub->starts_at, 'current_expiry' => $sub->expires_at, 'base' => $base,
            'new_expiry' => $newExpiry, 'current_ai' => $sub->ai_allowance, 'ai_used' => $sub->ai_used,
            'new_ai' => $sub->ai_allowance + (int) ($input['additional_ai'] ?? 0),
            'mandate_conflict' => $sub->auto_renew && $sub->mandate && in_array($sub->mandate->status, ['active', 'authenticated'], true),
        ];
    }

    public function extend(Subscription $sub, Admin $admin, array $input): SubscriptionExtension
    {
        $type = $input['type'] ?? 'complimentary';
        if ($type === 'paid' && empty($input['payment_reference'])) {
            throw new \DomainException('Paid extensions must be created through the order & payment workflow.');
        }

        return DB::transaction(function () use ($sub, $admin, $input, $type) {
            $s = Subscription::whereKey($sub->id)->lockForUpdate()->firstOrFail();
            $p = $this->preview($s, $input);

            // Auto-renew coordination: never silently leave the mandate debiting on the old date.
            $resolution = null;
            if ($p['mandate_conflict']) {
                $resolution = $input['mandate_resolution'] ?? null;
                if (! in_array($resolution, ['cancel_mandate', 'gateway_updated'], true)) {
                    throw new \DomainException('This subscription has an active auto-renew mandate. Choose how to resolve the billing date before extending.');
                }
                if ($resolution === 'cancel_mandate') {
                    $this->gateway->cancelSubscription($s->mandate->gateway_subscription_id);
                    $s->mandate->update(['status' => 'cancelled']);
                    $s->auto_renew = false;
                }
            }

            $previousExpiry = $s->expires_at;
            $previousAi = $s->ai_allowance;
            $s->expires_at = $p['new_expiry'];
            $s->ai_allowance = $p['new_ai'];
            if (in_array($s->status, ['expired', 'grace_period', 'payment_failed'], true)) {
                $s->transitionTo($s->is_trial ? 'trial' : 'active');
                $s->grace_ends_at = null;
            }
            $s->save();

            $ext = SubscriptionExtension::create([
                'subscription_id' => $s->id, 'admin_id' => $admin->id, 'extension_type' => $type, 'mode' => $input['mode'],
                'previous_expires_at' => $previousExpiry, 'new_expires_at' => $s->expires_at,
                'previous_ai_allowance' => $previousAi, 'new_ai_allowance' => $s->ai_allowance,
                'reason' => $input['reason'], 'payment_reference' => $input['payment_reference'] ?? null, 'mandate_resolution' => $resolution,
            ]);
            if ($type === 'complimentary') {
                ComplimentaryEntitlement::create([
                    'business_account_id' => $s->business_account_id, 'admin_id' => $admin->id,
                    'type' => $s->is_trial ? 'trial_extension' : 'subscription', 'subscription_id' => $s->id,
                    'days' => (int) round($previousExpiry ? $previousExpiry->diffInDays($s->expires_at) : 0),
                    'quantity' => $s->ai_allowance - $previousAi, 'reason' => $input['reason'],
                ]);
            }
            $this->audit->log('subscription.extended', $s,
                ['expires_at' => $previousExpiry?->toIso8601String(), 'ai_allowance' => $previousAi, 'campaign_id' => $s->review_campaign_id],
                ['expires_at' => $s->expires_at->toIso8601String(), 'ai_allowance' => $s->ai_allowance, 'type' => $type, 'payment_reference' => $input['payment_reference'] ?? null],
                $input['reason']);

            $owner = $s->businessAccount->owner;
            $this->notifier->send('subscription_extended', $owner, ['name' => $owner?->name, 'campaign' => $s->campaign?->name, 'expires_on' => $s->expires_at->format('d M Y'), 'action_url' => route('subscriptions.index')], "sub_ext:{$ext->id}");

            return $ext;
        });
    }

    /** AI credits granted separately from time. */
    public function grantAiCredits(Subscription $sub, Admin $admin, int $credits, string $reason): void
    {
        DB::transaction(function () use ($sub, $admin, $credits, $reason) {
            $s = Subscription::whereKey($sub->id)->lockForUpdate()->firstOrFail();
            $before = $s->ai_allowance;
            $s->increment('ai_allowance', $credits);
            ComplimentaryEntitlement::create(['business_account_id' => $s->business_account_id, 'admin_id' => $admin->id, 'type' => 'ai_credits', 'subscription_id' => $s->id, 'quantity' => $credits, 'reason' => $reason]);
            $this->audit->log('subscription.ai_credits_granted', $s, ['ai_allowance' => $before], ['ai_allowance' => $before + $credits], $reason);
            $owner = $s->businessAccount->owner;
            $this->notifier->send('ai_allowance_increased', $owner, ['name' => $owner?->name, 'credits' => $credits, 'campaign' => $s->campaign?->name], 'ai_grant:'.$s->id.':'.now()->timestamp);
        });
    }

    /** Complimentary QR campaign: an entitlement the customer can activate on a new campaign. */
    public function grantComplimentaryQr(BusinessAccount $account, Admin $admin, int $days, int $ai, string $reason): ComplimentaryEntitlement
    {
        $e = ComplimentaryEntitlement::create(['business_account_id' => $account->id, 'admin_id' => $admin->id, 'type' => 'qr_campaign', 'days' => $days, 'quantity' => $ai, 'reason' => $reason]);
        $this->audit->log('entitlement.qr_granted', $account, null, ['days' => $days, 'ai' => $ai], $reason);
        $this->notifier->send('complimentary_granted', $account->owner, ['name' => $account->owner?->name, 'what' => "1 additional QR campaign ({$days} days, {$ai} AI generations)"], "comp_qr:{$e->id}");

        return $e;
    }

    /** Complimentary subscription on an existing campaign (no order, no invoice, no revenue). */
    public function grantComplimentarySubscription(ReviewCampaign $campaign, ?Admin $admin, int $days, int $ai, string $reason, ?ComplimentaryEntitlement $from = null): Subscription
    {
        return DB::transaction(function () use ($campaign, $admin, $days, $ai, $reason, $from) {
            $sub = Subscription::create([
                'business_account_id' => $campaign->business_account_id, 'review_campaign_id' => $campaign->id,
                'status' => 'active', 'source' => 'complimentary', 'starts_at' => now(), 'expires_at' => now()->addDays($days),
                'ai_allowance' => $ai, 'usage_period_started_at' => now(),
                'plan_snapshot' => ['name' => 'Complimentary', 'price_paid' => 0, 'ai_allowance' => $ai, 'duration' => $days, 'duration_unit' => 'day', 'usage_reset' => 'term', 'regeneration_allowance' => 2, 'profile_allowance' => 1],
            ]);
            if ($from) {
                $from->update(['consumed' => true, 'subscription_id' => $sub->id]);
            } else {
                ComplimentaryEntitlement::create(['business_account_id' => $campaign->business_account_id, 'admin_id' => $admin?->id, 'type' => 'subscription', 'subscription_id' => $sub->id, 'days' => $days, 'quantity' => $ai, 'reason' => $reason, 'consumed' => true]);
            }
            if ($campaign->status === 'draft') {
                $campaign->forceFill(['status' => 'active', 'activated_at' => now()])->save();
            }
            $this->audit->log('subscription.complimentary_granted', $sub, null, ['days' => $days, 'ai' => $ai], $reason);

            return $sub;
        });
    }
}
