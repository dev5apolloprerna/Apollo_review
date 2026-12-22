<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappClient;
use App\Support\Mobile;
use App\View\Navigation;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 21 Dec 2026: Admin menu reorganised into hubs with tabs, AI Package menu removed, country code for mobile numbers. */
class Updates20261221Test extends TestCase
{
    private function labels(): array
    {
        return collect(Navigation::for('admin'))->flatten(1)->pluck(0)->all();
    }

    /* ------------------------------------------------------------------ menus */

    public function test_admin_sidebar_has_the_combined_menus_and_no_ai_package(): void
    {
        $this->actingAsAdmin();
        $labels = $this->labels();
        foreach (['Subscription Management', 'Customer Management', 'Billing & Invoices', 'Reseller Management', 'Feedback & Reviews', 'AI Management'] as $label) {
            $this->assertContains($label, $labels);
        }
        foreach (['AI Packages', 'Free Trial & Settings', 'Complimentary', 'WhatsApp Purchases', 'Customer Subscriptions', 'Tax Invoices', 'Payouts', 'Wallets', 'Commissions', 'Marketing Materials', 'QR Campaigns', 'Business Profiles', 'Subscription Extensions'] as $gone) {
            $this->assertNotContains($gone, $labels, $gone.' should now be a tab, not a menu item');
        }
        // Every sidebar link still resolves.
        foreach (Navigation::for('admin') as $items) {
            foreach ($items as $i) {
                $this->assertNotEmpty(route($i[1], $i[2] ?? []));
            }
        }
    }

    public function test_every_hub_tab_opens_with_its_tab_bar_and_highlights_the_hub(): void
    {
        $this->actingAsAdmin();
        foreach (Navigation::adminHubs() as $key => $hub) {
            foreach (Navigation::visibleHubTabs($key) as $tab) {
                $res = $this->get(route($tab[1], $tab[2]));
                $res->assertOk();
                $res->assertSee('mr-hub-tabs', false)->assertSee($hub['title']); if (empty($tab[6]['compact'])) { $res->assertSee($tab[4]); }
                // The hub's sidebar entry is the highlighted one.
                $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*(<span[^>]*>\s*[^<]*\s*<\/span>\s*)?<span>'.preg_quote(e($hub['title']), '/').'<\/span>/', $res->getContent(), $tab[0]);
            }
        }
    }

    public function test_detail_pages_belong_to_their_hub(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $this->actingAsAdmin();
        $this->get(route('admin.customers.show', $c['account']))->assertOk()->assertSee('Customer Management')->assertSee('mr-hub-tabs', false);
        $this->get(route('admin.subscriptions.show', $c['subscription']))->assertOk()->assertSee('Subscription Management')->assertSee('mr-hub-tabs', false);
        $this->get(route('admin.resources.create', 'plans'))->assertOk()->assertSee('Subscription Management');
        // Pages outside a hub have no tab bar.
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('mr-hub-tabs', false);
        $this->get(route('admin.settings.index'))->assertOk()->assertDontSee('mr-hub-tabs', false)->assertSee('name="trial__days"', false)->assertSee('name="tax', false);
    }

    public function test_tabs_follow_permissions(): void
    {
        // The "content" role has cms.manage only: no hub except Reseller Management → Marketing Materials.
        $admin = $this->admin(false);
        $this->actingAsAdmin($admin);
        $labels = $this->labels();
        $this->assertNotContains('Billing & Invoices', $labels);
        $this->assertNotContains('Subscription Management', $labels);
        $tabs = collect(Navigation::visibleHubTabs('resellers'))->pluck(0)->all();
        $this->assertNotContains('Payouts', $tabs);
        $this->get(route('admin.payouts.index'))->assertForbidden(); // backend checks are unchanged
    }

    public function test_settings_tab_saves_only_its_own_groups(): void
    {
        Setting::put('google.customer_access', true); // a checkbox that is NOT on the subscription settings tab
        $this->actingAsAdmin();
        $page = $this->get(route('admin.settings.index', ['group' => 'subscriptions']))->assertOk();
        $page->assertSee('name="trial__days"', false)->assertSee('name="whatsapp__trial_messages"', false)->assertDontSee('name="google__customer_access"', false);

        $this->from(route('admin.settings.index', ['group' => 'subscriptions']))->put(route('admin.settings.update'), [
            '_groups' => ['Free trial', 'Subscriptions', 'WhatsApp'], 'trial__days' => 9, 'trial__enabled' => 1,
        ])->assertRedirect(route('admin.settings.index', ['group' => 'subscriptions']));
        $this->assertSame(9, (int) Setting::get('trial.days'));
        $this->assertTrue(Setting::bool('google.customer_access')); // untouched
    }

    public function test_customer_lists_link_profiles(): void
    {
        $c = $this->customer();
        $other = $this->customer();
        $other['profile']->update(['name' => 'Other Clinic']);
        $this->actingAsAdmin();
        $this->get(route('admin.customers.index'))->assertOk()->assertSee(route('admin.profiles.index', ['account' => $c['account']->id]), false)->assertSee('Smile Dental');
        $this->get(route('admin.profiles.index', ['account' => $c['account']->id]))->assertOk()->assertSee('Showing only customer')
            ->assertSee('Smile Dental')->assertDontSee('Other Clinic');
        $this->get(route('admin.subscriptions.index', ['q' => 'no-such-customer-xyz']))->assertOk()->assertSee('Nothing here yet');
    }

    public function test_ai_packages_still_sold_to_customers(): void
    {
        // Only the Admin menu entry was removed; customers can still buy AI credits.
        $c = $this->customer(['ai_allowance' => 10]);
        $this->actingAs($c['user'])->get(route('buy.ai'))->assertOk();
    }

    /* ------------------------------------------------------------------ country code */

    private function signupForm(array $extra = []): array
    {
        return $extra + ['name' => 'Asha Patel', 'business_name' => 'Asha Salon', 'email' => uniqid().'@salon.test', 'mobile' => '9'.random_int(100000000, 999999999),
            'password' => 'Password1234', 'password_confirmation' => 'Password1234', 'accept_terms' => 1, 'accept_privacy' => 1];
    }

    public function test_signup_has_country_code_with_india_by_default(): void
    {
        Setting::put('google.customer_access', false);
        $html = $this->get(route('register'))->assertOk()->assertSee('name="country_code"', false)->getContent();
        $this->assertMatchesRegularExpression('/<option value="91"\s+selected/', $html);
        $this->assertStringContainsString('+971 United Arab Emirates', $html);

        // No code sent (old form / API) = India, exactly as before.
        $this->post(route('register'), $this->signupForm(['email' => 'in@salon.test', 'mobile' => '+91 98765 43210']))->assertSessionHasNoErrors();
        $this->assertSame(['91', '9876543210'], [User::where('email', 'in@salon.test')->value('country_code'), User::where('email', 'in@salon.test')->value('mobile')]);
        auth('web')->logout();

        // Other country: signup asks exactly 10 digits (21 Dec 2026 rule); stored without the code.
        $this->post(route('register'), $this->signupForm(['email' => 'ae@salon.test', 'country_code' => '971', 'mobile' => '50 123 4567 8']))->assertSessionHasNoErrors();
        $u = User::where('email', 'ae@salon.test')->sole();
        $this->assertSame(['971', '5012345678', '+971 5012345678', '+9715012345678'], [$u->country_code, $u->mobile, $u->displayMobile(), $u->internationalMobile()]);
        auth('web')->logout();

        $this->post(route('register'), $this->signupForm(['country_code' => '971', 'mobile' => '5012']))->assertSessionHasErrors('mobile');
        $this->post(route('register'), $this->signupForm(['country_code' => '91', 'mobile' => '5012345678']))->assertSessionHasErrors('mobile'); // India still 6–9
        $this->post(route('register'), $this->signupForm(['country_code' => '999']))->assertSessionHasErrors('country_code');
    }

    public function test_mobile_helper(): void
    {
        $this->assertSame('9876543210', Mobile::normalize('+91 98765-43210'));
        $this->assertSame('9876543210', Mobile::normalize('09876543210'));
        $this->assertSame('9123456789', Mobile::normalize('9123456789')); // starts with 91 but is the number itself
        $this->assertSame('7911123456', Mobile::normalize('+44 07911 123456', '44'));
        $this->assertSame('2025550123', Mobile::normalize('+1 (202) 555-0123', '1'));
        $this->assertTrue(Mobile::isValid('2025550123', '1'));
        $this->assertFalse(Mobile::isValid('12345', '1'));
        $this->assertSame(['971', '501234567'], Mobile::split('971501234567'));
        $this->assertSame(['91', '9876543210'], Mobile::split('919876543210'));
        $this->assertSame(['1', '2025550123'], Mobile::split('12025550123'));
        $this->assertSame('91', Mobile::code(null));
        $this->assertSame('91', Mobile::code('abc'));
    }

    public function test_settings_and_reseller_add_customer_save_the_country_code(): void
    {
        $c = $this->customer();
        $this->actingAs($c['user'])->put(route('settings.update'), ['name' => 'Owner', 'business_name' => 'Smile', 'country_code' => '44', 'mobile' => '07911 123456'])->assertSessionHasNoErrors();
        $this->assertSame(['44', '7911123456'], [$c['user']->fresh()->country_code, $c['user']->fresh()->mobile]);

        [, $ru] = $this->reseller();
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.create'))->assertOk()->assertSee('name="country_code"', false);
        $this->post(route('reseller.customers.store'), ['business_name' => 'Gulf Cafe', 'owner_name' => 'Omar', 'email' => 'omar@cafe.test', 'country_code' => '971', 'mobile' => '05012345678'])
            ->assertSessionHasNoErrors(); // 10 digits, like signup (21 Dec 2026)
        $this->assertSame(['971', '5012345678'], [User::where('email', 'omar@cafe.test')->value('country_code'), User::where('email', 'omar@cafe.test')->value('mobile')]);
    }

    public function test_whatsapp_is_sent_to_the_chosen_country_code_and_stop_matches_it(): void
    {
        config(['app.url' => 'http://localhost', 'whatsapp.meta' => ['access_token' => 'T', 'phone_number_id' => '555', 'app_secret' => 'S', 'verify_token' => 'V', 'api_version' => 'v23.0', 'timeout' => 20]]);
        $sentTo = [];
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/v23.0/1906124394035266*' => Http::response(['name' => 'alerts', 'language' => 'en_US', 'status' => 'APPROVED', 'components' => [
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hii {{1}}!'], ['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'text' => 'Review', 'url' => 'http://localhost/w/{{1}}']]]]]),
            'graph.facebook.com/v23.0/555/messages' => function ($request) use (&$sentTo) {
                $sentTo[] = $request['to'];

                return Http::response(['messages' => [['id' => 'wamid.'.count($sentTo)]]]);
            },
        ]);
        $c = $this->customer(['ai_allowance' => 10]);
        $this->giveWhatsappCredits($c['account'], 10);
        $send = fn (array $extra) => $this->actingAs($c['user'])->from(route('whatsapp.clients'))->post(route('whatsapp.send', $c['profile']),
            $extra + ['share_profile' => $c['profile']->id, 'client_name' => 'Kush', 'review_type' => 'ai', 'consent' => 1]);

        $this->actingAs($c['user'])->get(route('whatsapp.clients'))->assertOk()->assertSee('name="country_code"', false);
        $send(['mobile' => '9876543210'])->assertSessionHasNoErrors();                          // no code = India
        $send(['country_code' => '971', 'mobile' => '050 123 4567'])->assertSessionHasNoErrors();
        $send(['country_code' => '971', 'mobile' => '12'])->assertSessionHasErrorsIn('whatsapp', 'mobile');
        $this->assertSame(['+919876543210', '+971501234567'], $sentTo);
        $this->assertSame(2, WhatsappClient::count());
        $uae = WhatsappClient::where('country_code', '971')->sole();
        $this->assertSame('501234567', $uae->mobile);

        // Resend uses the client's own code.
        $uae->messages()->update(['created_at' => now()->subDays(2)]);
        $this->post(route('whatsapp.clients.resend', $uae))->assertSessionHasNoErrors();
        $this->assertSame('+971501234567', end($sentTo));

        // STOP from +971 50 123 4567 opts out only that client.
        $body = json_encode(['entry' => [['changes' => [['value' => ['messages' => [['from' => '971501234567', 'text' => ['body' => 'STOP']]]]]]]]]);
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'S')], $body)->assertOk();
        $this->assertNotNull($uae->fresh()->opted_out_at);
        $this->assertNull(WhatsappClient::where('country_code', '91')->sole()->opted_out_at);
    }
}
