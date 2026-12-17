<?php

namespace Tests;

use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\Question;
use App\Models\Reseller;
use App\Models\ResellerUser;
use App\Models\ReviewCampaign;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Notification;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = DatabaseSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->withoutVite();
    }

    /** A verified, onboarded customer with one profile and one published, active campaign. */
    protected function customer(?array $sub = null): array
    {
        $user = User::factory()->owner()->create();
        $user->forceFill(['terms_accepted_at' => now()])->save(); // EnsureTermsAccepted
        $account = $user->businessAccount;
        $profile = BusinessProfile::create(['business_account_id' => $account->id, 'name' => 'Smile Dental', 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'google_review_url' => 'https://g.page/r/test/review']);
        $item = $profile->productsServices()->create(['name' => 'Dental Cleaning', 'type' => 'service']);
        $campaign = new ReviewCampaign(['business_profile_id' => $profile->id, 'name' => 'Front desk']);
        $campaign->business_account_id = $account->id;
        $campaign->status = 'active';
        $campaign->save();
        $campaign->productsServices()->attach($item->id);
        $v = $campaign->versions()->create(['version' => 1, 'status' => 'published', 'published_at' => now()]);
        Question::create(['questionnaire_version_id' => $v->id, 'title' => 'How was your overall experience?', 'type' => 'star_rating', 'is_required' => true, 'scale' => 5, 'sort_order' => 1]);
        Question::create(['questionnaire_version_id' => $v->id, 'title' => 'Staff?', 'type' => 'single_select', 'options' => ['Very helpful', 'Helpful', 'Unhelpful'], 'allow_other' => true, 'sort_order' => 2]);
        $campaign->forceFill(['active_questionnaire_version_id' => $v->id])->save();
        $subscription = null;
        if ($sub !== null) {
            $subscription = Subscription::create($sub + [
                'business_account_id' => $account->id, 'review_campaign_id' => $campaign->id, 'status' => 'active', 'source' => 'direct',
                'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(30), 'ai_allowance' => 100,
                'plan_snapshot' => ['name' => 'Monthly', 'plan_id' => SubscriptionPlan::where('code', 'monthly')->value('id'), 'regeneration_allowance' => 2, 'duration' => 30, 'duration_unit' => 'day', 'ai_allowance' => 100, 'price_paid' => 14900],
            ]);
        }

        return compact('user', 'account', 'profile', 'campaign', 'subscription', 'item');
    }

    /** A paid WhatsApp package for this business, created through a real order. */
    protected function whatsappPackage(array $attrs = []): \App\Models\WhatsappPackage
    {
        return \App\Models\WhatsappPackage::create($attrs + ['name' => 'Starter Test', 'messages' => 1000, 'price' => 99900, 'validity_days' => 90]);
    }

    protected function giveWhatsappCredits(\App\Models\BusinessAccount $account, int $messages = 1000, ?Reseller $boughtBy = null, int $days = 90): \App\Models\WhatsappPackagePurchase
    {
        $order = app(\App\Services\Billing\CheckoutService::class)->build(
            [['type' => 'whatsapp_package', 'whatsapp_package_id' => $this->whatsappPackage(['messages' => $messages, 'validity_days' => $days])->id]],
            ['legal_name' => 'Test', 'state_code' => '24', 'gstin' => null], null,
            ['business_account_id' => $account->id, 'reseller' => $boughtBy, 'purchaser' => $boughtBy ? 'reseller' : 'customer', 'channel' => $boughtBy ? 'reseller_referral' : 'direct', 'payment_method' => 'gateway']);
        $order->update(['status' => 'paid', 'paid_at' => now()]);
        app(\App\Services\Billing\FulfilmentService::class)->fulfil($order);

        return \App\Models\WhatsappPackagePurchase::where('order_id', $order->id)->sole();
    }

    protected function admin(bool $super = true): Admin
    {
        $role = $super ? Role::where('is_super', true)->first() : Role::where('name', 'content')->first();

        return Admin::create(['name' => 'Admin', 'email' => uniqid().'@admin.test', 'password' => 'Secret-Pass-123!', 'role_id' => $role->id])
            ->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ']);
    }

    protected function actingAsAdmin(?Admin $admin = null): static
    {
        $admin ??= $this->admin();
        $admin->save();

        return $this->actingAs($admin, 'admin')->withSession(['admin_2fa_passed' => true]);
    }

    protected function reseller(array $attrs = []): array
    {
        $r = new Reseller(['contact_name' => 'Ravi', 'company_name' => 'Ravi Digital', 'email' => uniqid().'@partner.test', 'mobile' => '9876500000', 'state_code' => '24'] + $attrs);
        $r->forceFill(['status' => 'active', 'code' => 'RAVI'.random_int(1000, 9999)] + array_intersect_key($attrs, array_flip(['wallet_enabled', 'commission_enabled'])))->save();
        $u = new ResellerUser(['name' => 'Ravi', 'email' => uniqid().'@ru.test', 'password' => 'Password1234']);
        $u->reseller_id = $r->id;
        $u->terms_accepted_at = now(); // EnsureTermsAccepted:reseller
        $u->save();
        app(\App\Services\PolicyService::class)->recordRequired('reseller', $u->id, 'reseller_signup', '127.0.0.1');

        return [$r, $u];
    }
}
