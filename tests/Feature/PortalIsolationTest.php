<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Tests\TestCase;

class PortalIsolationTest extends TestCase
{
    public function test_portal_login_pages_render(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/reseller/login')->assertOk();
        $this->get('/admin/login')->assertOk();
        $this->get('/')->assertOk();
        $this->get('/pricing')->assertOk()->assertSee('incl. GST');
    }

    public function test_customer_credentials_do_not_work_on_admin_or_reseller_portals(): void
    {
        $c = $this->customer();
        $this->post('/admin/login', ['email' => $c['user']->email, 'password' => 'Password1234'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->post('/reseller/login', ['email' => $c['user']->email, 'password' => 'Password1234'])->assertSessionHasErrors('email');
        $this->assertGuest('reseller');
        $this->post('/login', ['email' => $c['user']->email, 'password' => 'Password1234'])->assertRedirect();
        $this->assertAuthenticated('web');
    }

    public function test_customer_cannot_reach_admin_or_reseller_routes(): void
    {
        $c = $this->customer();
        $this->actingAs($c['user'], 'web')->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->actingAs($c['user'], 'web')->get('/reseller/dashboard')->assertRedirect('/reseller/login');
    }

    public function test_reseller_cannot_reach_admin(): void
    {
        [, $ru] = $this->reseller();
        $this->actingAs($ru, 'reseller')->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_admin_requires_two_factor(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['two_factor_confirmed_at' => null])->save();
        $this->actingAs($admin, 'admin')->get('/admin/dashboard')->assertRedirect(route('admin.2fa.setup'));
    }

    public function test_customer_cannot_access_another_customers_campaign_or_invoice(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $this->actingAs($a['user'], 'web')->get(route('campaigns.show', $b['campaign']))->assertNotFound();
        $this->actingAs($a['user'], 'web')->get(route('campaigns.qr', [$b['campaign'], 'png']))->assertNotFound();
        $this->assertSame(0, Invoice::count());
    }

    public function test_reseller_cannot_see_unassigned_customer(): void
    {
        [, $ru] = $this->reseller();
        $c = $this->customer();
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.show', $c['account']->id))->assertNotFound();
    }

    public function test_limited_admin_cannot_use_finance(): void
    {
        $this->actingAsAdmin($this->admin(false))->get('/admin/finance')->assertForbidden();
    }
}
