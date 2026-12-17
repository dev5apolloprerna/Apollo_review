<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\Order;
use App\Models\Refund;
use App\Models\Reseller;
use App\Models\ResellerUser;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());
        Paginator::useTailwind();

        Relation::morphMap([
            'business_account' => BusinessAccount::class, 'reseller' => Reseller::class, 'user' => User::class,
            'admin' => Admin::class, 'reseller_user' => ResellerUser::class, 'order' => Order::class, 'refund' => Refund::class,
            'subscription' => \App\Models\Subscription::class, 'campaign' => \App\Models\ReviewCampaign::class,
            'invoice' => \App\Models\Invoice::class, 'payout' => \App\Models\ResellerPayoutRequest::class,
            'physical_order' => \App\Models\PhysicalOrder::class, 'policy' => \App\Models\PolicyPage::class,
            'mandate' => \App\Models\PaymentMandate::class, 'setting' => \App\Models\Setting::class, 'role' => \App\Models\Role::class,
            'tax_category' => \App\Models\TaxCategory::class, 'plan' => \App\Models\SubscriptionPlan::class, 'coupon' => \App\Models\Coupon::class,
            'commission_rule' => \App\Models\ResellerCommissionRule::class, 'payout_profile' => \App\Models\ResellerPayoutProfile::class,
            'pricing_profile' => \App\Models\ResellerPricingProfile::class, 'plan_price' => \App\Models\ResellerPlanPrice::class,
            'company_tax_profile' => \App\Models\CompanyTaxProfile::class, 'expense' => \App\Models\Expense::class,
            'ai_rate' => \App\Models\AiModelRate::class, 'ai_prompt' => \App\Models\AiPromptVersion::class, 'ai_package' => \App\Models\AiAllowancePackage::class,
            'product' => \App\Models\PhysicalProduct::class, 'notification_template' => \App\Models\NotificationTemplate::class,
            'whatsapp_package' => \App\Models\WhatsappPackage::class,
            'whatsapp_template' => \App\Models\WhatsappTemplate::class,
        ]);

        // Tenant ownership: a customer can only touch records of their own business account.
        Gate::define('own', fn ($user, $model) => $user instanceof User && (int) $model->business_account_id === (int) $user->business_account_id);
        // Reseller can only see customers currently assigned to them AND who allow reseller access.
        Gate::define('reseller-manage', fn ($user, BusinessAccount $account) => $user instanceof ResellerUser
            && $user->reseller->ownsCustomer($account->id) && $account->reseller_access_allowed);
        Gate::define('reseller-view', fn ($user, BusinessAccount $account) => $user instanceof ResellerUser && $user->reseller->ownsCustomer($account->id));

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);
        RateLimiter::for('admin-login', fn (Request $r) => [
            Limit::perMinute(3)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perHour(20)->by($r->ip()),
        ]);
        // Signup: generous per-IP limit (offices/shared networks), strict per-email limit. IP limit is an Admin setting.
        RateLimiter::for('register', fn (Request $r) => [
            Limit::perHour(max(1, (int) \App\Models\Setting::get('abuse.register_per_ip_per_hour', 30)))->by('reg-ip:'.$r->ip()),
            Limit::perHour(5)->by('reg-email:'.strtolower((string) $r->input('email'))),
        ]);
        RateLimiter::for('public-qr', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('ai-generate', fn (Request $r) => [Limit::perMinute(4)->by($r->ip()), Limit::perHour(30)->by($r->ip())]);
        RateLimiter::for('webhooks', fn (Request $r) => Limit::perMinute(300));
        RateLimiter::for('api-public', fn (Request $r) => Limit::perMinute(60)->by('api-pub:'.$r->ip()));
        RateLimiter::for('api-business', fn (Request $r) => Limit::perMinute(120)->by('api-biz:'.(optional($r->attributes->get('api_key'))->id ?? $r->ip())));

        Event::listen(Login::class, function (Login $e) {
            if ($e->user instanceof Admin) {
                $e->user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->save();
                app(\App\Services\AuditLogger::class)->log('admin.login', $e->user);
            }
            if ($e->user instanceof ResellerUser) {
                app(\App\Services\AuditLogger::class)->log('reseller.login', $e->user);
            }
        });
    }
}
