<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PolicyAcceptance;
use App\Models\PolicyPage;
use App\Models\Refund;
use App\Models\ResellerCustomerAssignment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\FulfilmentService;
use App\Services\Billing\RefundService;
use App\Services\Notifier;
use App\Services\PolicyService;
use App\Services\Subscription\EntitlementService;
use App\Services\Subscription\SubscriptionService;
use Tests\TestCase;

class PurchaseVisibilityAndResellerTermsTest extends TestCase
{
    private array $sent = [];

    /** Records who would be notified. */
    private function spyNotifier(): void
    {
        $this->app->instance(Notifier::class, new class($this->sent) extends Notifier
        {
            public function __construct(private array &$sent) {}

            public function send(string $templateKey, $notifiable, array $vars = [], ?string $dedupeKey = null): bool
            {
                $this->sent[] = [$templateKey, $notifiable ? class_basename($notifiable) : null];

                return true;
            }
        });
    }

    private function buyPlan(array $c, string $code, $reseller = null): Order
    {
        $order = app(CheckoutService::class)->build([['type' => 'plan', 'plan_id' => SubscriptionPlan::where('code', $code)->value('id'), 'campaign_id' => $c['campaign']->id]],
            ['legal_name' => 'T', 'state_code' => '24', 'gstin' => null], null,
            ['business_account_id' => $c['account']->id, 'reseller' => $reseller, 'purchaser' => $reseller ? 'reseller' : 'customer', 'channel' => $reseller ? 'reseller_referral' : 'direct', 'payment_method' => 'gateway', 'reseller_pays' => (bool) $reseller]);
        $order->update(['status' => 'paid', 'paid_at' => now()]);
        app(FulfilmentService::class)->fulfil($order);

        return $order->fresh('items');
    }

    private function setUpReseller(): array
    {
        [$r, $ru] = $this->reseller();
        $c = $this->customer();
        ResellerCustomerAssignment::create(['reseller_id' => $r->id, 'business_account_id' => $c['account']->id, 'source' => 'manual', 'is_current' => true, 'attributed_at' => now()]);

        return [$r, $ru, $c];
    }

    public function test_customer_never_sees_a_subscription_the_reseller_bought(): void
    {
        $this->spyNotifier();
        [$r, $ru, $c] = $this->setUpReseller();
        $order = $this->buyPlan($c, 'half_yearly', $r);
        $this->assertSame([], array_filter($this->sent, fn ($s) => $s[1] === 'User'));
        $sub = Subscription::where('review_campaign_id', $c['campaign']->id)->sole();
        $this->assertTrue($sub->isUsable());
        $expiry = $sub->expires_at->format('d M Y');

        $this->actingAs($c['user']);
        foreach ([route('subscriptions.index'), route('dashboard'), route('campaigns.index'), route('campaigns.show', $c['campaign']), route('profiles.index'), route('ai-usage'), route('orders.index'), route('billing.index'), route('billing.payments')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Half Yearly')->assertDontSee($expiry)->assertDontSee($order->number)->assertDontSee('has no active plan');
        }
        $this->get(route('subscriptions.index'))->assertSee('managed by your partner')->assertDontSee('Upgrade Now');
        $this->get(route('orders.show', $order))->assertNotFound();
        $this->get(route('orders.pay', $order))->assertNotFound();
        $this->post(route('subscriptions.autorenew', $sub))->assertNotFound();
        $this->assertNotNull(app(EntitlementService::class)->currentFor($c['campaign'])); // the QR still works

        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.show', $c['account']->id))->assertOk()->assertSee('Half Yearly')->assertSee($order->number);
        $this->get(route('reseller.subscriptions'))->assertOk()->assertSee('Half Yearly')->assertSee('You');
        $this->actingAsAdmin()->get(route('admin.subscriptions.show', $sub))->assertOk()->assertSee('Reseller: '.$r->company_name);
        $this->get(route('admin.subscriptions.index'))->assertOk()->assertSee('Reseller: '.$r->company_name);
        $this->get(route('admin.customers.show', $c['account']))->assertOk()->assertSee('Reseller: '.$r->company_name);

        // Reminders go to the reseller only. After the term the customer hears that the QR has stopped, nothing more.
        $this->sent = [];
        $this->travelTo($sub->expires_at->copy()->subDays(3)->setTime(10, 0));
        app(SubscriptionService::class)->sendRenewalReminders();
        $this->travelTo($sub->expires_at->copy()->addDay());
        app(SubscriptionService::class)->sweepExpiries();
        $this->assertContains(['reseller_customer_renewal_upcoming', 'ResellerUser'], $this->sent);
        $this->assertSame([], array_filter($this->sent, fn ($s) => $s[1] === 'User'));
        $this->actingAs($c['user'], 'web')->get(route('dashboard'))->assertSee('has no active plan')->assertDontSee('Half Yearly')->assertDontSee($expiry);
    }

    public function test_customer_sees_only_its_own_term_of_a_shared_subscription(): void
    {
        [$r, , $c] = $this->setUpReseller();
        $a = $this->buyPlan($c, 'monthly', $r);
        $b = $this->buyPlan($c, 'half_yearly');
        $sub = Subscription::where('review_campaign_id', $c['campaign']->id)->sole();
        $this->assertSame(210, (int) round(now()->diffInDays($sub->expires_at))); // entitlement unchanged: 30 + 180 days
        $first = $a->items->first();
        $own = $b->items->first();
        $this->assertTrue($first->term_ends_at->eq($own->term_starts_at));
        $this->assertTrue($own->term_ends_at->eq($sub->expires_at));
        $this->assertSame([$r->id, $c['account']->id], [$a->purchaser_id, $b->purchaser_id]);

        $page = $this->actingAs($c['user'])->get(route('subscriptions.index'))->assertOk()->assertSee('Half Yearly')->assertDontSee('>Monthly<', false);
        $history = $page->viewData('history');
        $this->assertCount(1, $history);
        $this->assertSame(['Half Yearly', 'scheduled'], [$history[0]['plan'], $history[0]['status']]);
        $this->assertTrue($history[0]['start']->eq($own->term_starts_at));
        $this->get(route('orders.index'))->assertSee($b->number)->assertDontSee($a->number);

        // In its own term.
        $this->travel(31)->days();
        $page = $this->get(route('subscriptions.index'))->assertSee('Half Yearly')->assertDontSee('managed by your partner');
        $this->assertSame('active', $page->viewData('history')[0]['status']);

        // The reseller renews: after the customer's own term is over, only the history shows it.
        $this->buyPlan($c, 'annual', $r);
        $this->travel(181)->days();
        $page = $this->get(route('subscriptions.index'))->assertOk()->assertSee('managed by your partner')->assertDontSee('Annual');
        $this->assertSame([['Half Yearly', 'expired']], $page->viewData('history')->map(fn ($h) => [$h['plan'], $h['status']])->all());
    }

    public function test_purchases_from_before_the_upgrade_have_sensible_dates(): void
    {
        [$r, , $c] = $this->setUpReseller();
        $this->buyPlan($c, 'half_yearly');
        $this->buyPlan($c, 'monthly', $r);
        \App\Models\OrderItem::query()->update(['term_starts_at' => null, 'term_ends_at' => null, 'meta' => null]);
        $h = $this->actingAs($c['user'])->get(route('subscriptions.index'))->assertOk()->viewData('history');
        $this->assertSame('Half Yearly', $h->sole()['plan']);
        $this->assertSame(180, (int) round(now()->diffInDays($h[0]['end'])));
    }

    public function test_direct_customers_see_what_they_saw_before(): void
    {
        $this->spyNotifier();
        $c = $this->customer();
        $this->buyPlan($c, 'monthly');
        $this->assertContains(['subscription_purchased', 'User'], $this->sent);
        $h = $this->actingAs($c['user'])->get(route('subscriptions.index'))->assertOk()->assertSee('Renew Now')->assertDontSee('managed by your partner')->viewData('history');
        $this->assertSame(['Monthly', 'Direct', 'active'], [$h->sole()['plan'], $h[0]['source'], $h[0]['status']]);
    }

    public function test_refund_of_a_reseller_order_is_reported_to_the_reseller(): void
    {
        $this->spyNotifier();
        [$r, , $c] = $this->setUpReseller();
        $o = $this->buyPlan($c, 'monthly', $r);
        $this->sent = [];
        $refund = Refund::create(['order_id' => $o->id, 'amount' => $o->total_amount, 'item_allocation' => [['order_item_id' => $o->items[0]->id, 'amount' => $o->total_amount]], 'status' => 'processing', 'reason' => 'x', 'revoke_entitlement' => true]);
        app(RefundService::class)->complete($refund, null);
        $this->assertContains(['refund_processed', 'ResellerUser'], $this->sent);
        $this->assertNotContains(['refund_processed', 'User'], $this->sent);
    }

    public function test_api_does_not_reveal_the_reseller_plan(): void
    {
        [$r, , $c] = $this->setUpReseller();
        $this->buyPlan($c, 'half_yearly', $r);
        [, $plain] = \App\Models\BusinessApiKey::issue($c['account'], 'CRM');
        $this->getJson('/api/v1/business/campaigns', ['X-Api-Key' => $plain])->assertOk()
            ->assertJsonPath('data.0.subscription.managed_by_partner', true)->assertJsonPath('data.0.subscription.usable', true)
            ->assertJsonPath('data.0.subscription.plan', null)->assertDontSee('Half Yearly');
    }

    public function test_reseller_accepts_terms_once_and_again_after_an_update(): void
    {
        [, $ru] = $this->reseller();
        PolicyAcceptance::where('user_type', 'reseller')->delete();
        $ru->forceFill(['terms_accepted_at' => null, 'must_change_password' => true])->save();
        $page = PolicyPage::where('slug', 'reseller-terms-and-conditions')->sole();
        app(PolicyService::class)->publishVersion($page, '<p>Full partner terms text.</p>', now()->toDateString(), false);

        $this->actingAs($ru, 'reseller')->get(route('reseller.dashboard'))->assertRedirect(route('reseller.first-login'));
        $this->get(route('reseller.terms.show'))->assertRedirect(route('reseller.first-login'));
        $this->put(route('reseller.first-login.update'), ['current_password' => 'Password1234', 'password' => 'Changed12345', 'password_confirmation' => 'Changed12345'])->assertSessionHasNoErrors();

        $this->get(route('reseller.customers.index'))->assertRedirect(route('reseller.terms.show'));
        $this->post(route('reseller.customers.store'), [])->assertRedirect(route('reseller.terms.show'));
        $this->get(route('reseller.terms.show'))->assertOk()->assertSee('Full partner terms text.')->assertSee('name="accept_terms"', false)->assertSee('Accept &amp; continue', false);
        $this->post(route('reseller.terms.accept'), [])->assertSessionHasErrors('accept_terms');
        $this->assertNull($ru->fresh()->terms_accepted_at);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_USER_AGENT' => 'TestBrowser/1.0'])->post(route('reseller.terms.accept'), ['accept_terms' => 1])->assertRedirect(route('reseller.customers.index'));
        $u = $ru->fresh();
        $this->assertNotNull($u->terms_accepted_at);
        $this->assertSame(['203.0.113.9', 'TestBrowser/1.0'], [$u->terms_accepted_ip, $u->terms_accepted_user_agent]);
        $row = PolicyAcceptance::where(['user_type' => 'reseller', 'user_id' => $u->id, 'policy_page_id' => $page->id])->sole();
        $this->assertSame([$page->fresh()->current_version_id, '203.0.113.9', 'TestBrowser/1.0'], [$row->policy_version_id, $row->ip, $row->user_agent]);

        $this->get(route('reseller.dashboard'))->assertOk();
        $this->get(route('reseller.terms.show'))->assertRedirect();

        // Small correction: not asked. Update marked "requires re-acceptance": asked, also when a correction follows it.
        app(PolicyService::class)->publishVersion($page->fresh(), '<p>Typo fixed.</p>', now()->toDateString(), false);
        $this->get(route('reseller.dashboard'))->assertOk();
        app(PolicyService::class)->publishVersion($page->fresh(), '<p>New commission terms.</p>', now()->toDateString(), true);
        app(PolicyService::class)->publishVersion($page->fresh(), '<p>New commission terms, corrected.</p>', now()->toDateString(), false);
        $this->get(route('reseller.dashboard'))->assertRedirect(route('reseller.terms.show'));
        $this->get(route('reseller.terms.show'))->assertOk()->assertSee('Our terms have changed')->assertSee('New commission terms, corrected.');
        $this->post(route('reseller.terms.accept'), ['accept_terms' => 1]);
        $this->get(route('reseller.dashboard'))->assertOk();
        $this->assertSame(2, PolicyAcceptance::where(['user_type' => 'reseller', 'user_id' => $u->id, 'policy_page_id' => $page->id])->count());
    }
}
