<?php

namespace Tests\Feature;

use App\View\Navigation;
use Tests\TestCase;

/** 21 Dec 2026: simplified reseller portal menu and Admin → Reseller Management. */
class ResellerMenuTest extends TestCase
{
    private function sidebar(string $portal): array
    {
        return collect(Navigation::for($portal))->flatten(1)->pluck(0)->all();
    }

    public function test_reseller_portal_menu_is_short_and_every_page_still_opens(): void
    {
        [$r, $u] = $this->reseller(['commission_enabled' => true, 'wallet_enabled' => false]);
        $this->actingAs($u, 'reseller');
        $labels = $this->sidebar('reseller');
        $this->assertSame(['Dashboard', 'Referral Link & QR', 'My Customers', 'Subscriptions & Renewals', 'WhatsApp Packages', 'Buy Acrylic Stand', 'Orders & Sales', 'My Prices & Discounts',
            'Commissions', 'Payouts', 'Marketing Materials', 'Invoices & Statements', 'Support Tickets', 'Notifications', 'Profile'], $labels);

        // Every former menu page still opens; pages that became tabs show the tab bar.
        $tabbed = ['reseller.customers.index', 'reseller.customers.create', 'reseller.customers.invitations', 'reseller.subscriptions', 'reseller.expiring', 'reseller.renewals',
            'reseller.orders', 'reseller.payouts', 'reseller.payout-profile'];
        foreach ($tabbed as $route) {
            $this->get(route($route))->assertOk()->assertSee('mr-hub-tabs', false);
        }
        foreach (['additional_qr', 'ai_package', 'whatsapp_package', 'acrylic_stand'] as $type) {
            $this->get(route('reseller.sales', $type))->assertOk()->assertSee('mr-hub-tabs', false)->assertSee('Orders &amp; Sales', false);
        }
        foreach (['reseller.dashboard', 'reseller.referral', 'reseller.whatsapp.index', 'reseller.pricing', 'reseller.commissions', 'reseller.marketing', 'reseller.documents',
            'reseller.support.index', 'reseller.notifications', 'reseller.profile'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_reseller_menu_follows_commission_and_wallet_switches(): void
    {
        [, $u] = $this->reseller(['commission_enabled' => false, 'wallet_enabled' => true]);
        $this->actingAs($u, 'reseller');
        $labels = $this->sidebar('reseller');
        $this->assertNotContains('Commissions', $labels);
        $this->assertNotContains('Payouts', $labels);
        $this->assertContains('Wallet', $labels);
        $this->get(route('reseller.payouts'))->assertForbidden(); // backend check unchanged
        $this->get(route('reseller.wallet'))->assertOk();
    }

    public function test_admin_reseller_management_combines_tabs_and_shows_wallet_only_when_used(): void
    {
        [$r] = $this->reseller(['wallet_enabled' => false]);
        $this->actingAsAdmin();
        $tabs = collect(Navigation::visibleHubTabs('resellers'))->pluck(0)->all();
        $this->assertSame(['Overview', 'Reseller List', 'Commissions', 'Payouts', 'Marketing Materials'], $tabs);
        // Commission rules are part of the Commissions tab.
        $this->get(route('admin.resources.index', 'commission_rules'))->assertOk()->assertSee('mr-hub-tabs', false)->assertSee('Commission rules (how much is paid)');
        // Wallet pages still work by address.
        $this->get(route('admin.wallets.index'))->assertOk();

        $r->forceFill(['wallet_enabled' => true])->save();
        \Illuminate\Support\Once::flush();
        $this->assertContains('Wallet & Wholesale Prices', collect(Navigation::visibleHubTabs('resellers'))->pluck(0)->all());
        $page = $this->get(route('admin.resources.index', 'plan_prices'))->assertOk()->assertSee('Wallet &amp; Wholesale Prices', false);
        $page->assertSee(route('admin.resources.index', 'pricing_profiles'), false);
    }

    public function test_admin_sidebar_names(): void
    {
        $this->actingAsAdmin();
        $labels = $this->sidebar('admin');
        foreach (['Razorpay Settlements', 'Acrylic Stand Orders', 'Support Tickets', 'Reseller Management'] as $l) {
            $this->assertContains($l, $labels);
        }
        foreach (['Pricing Profiles', 'Wholesale Prices', 'Wallets', 'Payouts', 'Physical Orders', 'Settlements'] as $l) {
            $this->assertNotContains($l, $labels);
        }
    }

    public function test_reseller_forms_have_no_ai_package_discount(): void
    {
        $pkg = \App\Models\AiAllowancePackage::create(['name' => '100 AI generations', 'generations' => 100, 'price' => 9900, 'is_active' => true]);
        [$r] = $this->reseller();
        $this->actingAsAdmin();
        $this->get(route('admin.resellers.create'))->assertOk()->assertDontSee('AI generation packages')->assertDontSee('discounts[ai_package]', false)
            ->assertSee('Subscription plans (new, renewal &amp; additional QR)', false);
        $this->get(route('admin.resellers.show', $r))->assertOk()->assertDontSee('discounts[ai_package]', false);
        // A posted AI package discount is ignored.
        $this->put(route('admin.resellers.discounts', $r), ['discounts' => ['ai_package' => [$pkg->id => ['type' => 'percent', 'value' => 10]]]])->assertSessionHasNoErrors();
        $this->assertSame(0, $r->productDiscounts()->where('product_type', 'ai_package')->count());
    }
}
