<?php

namespace Tests\Feature;

use App\Models\ResellerCustomerAssignment;
use App\Models\User;
use App\Services\Reseller\ResellerService;
use Tests\TestCase;

class ResellerAttributionTest extends TestCase
{
    public function test_signup_with_referral_code_attributes_customer(): void
    {
        [$r] = $this->reseller();
        $this->post('/signup', [
            'name' => 'Asha', 'business_name' => 'Asha Salon', 'email' => 'asha@gmail.com', 'mobile' => '9898989898',
            'password' => 'Password1234', 'password_confirmation' => 'Password1234', 'accept_terms' => 1, 'accept_privacy' => 1, 'referral_code' => $r->code,
        ])->assertRedirect();
        $u = User::where('email', 'asha@gmail.com')->first();
        $this->assertSame($r->id, $u->businessAccount->currentReseller()->id);
    }

    public function test_existing_customer_is_not_silently_reassigned(): void
    {
        [$r1] = $this->reseller();
        [$r2] = $this->reseller();
        $c = $this->customer();
        $svc = app(ResellerService::class);
        $svc->attribute($c['account'], $r1->code, 'referral_link', '1.1.1.1');
        $this->assertNull($svc->attribute($c['account']->fresh(), $r2->code, 'referral_link', '1.1.1.1'));
        $this->assertSame($r1->id, $c['account']->fresh()->currentReseller()->id);
    }

    public function test_self_referral_is_blocked(): void
    {
        [$r] = $this->reseller();
        $c = $this->customer();
        $c['user']->forceFill(['email' => $r->email])->save();
        $this->assertNull(app(ResellerService::class)->attribute($c['account']->fresh(), $r->code, 'referral_code', '1.1.1.1'));
    }

    public function test_admin_transfer_requires_reason_and_is_logged(): void
    {
        [$r1] = $this->reseller();
        [$r2] = $this->reseller();
        $c = $this->customer();
        app(ResellerService::class)->attribute($c['account'], $r1->code, 'referral_link', '1.1.1.1');
        $this->actingAsAdmin()->post(route('admin.customers.transfer', $c['account']), ['reseller_id' => $r2->id])->assertSessionHasErrors('reason');
        $this->actingAsAdmin()->post(route('admin.customers.transfer', $c['account']), ['reseller_id' => $r2->id, 'reason' => 'Agency change'])->assertRedirect();
        $this->assertSame($r2->id, $c['account']->fresh()->currentReseller()->id);
        $this->assertSame(1, ResellerCustomerAssignment::where('is_current', false)->count());
    }

    public function test_reseller_invites_customer_without_ever_setting_password(): void
    {
        [$r, $ru] = $this->reseller();
        $this->actingAs($ru, 'reseller')->post(route('reseller.customers.store'), ['business_name' => 'Cafe X', 'owner_name' => 'Om', 'email' => 'om@gmail.com', 'mobile' => '9123456780'])->assertRedirect();
        $u = User::where('email', 'om@gmail.com')->first();
        $this->assertNull($u->password);
        $this->assertNotNull($u->activation_token);
        $this->assertTrue($r->ownsCustomer($u->business_account_id));
    }

    public function test_unapproved_reseller_cannot_onboard_customers(): void
    {
        [$r, $ru] = $this->reseller();
        $r->forceFill(['status' => 'pending_approval'])->save();
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.create'))->assertRedirect(route('reseller.pending'));
    }
}
