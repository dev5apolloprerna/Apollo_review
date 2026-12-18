<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ResellerPlanPrice;
use App\Models\ResellerPricingProfile;
use App\Models\ResellerProductDiscount;
use App\Models\ResellerCustomerAssignment;
use App\Models\WhatsappCreditTransaction;
use App\Models\WhatsappMessage;
use App\Models\WhatsappPackage;
use App\Models\WhatsappPackagePurchase;
use App\Services\Billing\RefundService;
use App\Services\Payments\PaymentService;
use App\Services\Whatsapp\WhatsappCredits;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappPackagesTest extends TestCase
{
    private const TEMPLATE = ['name' => 'alerts', 'language' => 'en_US', 'status' => 'APPROVED', 'components' => [
        ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hii {{1}}!'],
        ['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'text' => 'Share Your Review', 'url' => 'http://localhost/w/{{1}}']]],
    ]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'whatsapp.meta' => ['access_token' => 'T', 'phone_number_id' => '555', 'app_secret' => 'S', 'verify_token' => 'V', 'api_version' => 'v23.0', 'timeout' => 20]]);
    }

    private function fakeMeta($answer = null): void
    {
        $n = 0;
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/v23.0/1906124394035266*' => Http::response(self::TEMPLATE),
            'graph.facebook.com/v23.0/555/messages' => $answer ?? function () use (&$n) {
                return Http::response(['messages' => [['id' => 'wamid.'.(++$n)]]]);
            },
            'api.razorpay.com/v1/orders' => fn () => Http::response(['id' => 'order_'.uniqid()]),
        ]);
    }

    private function share(array $c, string $mobile = '9876543210')
    {
        return $this->actingAs($c['user'])->from(route('profiles.index'))->post(route('whatsapp.send', $c['profile']),
            ['share_profile' => $c['profile']->id, 'client_name' => 'Kush', 'mobile' => $mobile, 'review_type' => 'ai', 'consent' => 1]);
    }

    private function hook(array $status)
    {
        $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [$status]]]]]]]);

        return $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'S')], $body)->assertOk();
    }

    /** Pay an order the way Razorpay reports it. */
    private function pay(Order $order, string $id): void
    {
        $order->refresh();
        $this->assertNotNull($order->gateway_order_id);
        $this->assertTrue(app(PaymentService::class)->confirmCaptured(['id' => $id, 'order_id' => $order->gateway_order_id, 'amount' => $order->total_amount, 'currency' => 'INR', 'status' => 'captured', 'method' => 'upi', 'created_at' => now()->timestamp]));
    }

    private function billing($owner): void
    {
        $owner->billingProfiles()->create(['legal_name' => 'Smile LLP', 'address' => '1 Road', 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'state_code' => '24', 'pin_code' => '380001', 'email' => 'b@x.test', 'is_default' => true]);
    }

    private function assertBalance(int $total, int $used, int $reserved, WhatsappPackagePurchase $p): void
    {
        $p->refresh();
        $this->assertSame([$total, $used, $reserved], [$p->messages_total, $p->messages_used, $p->messages_reserved]);
        // The ledger always adds up to the balance.
        $this->assertSame($p->messages_total - $p->messages_used, (int) WhatsappCreditTransaction::where('whatsapp_package_purchase_id', $p->id)->sum('credits'));
    }

    public function test_admin_manages_packages(): void
    {
        $this->assertSame(4, WhatsappPackage::where('is_active', false)->count()); // samples need a price first
        $this->actingAsAdmin();
        $url = route('admin.resources.store', 'whatsapp_packages');
        $data = ['name' => 'Festival', 'messages' => 3000, 'price' => '2499.50', 'validity_days' => 180, 'description' => 'For Diwali', 'is_active' => 1, 'reseller_eligible' => 1, 'sort_order' => 1];
        $this->post($url, ['price' => '0'] + $data)->assertSessionHasErrors('price');
        $this->post($url, ['messages' => 0] + $data)->assertSessionHasErrors('messages');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $p = WhatsappPackage::where('name', 'Festival')->sole();
        $this->assertSame([3000, 249950, 180, true], [$p->messages, $p->price, $p->validity_days, $p->is_active]);
        $this->get(route('admin.resources.index', 'whatsapp_packages'))->assertOk()->assertSee('Festival');
        $this->get(route('admin.resources.edit', ['whatsapp_packages', $p->id]))->assertOk();
        $this->get(route('admin.resources.create', 'whatsapp_packages'))->assertOk();

        $this->put(route('admin.resources.update', ['whatsapp_packages', $p->id]), ['is_active' => 0] + $data)->assertSessionHasNoErrors();
        $this->assertFalse($p->fresh()->is_active);
        $this->delete(route('admin.resources.destroy', ['whatsapp_packages', $p->id]))->assertSessionHasNoErrors();
        $this->assertNull($p->fresh());

        $sold = $this->giveWhatsappCredits($this->customer()['account']);
        $this->delete(route('admin.resources.destroy', ['whatsapp_packages', $sold->whatsapp_package_id]))->assertSessionHasErrors('delete');
        $this->assertNotNull(WhatsappPackage::find($sold->whatsapp_package_id));
        $this->get(route('admin.whatsapp.purchases'))->assertOk()->assertSee($sold->package_name);
    }

    public function test_business_buys_a_package_through_the_payment_gateway_exactly_once(): void
    {
        $this->fakeMeta();
        $c = $this->customer(['ai_allowance' => 5]);
        $pkg = $this->whatsappPackage();
        $hidden = $this->whatsappPackage(['name' => 'Hidden', 'is_active' => false]);
        $this->actingAs($c['user'])->get(route('whatsapp.plans'))->assertOk()->assertSee('Starter Test')->assertSee('1,000')->assertSee('90 days')->assertDontSee('Hidden')->assertSee(WhatsappCredits::EMPTY_MESSAGE);
        $this->billing($c['account']);
        $this->get(route('checkout', ['whatsapp_package' => $pkg->id]))->assertOk()->assertSee('1,000 WhatsApp messages');

        $cart = fn ($id) => base64_encode(json_encode([['type' => 'whatsapp_package', 'whatsapp_package_id' => $id, 'price' => 1]]));
        $form = ['billing_profile_id' => $c['account']->billingProfiles()->value('id'), 'accept_terms' => 1];
        $this->post(route('checkout.store'), $form + ['cart' => $cart($hidden->id)])->assertSessionHasErrors('cart');
        $this->post(route('checkout.store'), $form + ['cart' => $cart($pkg->id)])->assertSessionHasNoErrors();
        $order = Order::where('business_account_id', $c['account']->id)->sole();
        $this->assertSame([99900, 'customer', $c['account']->id], [$order->total_amount, $order->purchaser_type, $order->purchaser_id]); // the browser's price is ignored
        $this->get(route('orders.pay', $order))->assertOk();
        $this->assertSame(0, WhatsappPackagePurchase::count()); // nothing before the payment is verified
        $this->post(route('orders.callback', $order), ['razorpay_payment_id' => 'pay_x', 'razorpay_order_id' => $order->fresh()->gateway_order_id, 'razorpay_signature' => 'forged']);
        $this->assertSame(0, WhatsappPackagePurchase::count());

        $pkg->update(['messages' => 5, 'price' => 100]); // editing the package does not change what was sold
        $this->pay($order, 'pay_1');
        $this->pay($order, 'pay_1');
        $p = WhatsappPackagePurchase::sole();
        $this->assertSame(['customer', $c['account']->id, null, $c['account']->id, 99900, 'pay_1'], [$p->purchaser_type, $p->purchaser_id, $p->reseller_id, $p->business_account_id, $p->amount_paid, $p->payment->gateway_payment_id]);
        $this->assertBalance(1000, 0, 0, $p);
        $this->assertSame(90, (int) round(now()->diffInDays($p->expires_at)));
        $this->assertNotNull($order->fresh()->invoice);
        foreach (['whatsapp.plans', 'whatsapp.usage'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('Starter Test')->assertSee('pay_1')->assertSee('Renew')->assertDontSee(WhatsappCredits::EMPTY_MESSAGE);
        }
        $this->get(route('dashboard'))->assertOk()->assertSee('WhatsApp messages');
    }

    public function test_one_credit_per_accepted_message_and_stop_at_zero(): void
    {
        $this->fakeMeta();
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 2);
        $this->get(route('whatsapp.usage')); // guest
        $this->share($c, '9876500001')->assertSessionHasNoErrors();
        $this->assertBalance(2, 1, 0, $p);
        $this->get(route('profiles.index'))->assertSee('You have 1 left');
        $this->share($c, '9876500002')->assertSessionHasNoErrors();
        $this->assertBalance(2, 2, 0, $p);

        $this->share($c, '9876500003')->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        Http::assertSentCount(3); // template once + two messages
        $this->assertSame(2, WhatsappMessage::count());
        $html = $this->get(route('profiles.index'))->assertOk()->assertSee(WhatsappCredits::EMPTY_MESSAGE)->assertSee('Purchase / Renew Plan')->getContent();
        $this->assertStringNotContainsString(route('whatsapp.send', $c['profile']), $html);
        foreach (['whatsapp.usage', 'whatsapp.clients', 'whatsapp.plans', 'dashboard'] as $page) {
            $this->get(route($page))->assertOk()->assertSee(WhatsappCredits::EMPTY_MESSAGE);
        }

        $this->giveWhatsappCredits($c['account'], 5); // renewal
        $this->share($c, '9876500003')->assertSessionHasNoErrors();
        $this->assertSame(['purchased' => 7, 'used' => 3, 'available' => 4], array_intersect_key(app(WhatsappCredits::class)->customerSummary($c['account']->id), array_flip(['purchased', 'used', 'available'])));
        $this->assertSame(3, app(WhatsappCredits::class)->totalSent($c['account']->id));
    }

    public function test_repeated_webhooks_never_change_the_balance_twice(): void
    {
        $this->fakeMeta();
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 10);
        $this->share($c);
        foreach (['sent', 'sent', 'delivered', 'delivered', 'read', 'read', 'failed'] as $s) {
            $this->hook(['id' => 'wamid.1', 'status' => $s]);
        }
        $this->assertBalance(10, 1, 0, $p);
        $this->assertSame('read', WhatsappMessage::sole()->status);
    }

    public function test_undelivered_message_gets_its_credit_back_once(): void
    {
        $this->fakeMeta();
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 10);
        $this->share($c);
        $failed = ['id' => 'wamid.1', 'status' => 'failed', 'errors' => [['code' => 131026, 'title' => 'Undeliverable']]];
        $this->hook($failed);
        $this->hook($failed);
        $this->hook(['id' => 'wamid.1', 'status' => 'sent']); // late and out of order
        $this->assertSame('failed', WhatsappMessage::sole()->status);
        $this->assertBalance(10, 0, 0, $p);
        // A retry is a new message with its own credit.
        $this->share($c)->assertSessionHasNoErrors();
        $this->assertBalance(10, 1, 0, $p);
        // Delivered after all: charged once.
        $this->hook(['id' => 'wamid.1', 'status' => 'delivered']);
        $this->hook(['id' => 'wamid.1', 'status' => 'delivered']);
        $this->assertBalance(10, 2, 0, $p);
    }

    public function test_refused_message_is_not_charged(): void
    {
        $this->fakeMeta(Http::response(['error' => ['code' => 131042, 'message' => 'Payment issue']], 400));
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 1);
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        $this->assertBalance(1, 0, 0, $p);
        $this->assertSame(['released', 'released'], WhatsappMessage::pluck('credit_status')->all());
        $this->assertSame(1, WhatsappCreditTransaction::count()); // only the purchase
    }

    public function test_no_connection_frees_the_credit_but_a_timeout_holds_it_until_settled(): void
    {
        $error = 'cURL error 7: Failed to connect to graph.facebook.com';
        $this->fakeMeta(function () use (&$error) { throw new ConnectionException($error); });
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 5);
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        $this->assertBalance(5, 0, 0, $p);

        $error = 'cURL error 28: Operation timed out after 20000 milliseconds with 0 bytes received';
        $this->share($c, '9876500001')->assertSessionHasNoErrors()->assertSessionHas('warning');
        $this->share($c, '9876500002');
        $this->assertBalance(5, 0, 2, $p);
        $this->assertSame(3, app(WhatsappCredits::class)->available($c['account']->id));
        $this->share($c, '9876500001')->assertSessionHasErrorsIn('whatsapp', 'mobile'); // it may have arrived: no second one

        // Meta did accept the first one: its report carries our reference.
        [$a, $b] = WhatsappMessage::where('status', 'queued')->orderBy('id')->get()->all();
        $this->hook(['id' => 'wamid.late', 'status' => 'delivered', 'biz_opaque_callback_data' => $a->token]);
        $this->hook(['id' => 'wamid.late', 'status' => 'delivered', 'biz_opaque_callback_data' => $a->token]);
        $this->assertSame(['delivered', 'wamid.late'], [$a->fresh()->status, $a->fresh()->wa_message_id]);
        $this->assertBalance(5, 1, 1, $p);

        // Nothing was ever heard of the second one.
        $this->artisan('apollo:whatsapp-credits');
        $this->assertSame('queued', $b->fresh()->status);
        $this->travel(25)->hours();
        $this->artisan('apollo:whatsapp-credits');
        $this->artisan('apollo:whatsapp-credits');
        $this->assertSame('failed', $b->fresh()->status);
        $this->assertBalance(5, 1, 0, $p);
    }

    public function test_report_that_arrives_before_the_answer_is_kept(): void
    {
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 5);
        $this->fakeMeta(function ($request) {
            $this->hook(['id' => 'wamid.r', 'status' => 'delivered', 'biz_opaque_callback_data' => $request['biz_opaque_callback_data']]);

            return Http::response(['messages' => [['id' => 'wamid.r']]]);
        });
        $this->share($c)->assertSessionHasNoErrors();
        $this->assertSame('delivered', WhatsappMessage::sole()->status);
        $this->assertBalance(5, 1, 0, $p);
    }

    public function test_package_that_expires_first_is_used_first_and_expired_ones_do_not_count(): void
    {
        $this->fakeMeta();
        $c = $this->customer(['ai_allowance' => 5]);
        $long = $this->giveWhatsappCredits($c['account'], 10, null, 300);
        $short = $this->giveWhatsappCredits($c['account'], 10, null, 10);
        $this->share($c);
        $this->assertBalance(10, 1, 0, $short);
        $this->assertBalance(10, 0, 0, $long);
        $this->travel(11)->days();
        $this->assertSame(10, app(WhatsappCredits::class)->available($c['account']->id));
        $this->share($c, '9876500009');
        $this->assertBalance(10, 1, 0, $long);
    }

    public function test_full_refund_removes_what_is_left(): void
    {
        $this->fakeMeta();
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 10);
        $this->share($c);
        $refund = Refund::create(['order_id' => $p->order_id, 'amount' => $p->amount_paid, 'item_allocation' => [['order_item_id' => $p->order_item_id, 'amount' => $p->amount_paid]], 'status' => 'processing', 'reason' => 'x', 'revoke_entitlement' => true]);
        app(RefundService::class)->complete($refund, null);
        $this->assertSame(0, app(WhatsappCredits::class)->available($c['account']->id));
        $this->assertSame('refunded', $p->fresh()->displayStatus());
        $this->share($c, '9876500009')->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        $this->get(route('whatsapp.usage'))->assertOk()->assertSee('Package refunded');
    }

    public function test_reseller_buys_for_one_customer_and_the_customer_does_not_see_it(): void
    {
        $this->fakeMeta();
        [$r, $ru] = $this->reseller(['commission_enabled' => true]);
        [$r2, $ru2] = $this->reseller();
        $c = $this->customer(['ai_allowance' => 5]);
        $other = $this->customer(['ai_allowance' => 5]);
        foreach ([$c, $other] as $x) {
            ResellerCustomerAssignment::create(['reseller_id' => $r->id, 'business_account_id' => $x['account']->id, 'source' => 'manual', 'is_current' => true, 'attributed_at' => now()]);
        }
        $pkg = $this->whatsappPackage(['name' => 'Partner Pack']);
        $no = $this->whatsappPackage(['name' => 'Direct Only', 'reseller_eligible' => false]);
        ResellerProductDiscount::create(['reseller_id' => $r->id, 'product_type' => 'whatsapp_package', 'product_id' => $pkg->id, 'discount_type' => 'percent', 'value' => 10, 'is_active' => true]);

        $this->actingAs($ru2, 'reseller')->get(route('reseller.customers.whatsapp', $c['account']->id))->assertNotFound();
        $this->post(route('reseller.customers.whatsapp.store', $c['account']->id), ['package_id' => $pkg->id, 'confirm' => 1])->assertNotFound();

        $this->actingAs($ru, 'reseller')->get(route('reseller.whatsapp.index'))->assertOk()->assertSee($c['account']->name);
        $this->get(route('reseller.customers.whatsapp', $c['account']->id))->assertOk()->assertSee('Partner Pack')->assertDontSee('Direct Only');
        $this->post(route('reseller.customers.whatsapp.store', $c['account']->id), ['package_id' => $no->id, 'confirm' => 1])->assertSessionHasErrors('cart');
        $this->post(route('reseller.customers.whatsapp.store', $c['account']->id), ['package_id' => $pkg->id, 'confirm' => 1])->assertRedirect();
        $order = Order::latest('id')->first();
        $this->get(route('reseller.customer-payments.pay', $order))->assertOk()->assertSee('WhatsApp package for', false);
        $this->assertSame([89910, 'reseller', $r->id, $c['account']->id], [$order->total_amount, $order->purchaser_type, $order->purchaser_id, $order->business_account_id]);
        // The customer cannot open, pay or see the reseller's order.
        $this->actingAs($c['user'], 'web');
        foreach (['orders.show', 'orders.pay'] as $page) {
            $this->get(route($page, $order))->assertNotFound();
        }
        $this->pay($order, 'pay_reseller');
        $this->get(route('billing.receipt', Payment::where('gateway_payment_id', 'pay_reseller')->sole()))->assertNotFound();

        $p = WhatsappPackagePurchase::sole();
        $this->assertSame(['reseller', $r->id, $r->id, $c['account']->id], [$p->purchaser_type, $p->purchaser_id, $p->reseller_id, $p->business_account_id]);
        $this->assertSame([1000, 0], [app(WhatsappCredits::class)->available($c['account']->id), app(WhatsappCredits::class)->available($other['account']->id)]);
        $this->assertSame(0, \App\Models\ResellerCommissionTransaction::count()); // discount was taken up front
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.whatsapp', $c['account']->id))->assertOk()->assertSee('pay_reseller')->assertSee('1,000');
        $this->get(route('reseller.sales', 'whatsapp_package'))->assertOk()->assertSee('Partner Pack');
        $this->get(route('reseller.pricing'))->assertOk()->assertSee('Partner Pack');

        // The customer can send, but no page shows the package, its size or the payment.
        $this->actingAs($c['user'], 'web');
        $this->share($c)->assertSessionHasNoErrors();
        $this->assertBalance(1000, 1, 0, $p);
        foreach (['whatsapp.usage', 'whatsapp.clients', 'dashboard', 'orders.index', 'billing.index', 'billing.payments', 'profiles.index'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee('Partner Pack')->assertDontSee('pay_reseller')->assertDontSee('999 left')->assertDontSee(WhatsappCredits::EMPTY_MESSAGE);
        }
        $this->assertSame([], $this->get(route('whatsapp.plans'))->assertOk()->viewData('purchases')->items());
        // The other customer of the same reseller has nothing.
        $this->share($other, '9876500055')->assertSessionHasErrorsIn('whatsapp', 'whatsapp');

        // Its own purchase is the only one it sees.
        $this->giveWhatsappCredits($c['account'], 50);
        $page = $this->actingAs($c['user'], 'web')->get(route('whatsapp.usage'))->assertOk()->assertSee('Starter Test')->assertDontSee('Partner Pack');
        $this->assertSame([50, 0, 50], [$page->viewData('summary')['purchased'], $page->viewData('summary')['used'], $page->viewData('summary')['available']]);

        // Partner access switched off: the reseller keeps seeing only what it bought itself.
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.whatsapp', $c['account']->id))->assertSee('Starter Test');
        $c['account']->update(['reseller_access_allowed' => false]);
        $this->get(route('reseller.customers.whatsapp', $c['account']->id))->assertOk()->assertSee('Partner Pack')->assertDontSee('Starter Test</td>', false);
    }

    public function test_wallet_purchase_is_charged_once(): void
    {
        $profile = ResellerPricingProfile::create(['name' => 'P', 'is_active' => true]);
        [$r, $ru] = $this->reseller(['wallet_enabled' => true]);
        $r->update(['reseller_pricing_profile_id' => $profile->id]);
        $this->billing($r);
        $c = $this->customer();
        ResellerCustomerAssignment::create(['reseller_id' => $r->id, 'business_account_id' => $c['account']->id, 'source' => 'manual', 'is_current' => true, 'attributed_at' => now()]);
        $pkg = $this->whatsappPackage();
        ResellerPlanPrice::create(['reseller_pricing_profile_id' => $profile->id, 'item_type' => 'whatsapp_package', 'item_id' => $pkg->id, 'wholesale_price' => 70000, 'min_quantity' => 1, 'effective_from' => now()->subDay()->toDateString()]);
        $form = ['type' => 'whatsapp_package', 'item_id' => $pkg->id, 'confirm' => 1, 'form_token' => 'abc'];

        $this->actingAs($ru, 'reseller')->get(route('reseller.purchase.form', $c['account']->id))->assertOk()->assertSee('WhatsApp package');
        $this->post(route('reseller.purchase.store', $c['account']->id), $form)->assertSessionHasErrors('wallet'); // empty wallet
        app(\App\Services\Reseller\WalletService::class)->credit($r, 500000, 'topup', null, 'seed', 'seed');
        $this->post(route('reseller.purchase.store', $c['account']->id), $form)->assertSessionHasNoErrors();
        $this->post(route('reseller.purchase.store', $c['account']->id), $form)->assertSessionHas('warning');
        $this->assertSame(430000, app(\App\Services\Reseller\WalletService::class)->balance($r));
        $this->assertSame(['reseller', $c['account']->id], [WhatsappPackagePurchase::sole()->purchaser_type, WhatsappPackagePurchase::sole()->business_account_id]);
    }

    public function test_deleting_a_client_frees_a_held_credit(): void
    {
        $this->fakeMeta(function () { throw new ConnectionException('cURL error 28: Operation timed out'); });
        $c = $this->customer(['ai_allowance' => 5]);
        $p = $this->giveWhatsappCredits($c['account'], 5);
        $this->share($c);
        $this->assertBalance(5, 0, 1, $p);
        // Clients are removed only with their business profile / account now; the held credit is still freed.
        \App\Models\WhatsappClient::sole()->delete();
        $this->assertBalance(5, 0, 0, $p);
    }
}
