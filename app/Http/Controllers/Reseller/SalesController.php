<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\AiAllowancePackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PhysicalProduct;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerPlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    private const PAID = ['fulfilled', 'partially_refunded', 'refunded'];

    private function customerIds()
    {
        return current_reseller()->assignments()->pluck('business_account_id');
    }

    public function subscriptions()
    {
        return view('reseller.subscriptions', ['title' => 'Customer subscriptions', 'subs' => Subscription::whereIn('business_account_id', $this->customerIds())
            ->whereNotIn('status', ['pending_payment', 'cancelled'])->with('businessAccount', 'campaign', 'purchases.order')->latest('expires_at')->paginate(30)]);
    }

    public function expiring()
    {
        return view('reseller.subscriptions', ['title' => 'Expiring in the next 30 days', 'subs' => Subscription::whereIn('business_account_id', $this->customerIds())
            ->whereIn('status', ['trial', 'active', 'grace_period', 'payment_failed'])->whereBetween('expires_at', [now(), now()->addDays(30)])
            ->with('businessAccount', 'campaign', 'purchases.order')->orderBy('expires_at')->paginate(30)]);
    }

    /**
     * Every renewal PAID by one of this reseller's customers (card/UPI/net-banking at checkout, or card auto-renew),
     * with the commission it earned — so the reseller can match payments to commission.
     */
    public function renewals(Request $request)
    {
        $r = current_reseller();
        $from = $request->date('from');
        $to = $request->date('to');

        $base = OrderItem::where('item_type', 'subscription_renewal')
            ->whereHas('order', fn ($q) => $q->where('reseller_id', $r->id)->whereIn('status', self::PAID)
                ->when($from, fn ($w) => $w->where('paid_at', '>=', $from->startOfDay()))
                ->when($to, fn ($w) => $w->where('paid_at', '<=', $to->endOfDay())));

        $items = (clone $base)->with('order.businessAccount.owner', 'order.payments', 'campaign')->latest()->paginate(30)->withQueryString();

        $commissions = ResellerCommissionTransaction::where('reseller_id', $r->id)->where('entry_type', 'earning')
            ->whereIn('order_item_id', $items->pluck('id'))->get()->keyBy('order_item_id');
        $subscriptions = Subscription::whereIn('id', $items->pluck('subscription_id')->filter())->get()->keyBy('id');

        $allIds = (clone $base)->pluck('id');
        $totals = [
            'count' => $allIds->count(),
            'amount' => (int) OrderItem::whereIn('id', $allIds)->sum('total_amount'),
            'commission' => (int) ResellerCommissionTransaction::where('reseller_id', $r->id)->whereIn('order_item_id', $allIds)->sum('amount'), // net of reversals
            'pending' => (int) ResellerCommissionTransaction::where('reseller_id', $r->id)->where('entry_type', 'earning')->whereIn('order_item_id', $allIds)->whereIn('status', ['pending', 'on_hold', 'approved'])->sum('amount'),
        ];

        return view('reseller.renewals', compact('items', 'commissions', 'subscriptions', 'totals', 'r'));
    }

    public function sales(string $type)
    {
        return view('reseller.items', ['title' => ['additional_qr' => 'Additional QR sales', 'ai_package' => 'AI package sales', 'whatsapp_package' => 'WhatsApp package sales', 'acrylic_stand' => 'Acrylic stand sales'][$type], 'items' => $this->items([$type])]);
    }

    private function items(array $types)
    {
        return OrderItem::whereIn('item_type', $types)->whereHas('order', fn ($q) => $q->where('reseller_id', current_reseller()->id)->whereIn('status', self::PAID))
            ->with('order.businessAccount', 'campaign')->latest()->paginate(30);
    }

    public function orders()
    {
        return view('reseller.orders', ['orders' => Order::where('reseller_id', current_reseller()->id)->with('businessAccount', 'items', 'invoice')->latest()->paginate(25)]);
    }

    public function pricing()
    {
        $r = current_reseller();
        $prices = $r->reseller_pricing_profile_id ? ResellerPlanPrice::where('reseller_pricing_profile_id', $r->reseller_pricing_profile_id)
            ->where('effective_from', '<=', now())->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', now()))->get() : collect();
        $discounts = $r->productDiscounts()->where('is_active', true)->get();

        return view('reseller.pricing', [
            'reseller' => $r, 'prices' => $prices, 'discounts' => $discounts,
            'plans' => SubscriptionPlan::whereIn('id', $prices->where('item_type', 'plan')->pluck('item_id')->merge($discounts->where('product_type', 'plan')->pluck('product_id')))->get()->keyBy('id'),
            'packages' => AiAllowancePackage::whereIn('id', $prices->where('item_type', 'ai_package')->pluck('item_id')->merge($discounts->where('product_type', 'ai_package')->pluck('product_id')))->get()->keyBy('id'),
            'whatsappPackages' => \App\Models\WhatsappPackage::whereIn('id', $prices->where('item_type', 'whatsapp_package')->pluck('item_id')->merge($discounts->where('product_type', 'whatsapp_package')->pluck('product_id')))->get()->keyBy('id'),
            'products' => PhysicalProduct::whereIn('id', $prices->where('item_type', 'physical_product')->pluck('item_id')->merge($discounts->where('product_type', 'physical_product')->pluck('product_id')))->get()->keyBy('id'),
            'rules' => \App\Models\ResellerCommissionRule::where(fn ($q) => $q->whereNull('reseller_id')->orWhere('reseller_id', $r->id))->where('is_active', true)->get(),
        ]);
    }
}
