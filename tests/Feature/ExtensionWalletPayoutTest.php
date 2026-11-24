<?php

namespace Tests\Feature;

use App\Models\ComplimentaryEntitlement;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerPayoutProfile;
use App\Models\SubscriptionExtension;
use App\Services\Reseller\InsufficientBalanceException;
use App\Services\Reseller\PayoutService;
use App\Services\Reseller\WalletService;
use App\Services\Subscription\ExtensionService;
use Tests\TestCase;

class ExtensionWalletPayoutTest extends TestCase
{
    public function test_active_extension_extends_from_expiry_with_audit_and_no_revenue(): void
    {
        $c = $this->customer(['expires_at' => now()->addDays(5)->startOfDay()]);
        $admin = $this->admin();
        $admin->save();
        $before = $c['subscription']->expires_at->copy();
        app(ExtensionService::class)->extend($c['subscription'], $admin, ['mode' => 'days', 'days' => 30, 'reason' => 'Goodwill']);
        $this->assertSame($before->addDays(30)->toDateString(), $c['subscription']->fresh()->expires_at->toDateString());
        $this->assertSame(1, SubscriptionExtension::count());
        $this->assertSame(1, ComplimentaryEntitlement::count());
        $this->assertSame(0, Order::count() + Invoice::count());
    }

    public function test_expired_extension_starts_from_today(): void
    {
        $c = $this->customer(['expires_at' => now()->subDays(20), 'status' => 'expired']);
        $admin = $this->admin();
        $admin->save();
        app(ExtensionService::class)->extend($c['subscription'], $admin, ['mode' => 'days', 'days' => 7, 'reason' => 'x']);
        $s = $c['subscription']->fresh();
        $this->assertSame(now()->addDays(7)->toDateString(), $s->expires_at->toDateString());
        $this->assertSame('active', $s->status);
    }

    public function test_time_only_trial_extension_does_not_restore_exhausted_ai(): void
    {
        $c = $this->customer(['is_trial' => true, 'status' => 'expired', 'source' => 'trial', 'ai_allowance' => 5, 'ai_used' => 5, 'expires_at' => now()->subDay()]);
        $admin = $this->admin();
        $admin->save();
        app(ExtensionService::class)->extend($c['subscription'], $admin, ['mode' => 'days', 'days' => 14, 'reason' => 'More time']);
        $this->assertSame(0, $c['subscription']->fresh()->aiRemaining());
    }

    public function test_extension_with_active_mandate_requires_resolution(): void
    {
        $c = $this->customer(['auto_renew' => true]);
        \App\Models\PaymentMandate::create(['subscription_id' => $c['subscription']->id, 'gateway_subscription_id' => 'sub_1', 'authorized_amount' => 14900, 'billing_interval' => '30 day', 'status' => 'active']);
        $admin = $this->admin();
        $admin->save();
        $this->expectException(\DomainException::class);
        app(ExtensionService::class)->extend($c['subscription']->fresh(), $admin, ['mode' => 'days', 'days' => 7, 'reason' => 'x']);
    }

    public function test_extension_requires_permission(): void
    {
        $c = $this->customer([]);
        $this->actingAsAdmin($this->admin(false))->post(route('admin.subscriptions.extend', $c['subscription']), ['mode' => 'days', 'days' => 7, 'reason' => 'x', 'confirm' => 1])->assertForbidden();
    }

    public function test_wallet_ledger_prevents_overspend_and_is_idempotent(): void
    {
        [$r] = $this->reseller(['wallet_enabled' => true]);
        $w = app(WalletService::class);
        $w->credit($r, 100000, 'topup', null, 'k1');
        $w->credit($r, 100000, 'topup', null, 'k1'); // duplicate webhook
        $this->assertSame(100000, $w->balance($r));
        $w->debit($r, 60000, 'purchase', null, 'p1');
        $this->assertSame(40000, $w->balance($r));
        $this->assertTrue($w->reconcile($r)['ok']);
        $this->expectException(InsufficientBalanceException::class);
        $w->debit($r, 50000, 'purchase', null, 'p2');
    }

    public function test_payout_reserves_commission_and_rejection_releases_it(): void
    {
        [$r] = $this->reseller();
        ResellerPayoutProfile::create(['reseller_id' => $r->id, 'account_holder' => 'Ravi', 'bank_name' => 'HDFC', 'account_number' => '123456789012', 'ifsc' => 'HDFC0001234', 'verified' => true]);
        ResellerCommissionTransaction::create(['reseller_id' => $r->id, 'entry_type' => 'earning', 'amount' => 60000, 'status' => 'available', 'dedupe_key' => 'x1']);
        $svc = app(PayoutService::class);
        $req = $svc->request($r);
        $this->assertSame(60000, $req->gross_amount);
        $this->assertSame('payout_requested', ResellerCommissionTransaction::first()->status);
        try {
            $svc->request($r);
            $this->fail('Concurrent payout request should be blocked');
        } catch (\Illuminate\Validation\ValidationException) {
        }
        $admin = $this->admin();
        $admin->save();
        $svc->transition($req, 'rejected', $admin, null, 'Bank mismatch');
        $this->assertSame('available', ResellerCommissionTransaction::first()->status);
        $this->assertNull(ResellerCommissionTransaction::first()->reseller_payout_request_id);
    }

    public function test_payout_below_minimum_is_refused(): void
    {
        [$r] = $this->reseller();
        ResellerPayoutProfile::create(['reseller_id' => $r->id, 'account_number' => '123456789012', 'ifsc' => 'HDFC0001234', 'verified' => true]);
        ResellerCommissionTransaction::create(['reseller_id' => $r->id, 'entry_type' => 'earning', 'amount' => 1000, 'status' => 'available', 'dedupe_key' => 'x2']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PayoutService::class)->request($r);
    }
}
