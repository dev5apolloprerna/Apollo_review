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

    /**
     * 21 Dec 2026: a plan the reseller bought is shown to the customer in full (plan, dates, status, history) and the
     * customer can renew it; only the reseller's order, invoice and payment stay hidden.
     */
    public function test_customer_sees_and_can_renew_the_plan_the_reseller_bought_but_not_its_invoice(): void
    {
        $this->spyNotifier();
        [$r, $ru, $c] = $this->setUpReseller();
        $order = $this->buyPlan($c, 'half_yearly', $r);
        $this->assertSame([], array_filter($this->sent, fn ($s) => $s[1] === 'User')); // no purchase email with the reseller's amount
        $sub = Subscription::where('review_campaign_id', $c['campaign']->id)->sole();
        $expiry = $sub->expires_at->format('d M Y');

        $this->actingAs($c['user']);
        $this->get(route('subscriptions.index'))->assertOk()->assertSee('Half Yearly')->assertSee($expiry)->assertSee('bought for you by your partner')
            ->assertSee('Renew Now')->assertSee('Enable auto-renew')->assertDontSee($order->number);
        foreach ([route('dashboard'), route('campaigns.show', $c['campaign']), route('profiles.index')] as $url) {
            $this->get($url)->assertOk()->assertSee('Half Yearly')->assertDontSee($order->number);
        }
        // No invoice, order or payment of the reseller anywhere for the customer.
        foreach ([route('orders.index'), route('billing.index'), route('billing.payments')] as $url) {
            $this->get($url)->assertOk()->assertDontSee($order->number);
        }
        $this->get(route('orders.show', $order))->assertNotFound();
        $this->get(route('orders.pay', $order))->assertNotFound();
        if ($invoice = $order->invoice) {
            $this->get(route('billing.invoice', $invoice))->assertNotFound();
        }
        $h = $this->get(route('subscriptions.index'))->viewData('history');
        $this->assertSame(['Half Yearly', 'Through your partner', 'active'], [$h->sole()['plan'], $h[0]['source'], $h[0]['status']]);
        // Renew: the customer can open the checkout for this QR.
        $this->get(route('checkout', ['plan' => 'pick', 'campaign' => $c['campaign']->id]))->assertOk();
        $this->assertTrue(app(\App\Services\Subscription\CustomerPlanVisibility::class)->mayManage($sub));

        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.show', $c['account']->id))->assertOk()->assertSee('Half Yearly')->assertSee($order->number);
        $this->actingAsAdmin()->get(route('admin.subscriptions.show', $sub))->assertOk()->assertSee('Reseller: '.$r->company_name);

        // Both the customer and the reseller are reminded, and the customer hears when it ends.
        $this->sent = [];
        $this->travelTo($sub->expires_at->copy()->subDays(3)->setTime(10, 0));
        app(SubscriptionService::class)->sendRenewalReminders();
        $this->assertContains(['reseller_customer_renewal_upcoming', 'ResellerUser'], $this->sent);
        $this->assertContains(['subscription_renewal_reminder', 'User'], $this->sent);
        $this->travelTo($sub->expires_at->copy()->addDay());
        app(SubscriptionService::class)->sweepExpiries();
        $this->assertContains(['subscription_expired', 'User'], $this->sent);
        $this->actingAs($c['user'], 'web')->get(route('subscriptions.index'))->assertSee('Half Yearly')->assertSee('has ended')->assertSee('Renew Now');
    }

    public function test_customer_sees_a_shared_subscription_but_only_its_own_orders(): void
    {
        [$r, , $c] = $this->setUpReseller();
        $a = $this->buyPlan($c, 'monthly', $r);
        $b = $this->buyPlan($c, 'half_yearly');
        $sub = Subscription::where('review_campaign_id', $c['campaign']->id)->sole();
        $this->assertSame(210, (int) round(now()->diffInDays($sub->expires_at))); // entitlement unchanged: 30 + 180 days
        $this->assertSame([$r->id, $c['account']->id], [$a->purchaser_id, $b->purchaser_id]);

        $page = $this->actingAs($c['user'])->get(route('subscriptions.index'))->assertOk()->assertSee($sub->expires_at->format('d M Y'));
        $history = $page->viewData('history');
        $this->assertCount(1, $history);
        $this->assertSame('Through your partner', $history[0]['source']);
        $this->assertTrue($history[0]['end']->eq($sub->expires_at));
        $this->get(route('orders.index'))->assertSee($b->number)->assertDontSee($a->number);
    }

    public function test_history_works_for_purchases_from_before_the_upgrade(): void
    {
        [$r, , $c] = $this->setUpReseller();
        $this->buyPlan($c, 'half_yearly');
        $this->buyPlan($c, 'monthly', $r);
        \App\Models\OrderItem::query()->update(['term_starts_at' => null, 'term_ends_at' => null, 'meta' => null]);
        $h = $this->actingAs($c['user'])->get(route('subscriptions.index'))->assertOk()->viewData('history');
        $sub = Subscription::where('review_campaign_id', $c['campaign']->id)->sole();
        $this->assertTrue($h->sole()['end']->eq($sub->expires_at));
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

    public function test_api_shows_the_reseller_plan_without_price(): void
    {
        [$r, , $c] = $this->setUpReseller();
        $order = $this->buyPlan($c, 'half_yearly', $r);
        [, $plain] = \App\Models\BusinessApiKey::issue($c['account'], 'CRM');
        $this->getJson('/api/v1/business/campaigns', ['X-Api-Key' => $plain])->assertOk()
            ->assertJsonPath('data.0.subscription.plan', 'Half Yearly')->assertJsonPath('data.0.subscription.usable', true)
            ->assertDontSee($order->number)->assertDontSee('price');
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
        $this->get(route('reseller.terms.show'))->assertOk()->assertSee(route('policy', $page->slug), false)->assertDontSee('Full partner terms text.')->assertSee('name="accept_terms"', false)->assertSee('Accept &amp; continue', false);
        $this->post(route('reseller.terms.accept'), [])->assertSessionHasErrors('accept_terms');
        $this->post(route('reseller.terms.accept'), ['accept_terms' => 1])->assertSessionHasErrors('accept_privacy');
        $this->assertNull($ru->fresh()->terms_accepted_at);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_USER_AGENT' => 'TestBrowser/1.0'])->post(route('reseller.terms.accept'), ['accept_terms' => 1, 'accept_privacy' => 1])->assertRedirect(route('reseller.customers.index'));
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
        $this->get(route('reseller.terms.show'))->assertOk()->assertSee('Our terms have changed')->assertSee(route('policy', $page->slug), false)->assertSee('(updated)');
        $this->post(route('reseller.terms.accept'), ['accept_terms' => 1, 'accept_privacy' => 1]);
        $this->get(route('reseller.dashboard'))->assertOk();
        $this->assertSame(2, PolicyAcceptance::where(['user_type' => 'reseller', 'user_id' => $u->id, 'policy_page_id' => $page->id])->count());
    }

    public function test_reseller_adds_services_as_rows_and_a_comma_starts_a_new_one(): void
    {
        [, $ru, $c] = $this->setUpReseller();
        $p = $c['profile'];
        $p->productsServices()->delete();
        $cut = $p->productsServices()->create(['name' => 'Haircut', 'type' => 'service', 'sort_order' => 0]);
        $combo = $p->productsServices()->create(['name' => 'Wash, cut and dry', 'type' => 'service', 'sort_order' => 1]);
        $gone = $p->productsServices()->create(['name' => 'Old', 'type' => 'service', 'sort_order' => 2]);
        $url = route('reseller.customers.setup.services', [$c['account']->id, $p->id]);
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.setup', $c['account']->id))->assertOk()->assertSee('+ Add product or service');

        $this->post($url, ['items' => [
            ['id' => $cut->id, 'name' => 'Hair cut', 'type' => 'service'],
            ['id' => $combo->id, 'name' => 'Wash, cut and dry', 'type' => 'service'],
            ['id' => null, 'name' => 'Facial, Hair colour , facial', 'type' => 'service'],
            ['id' => null, 'name' => 'Shampoo', 'type' => 'product'],
            ['id' => null, 'name' => '', 'type' => 'service'],
        ]])->assertSessionHasNoErrors();
        $saved = $p->productsServices()->where('is_active', true)->orderBy('sort_order')->get();
        $this->assertSame(['Hair cut', 'Wash, cut and dry', 'Facial', 'Hair colour', 'Shampoo'], $saved->pluck('name')->all());
        $this->assertSame([$cut->id, $combo->id], $saved->take(2)->pluck('id')->all());
        $this->assertSame('product', $saved->last()->type);
        $this->assertNull($gone->fresh());

        $this->post($url, ['items' => [['id' => null, 'name' => ' , ', 'type' => 'service']]])->assertSessionHasErrors('items');
    }

    public function test_reseller_generates_questions_with_ai_within_the_business_limit(): void
    {
        [, $ru, $c] = $this->setUpReseller();
        $setup = route('reseller.customers.setup', $c['account']->id);
        $url = route('reseller.customers.setup.questions.action', [$c['account']->id, $c['profile']->id, 'ai']);
        config(['services.openai.key' => null]);
        $this->actingAs($ru, 'reseller')->get($setup)->assertOk()->assertSee('Generate questions with AI')->assertSee('AI has not been switched on yet');

        config(['services.openai.key' => 'test-key']);
        // 3 questions per rating group (the AI must return 3–5 for each).
        $q = fn ($group, $n = '') => ['rating_group' => $group, 'question' => "Question {$group}{$n}?", 'type' => 'multi_select', 'options' => ['Painless', 'Quick'], 'required' => false, 'allow_other' => true];
        $all = collect(['good', 'average', 'poor'])->flatMap(fn ($g) => [$q($g), $q($g, ' 2'), $q($g, ' 3')])->all();
        \Illuminate\Support\Facades\Http::fake(['api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['industry' => 'Dental', 'questions' => $all])]]]],
            'usage' => ['input_tokens' => 300, 'output_tokens' => 900],
        ])]);
        $this->get($setup)->assertOk()->assertDontSee('AI has not been switched on yet')->assertSee('Used 0 / 10');
        $this->post($url, ['count' => 3, 'language' => 'gu'])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r['max_output_tokens'] >= 4000 && str_contains($r['input'][1]['content'], 'ગુજરાતી'));
        $this->assertSame(10, $c['campaign']->fresh()->draftVersion()->questions()->count());
        $this->get($setup)->assertSee('Used 1 / 10')->assertSee('Question poor?');

        \App\Models\Setting::put('ai.question_generations_per_month', 1);
        $this->post($url)->assertSessionHasErrors('questions');
    }

    public function test_review_page_has_its_own_url_as_a_hidden_link_on_the_first_and_thank_you_pages(): void
    {
        $c = $this->customer([]);
        $url = $c['campaign']->publicUrl();
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, '<a href="'.$url.'" class="rv-review-url" data-review-url hidden'));
    }
}
