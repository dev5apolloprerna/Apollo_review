<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PhysicalProduct;
use App\Models\ResellerCustomerAssignment;
use App\Models\ResellerProductDiscount;
use App\Services\Billing\FulfilmentService;
use App\View\Navigation;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** 21 Dec 2026: the reseller sees the acrylic stand and buys it online for a customer. */
class ResellerStandTest extends TestCase
{
    public function test_reseller_sees_and_buys_the_acrylic_stand_for_a_customer(): void
    {
        Storage::fake(config('apollo.documents_disk'));
        [$r, $ru] = $this->reseller(['company_name' => 'Partner Co', 'state_code' => '24', 'address' => '1 Road', 'city' => 'Ahmedabad']);
        $c = $this->customer();
        ResellerCustomerAssignment::create(['reseller_id' => $r->id, 'business_account_id' => $c['account']->id, 'source' => 'manual', 'is_current' => true, 'attributed_at' => now()]);
        $product = PhysicalProduct::where('is_available', true)->firstOrFail();
        $price = $product->offer_price ?? $product->regular_price;
        ResellerProductDiscount::create(['reseller_id' => $r->id, 'product_type' => 'physical_product', 'product_id' => $product->id, 'discount_type' => 'percent', 'value' => 10, 'is_active' => true]);

        $this->actingAs($ru, 'reseller');
        $this->assertContains('Buy Acrylic Stand', collect(Navigation::for('reseller'))->flatten(1)->pluck(0)->all());
        $this->get(route('reseller.dashboard'))->assertOk()->assertSee('Buy acrylic stand')->assertSee($product->name);
        $this->get(route('reseller.stand.index'))->assertOk()->assertSee($product->name)->assertSee(inr($price - intdiv($price, 10)))
            ->assertSee(route('reseller.customers.stand', $c['account']->id), false);
        $this->get(route('reseller.customers.show', $c['account']->id))->assertOk()->assertSee(route('reseller.customers.stand', $c['account']->id), false);
        $this->get(route('reseller.customers.stand', $c['account']->id))->assertOk()->assertSee('Deliver to')->assertSee($c['profile']->name);

        $this->post(route('reseller.customers.stand.store', $c['account']->id), [
            'campaign_id' => $c['campaign']->id, 'headline' => 'Share Your Experience', 'subline' => 'Scan to leave a review', 'quantity' => 2,
            'ship_name' => 'Owner', 'ship_mobile' => '9876543210', 'ship_address' => '12 Clinic Road', 'ship_city' => 'Ahmedabad', 'ship_state_code' => '24', 'ship_pin' => '380001',
            'approve' => 1, 'confirm' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $item = $order->items->firstWhere('item_type', 'acrylic_stand');
        $this->assertSame(['reseller', $r->id, $c['account']->id, 2], [$order->purchaser_type, $order->reseller_id, $order->business_account_id, $item->quantity]);
        $this->assertSame(intdiv($price * 2, 10), (int) $item->discount_amount); // 10 % reseller stand discount
        $this->assertSame(intdiv($price * 2, 10), (int) $item->meta['reseller_discount']);
        $this->assertSame('380001', $order->shipping_snapshot['pin_code']);
        $this->assertNotNull($item->meta['design_id']);

        // Paid → the stand order goes to Admin for printing; the customer never sees the reseller's order or invoice.
        $order->update(['status' => 'paid', 'paid_at' => now()]);
        app(FulfilmentService::class)->fulfil($order->fresh());
        $this->assertDatabaseHas('physical_orders', ['order_id' => $order->id, 'review_campaign_id' => $c['campaign']->id]);
        $this->get(route('reseller.sales', 'acrylic_stand'))->assertOk()->assertSee($order->number);
        $this->actingAs($c['user'], 'web')->get(route('orders.index'))->assertOk()->assertDontSee($order->number);

        // Another reseller's customer cannot be used.
        $other = $this->customer();
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.stand', $other['account']->id))->assertNotFound();
    }
}
