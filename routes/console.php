<?php

use App\Models\Blog;
use App\Models\Coupon;
use App\Models\ReportExport;
use App\Models\Reseller;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Services\Ai\AiAllowanceService;
use App\Services\Finance\SettlementImportService;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\WalletService;
use App\Services\Subscription\SubscriptionService;
use App\Services\Subscription\TrialService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

/*
| Scheduled jobs. All are idempotent (dedupe keys, state checks, row locks) and use withoutOverlapping().
| Expiry is ALSO enforced live on every request (Subscription::isUsable), so a missed run never grants access.
| Cron: * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1
*/

Artisan::command('apollo:trials', fn () => app(TrialService::class)->sweep())->purpose('Expire trials & send trial reminders');
Artisan::command('apollo:subscriptions', fn () => app(SubscriptionService::class)->sweepExpiries())->purpose('Expire subscriptions, apply grace periods');
Artisan::command('apollo:renewal-reminders', fn () => app(SubscriptionService::class)->sendRenewalReminders())->purpose('Customer & reseller renewal reminders');
Artisan::command('apollo:ai-reset', fn () => app(SubscriptionService::class)->resetPeriodicUsage())->purpose('Monthly AI allowance resets');
Artisan::command('apollo:ai-reservations', fn () => $this->info(app(AiAllowanceService::class)->releaseStale().' released'))->purpose('Release stale AI reservations');
Artisan::command('apollo:commission-holds', fn () => $this->info(app(CommissionService::class)->releaseHolds().' released'))->purpose('Release commissions after hold period');
Artisan::command('apollo:publish-blogs', function () {
    Blog::where('status', 'scheduled')->where('published_at', '<=', now())->update(['status' => 'published']);
})->purpose('Publish scheduled blog posts');
Artisan::command('apollo:expire-offers', function () {
    Coupon::where('is_active', true)->whereNotNull('expires_at')->where('expires_at', '<', now())->update(['is_active' => false]);
    SubscriptionPlan::whereNotNull('offer_ends_at')->where('offer_ends_at', '<', now())->whereNotNull('offer_customer_limit')->update(['is_public' => false]);
})->purpose('Deactivate expired coupons & offers');
Artisan::command('apollo:ai-budget-alert', function () {
    $daily = (float) Setting::get('ai.daily_alert_inr', 0);
    $monthly = (float) Setting::get('ai.monthly_alert_inr', 0);
    $today = (float) \App\Models\AiUsageLog::where('created_at', '>=', now()->startOfDay())->sum('estimated_cost_inr');
    $month = (float) \App\Models\AiUsageLog::where('created_at', '>=', now()->startOfMonth())->sum('estimated_cost_inr');
    $admin = \App\Models\Admin::whereHas('role', fn ($q) => $q->where('is_super', true))->first();
    if ($daily > 0 && $today >= $daily) {
        app(\App\Services\Notifier::class)->send('ai_budget_alert', $admin, ['period' => 'today', 'spent' => number_format($today, 2), 'limit' => $daily], 'ai_budget_d:'.now()->toDateString());
    }
    if ($monthly > 0 && $month >= $monthly) {
        app(\App\Services\Notifier::class)->send('ai_budget_alert', $admin, ['period' => 'this month', 'spent' => number_format($month, 2), 'limit' => $monthly], 'ai_budget_m:'.now()->format('Y-m'));
    }
})->purpose('AI cost alerts');
Artisan::command('apollo:wallet-reconcile', function () {
    Reseller::where('wallet_enabled', true)->each(function ($r) {
        $res = app(WalletService::class)->reconcile($r);
        if (! $res['ok']) {
            Log::critical('Wallet ledger mismatch', ['reseller' => $r->id] + $res);
        }
    });
})->purpose('Verify reseller wallet ledgers');
Artisan::command('apollo:settlements', function () {
    if (app(\App\Services\Payments\RazorpayGateway::class)->configured()) {
        $this->info(json_encode(app(SettlementImportService::class)->importFromApi(now()->subDay())));
    }
})->purpose('Import yesterday\'s gateway settlements');
Artisan::command('apollo:cleanup', function () {
    ReportExport::where('expires_at', '<', now())->whereNotNull('path')->each(function ($e) {
        Storage::disk(config('apollo.documents_disk'))->delete($e->path);
        $e->update(['path' => null, 'status' => 'expired']);
    });
    \App\Models\FeedbackSession::whereNull('completed_at')->where('created_at', '<', now()->subDays(Setting::int('retention.incomplete_feedback_days', 30)))->delete();
    \App\Models\NotificationLog::where('created_at', '<', now()->subDays(180))->delete();
})->purpose('Temp files & data retention');
// One-time, safe to repeat: copies logos saved by older versions (storage/app/public/logos) to <web root>/<slug>/logo/.
Artisan::command('apollo:move-logos', function () {
    $this->info('Business files folder: '.\App\Support\BusinessFiles::root());
    $this->info(\App\Support\BusinessFiles::migrateLegacyLogos().' logo(s) moved.');
})->purpose('Move business logos to <web root>/<business-slug>/logo/');

Schedule::command('apollo:trials')->hourly()->withoutOverlapping();
Schedule::command('apollo:subscriptions')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('apollo:renewal-reminders')->dailyAt('10:00')->withoutOverlapping();
Schedule::command('apollo:ai-reset')->hourly()->withoutOverlapping();
Schedule::command('apollo:ai-reservations')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('apollo:commission-holds')->hourly()->withoutOverlapping();
Schedule::command('apollo:publish-blogs')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('apollo:expire-offers')->hourly()->withoutOverlapping();
Schedule::command('apollo:ai-budget-alert')->hourly()->withoutOverlapping();
Schedule::command('apollo:wallet-reconcile')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('apollo:settlements')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('apollo:cleanup')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->daily();
