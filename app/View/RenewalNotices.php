<?php

namespace App\View;

use App\Models\BusinessAccount;
use App\Services\Subscription\CustomerPlanVisibility;

/**
 * Renewal / "needs a plan" messages for the business panel, one per QR campaign:
 * - trial ended or paid plan expired           → Renew
 * - plan ends within the reminder window       → Renew early
 * - new business profile whose QR has no plan  → Choose plan (only the first QR gets the free trial)
 */
class RenewalNotices
{
    /** @return array<int, array{level:string, text:string, action:string, url:string}> */
    public static function for(?BusinessAccount $account): array
    {
        if (! $account) {
            return [];
        }
        $plans = app(CustomerPlanVisibility::class);
        $soon = max(1, (int) \App\Models\Setting::int('subscription.renew_banner_days', 3));
        $notices = [];

        foreach ($account->campaigns()->with('profile')->whereIn('status', ['active', 'draft', 'paused'])->get() as $c) {
            $name = $c->profile?->name ?? $c->name;
            $url = route('checkout', ['plan' => 'pick', 'campaign' => $c->id]);
            $latest = $plans->apply($c)->subscription;
            $current = $latest?->isUsable() ? $latest : null;
            if ($c->plan_managed) {
                // The reseller bought this term and is reminded about it. The business hears only that its QR has stopped.
                if (! $c->plan_running) {
                    $notices[] = ['level' => 'danger', 'text' => "“{$name}” has no active plan. Contact your partner, or choose a plan yourself to keep AI review drafts and full feedback working.", 'action' => 'Choose a plan', 'url' => $url];
                }

                continue;
            }

            if (! $latest) {
                if ($c->status === 'draft' && $account->trial_used) {
                    $notices[] = ['level' => 'info', 'text' => "“{$name}” needs a paid plan before its QR can collect reviews. The free trial is only for your first business.", 'action' => 'Choose plan', 'url' => $url];
                }

                continue;
            }
            if (! $current) {
                $what = $latest->is_trial ? 'Your free trial' : 'Your '.$latest->snapshot('name', 'plan').' plan';
                $notices[] = ['level' => 'danger', 'text' => "{$what} for “{$name}” ended on ".$latest->expires_at?->format('d M Y').'. Renew now to keep AI review drafts and full feedback working.', 'action' => 'Renew now', 'url' => $url];

                continue;
            }
            $daysLeft = (int) ceil(now()->diffInHours($current->expires_at, false) / 24);
            if ($daysLeft <= $soon && ! $current->auto_renew) {
                $what = $current->is_trial ? 'Your free trial' : 'Your plan';
                $notices[] = ['level' => 'warning', 'text' => "{$what} for “{$name}” ends ".($daysLeft <= 0 ? 'today' : "in {$daysLeft} day".($daysLeft > 1 ? 's' : '')).' ('.$current->expires_at->format('d M Y').').', 'action' => $current->is_trial ? 'Choose a plan' : 'Renew', 'url' => $url];
            }
        }

        return $notices;
    }
}
