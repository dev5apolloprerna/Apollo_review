<?php

namespace Tests\Feature;

use App\Models\BillingProfile;
use App\Models\CompanyTaxProfile;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ResellerCommissionRule;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerCustomerAssignment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\RefundService;
use App\Services\Payments\PaymentService;
use App\Services\Tax\TaxService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentInvoiceCommissionTest extends TestCase
{
    private function order(array $c, string $stateCode = '24', ?string $gstin = null): Order
    {
        $b = BillingProfile::create(['owner_type' => 'business_account', 'owner_id' => $c['account']->id, 'legal_name' => 'Smile Dental', 'gstin' => $gstin, 'is_registered' => (bool) $gstin,
            'address' => 'CG Road', 'city' => 'Ahmedabad', 'state' => 'X', 'state_code' => $stateCode, 'pin_code' => '380009', 'email' => 'b@x.test', 'is_default' => true]);
        $reseller = $c['account']->fresh()->currentReseller();

        return app(CheckoutService::class)->build(
            [['type' => 'plan', 'plan_id' => SubscriptionPlan::where('code', 'annual')->value('id'), 'campaign_id' => $c['campaign']->id]],
            TaxService::billingSnapshot($b), null,
            ['business_account_id' => $c['account']->id, 'reseller' => $reseller, 'purchaser' => 'customer', 'channel' => $reseller ? 'reseller_referral' : 'direct', 'payment_method' => 'gateway'],
        );
    }

    private function capture(Order $order, string $pid = 'pay_1'): array
    {
        $order->update(['gateway_order_id' => 'order_'.$order->id]);

        return ['id' => $pid, 'order_id' => 'order_'.$order->id, 'amount' => $order->total_amount, 'currency' => 'INR', 'status' => 'captured', 'method' => 'upi', 'fee' => 3538, 'tax' => 540, 'created_at' => time()];
    }

    private function webhook(array $payload)
    {
        $raw = json_encode($payload);

        return $this->call('POST', '/webhooks/razorpay', [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $raw, 'whsec_test'), 'HTTP_X_RAZORPAY_EVENT_ID' => md5($raw), 'CONTENT_TYPE' => 'application/json'], $raw);
    }

    public function test_server_side_pricing_and_intra_state_gst(): void
    {
        $o = $this->order($this->customer());
        $this->assertSame([149900, 127034, 11433, 11433, 0], [$o->total_amount, $o->taxable_amount, $o->cgst_amount, $o->sgst_amount, $o->igst_amount]);
    }

    public function test_interstate_b2b_uses_igst(): void
    {
        $o = $this->order($this->customer(), '27', '27AAPFU0939F1ZV');
        $this->assertTrue($o->is_b2b);
        $this->assertSame([22866, 0], [$o->igst_amount, $o->cgst_amount]);
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        $this->call('POST', '/webhooks/razorpay', [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => 'bad', 'CONTENT_TYPE' => 'application/json'], '{"event":"payment.captured"}')->assertStatus(400);
    }

    public function test_captured_webhook_activates_once_and_issues_one_invoice_and_one_commission(): void
    {
        $c = $this->customer();
        [$reseller] = $this->reseller();
        ResellerCustomerAssignment::create(['reseller_id' => $reseller->id, 'business_account_id' => $c['account']->id, 'source' => 'referral_link', 'attributed_at' => now(), 'is_current' => true]);
        ResellerCommissionRule::where('item_type', 'subscription_new')->whereNull('reseller_id')->update(['is_active' => true, 'approved_at' => now()]);
        $o = $this->order($c);
        $payload = ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => $this->capture($o)]]];

        $this->webhook($payload)->assertOk();
        $this->webhook($payload)->assertOk()->assertJson(['duplicate' => true]);
        app(PaymentService::class)->confirmCaptured($payload['payload']['payment']['entity']); // browser callback racing the webhook

        $this->assertSame('fulfilled', $o->fresh()->status);
        $this->assertSame(1, Invoice::count());
        $this->assertMatchesRegularExpression('#^AR/\d{4}/000001$#', Invoice::first()->number);
        $this->assertSame(1, Subscription::where('review_campaign_id', $c['campaign']->id)->where('source', 'direct')->count());
        $commission = ResellerCommissionTransaction::sole();
        $this->assertSame(25407, $commission->amount); // 20% of ₹1,270.34 taxable
        $this->assertSame('pending', $commission->status);
    }

    public function test_amount_mismatch_never_activates(): void
    {
        $o = $this->order($this->customer());
        $entity = $this->capture($o);
        $entity['amount'] = 100;
        $this->assertFalse(app(PaymentService::class)->confirmCaptured($entity));
        $this->assertSame(0, Invoice::count());
    }

    public function test_renewal_before_expiry_extends_from_paid_through_date(): void
    {
        $c = $this->customer(['expires_at' => now()->addDays(10)->startOfDay()]);
        $expiry = $c['subscription']->expires_at;
        $o = $this->order($c);
        app(PaymentService::class)->confirmCaptured($this->capture($o));
        $this->assertSame($expiry->copy()->addDays(365)->toDateString(), $c['subscription']->fresh()->expires_at->toDateString());
        $this->assertSame('subscription_renewal', $o->items->first()->item_type);
    }

    public function test_full_refund_creates_credit_note_reverses_commission_and_keeps_invoice(): void
    {
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'rfnd_1', 'status' => 'processed'])]);
        $c = $this->customer();
        [$reseller] = $this->reseller();
        ResellerCustomerAssignment::create(['reseller_id' => $reseller->id, 'business_account_id' => $c['account']->id, 'source' => 'admin', 'attributed_at' => now(), 'is_current' => true]);
        ResellerCommissionRule::where('item_type', 'subscription_new')->whereNull('reseller_id')->update(['is_active' => true, 'approved_at' => now()]);
        $o = $this->order($c);
        app(PaymentService::class)->confirmCaptured($this->capture($o));
        $item = $o->items->first();

        $maker = $this->admin();
        $maker->save();
        $refund = app(RefundService::class)->request($o->fresh(), [$item->id => $item->total_amount], 'Customer request', $maker);
        $checker = $this->admin();
        $checker->save();
        app(RefundService::class)->approveAndProcess($refund, $checker);

        $invoice = Invoice::sole();
        $this->assertSame('fully_credited', $invoice->status);
        $cn = $invoice->creditNotes()->sole();
        $this->assertSame([127034, 11433, 11433, 149900], [$cn->taxable_amount, $cn->cgst_amount, $cn->sgst_amount, $cn->total_amount]);
        $this->assertSame(0, (int) ResellerCommissionTransaction::sum('amount'));
        $this->assertSame(2, ResellerCommissionTransaction::count()); // original + reversal, nothing deleted
    }

    public function test_issued_invoice_is_immutable(): void
    {
        $o = $this->order($this->customer());
        app(PaymentService::class)->confirmCaptured($this->capture($o));
        $this->expectException(\LogicException::class);
        Invoice::first()->update(['total_amount' => 1]);
    }

    public function test_live_invoicing_blocked_until_tax_profile_verified_in_production(): void
    {
        $this->assertFalse(CompanyTaxProfile::first()->is_production_ready);
    }
}
