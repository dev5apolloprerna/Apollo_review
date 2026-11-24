<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\AiAllowancePackage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PhysicalProduct;
use App\Models\ResellerPlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;

class SalesController extends Controller
{
    private function customerIds()
    {
        return current_reseller()->assignments()->pluck('business_account_id');
    }

    public function subscriptions()
    {
        return view('reseller.subscriptions', ['title' => 'Customer subscriptions', 'subs' => Subscription::whereIn('business_account_id', $this->customerIds())
            ->whereNotIn('status', ['pending_payment', 'cancelled'])->with('businessAccount', 'campaign')->latest('expires_at')->paginate(30)]);
    }

    public function expiring()
    {
        return view('reseller.subscriptions', ['title' => 'Expiring in the next 30 days', 'subs' => Subscription::whereIn('business_account_id', $this->customerIds())
            ->whereIn('status', ['trial', 'active', 'grace_period', 'payment_failed'])->whereBetween('expires_at', [now(), now()->addDays(30)])
            ->with('businessAccount', 'campaign')->orderBy('expires_at')->paginate(30)]);
    }

    public function renewals()
    {
        return view('reseller.items', ['title' => 'Renewals', 'items' => $this->items(['subscription_renewal'])]);
    }

    public function sales(string $type)
    {
        return view('reseller.items', ['title' => ['additional_qr' => 'Additional QR sales', 'ai_package' => 'AI package sales', 'acrylic_stand' => 'Acrylic stand sales'][$type], 'items' => $this->items([$type])]);
    }

    private function items(array $types)
    {
        return OrderItem::whereIn('item_type', $types)->whereHas('order', fn ($q) => $q->where('reseller_id', current_reseller()->id)->whereIn('status', ['fulfilled', 'partially_refunded', 'refunded']))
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

        return view('reseller.pricing', [
            'reseller' => $r, 'prices' => $prices,
            'plans' => SubscriptionPlan::whereIn('id', $prices->where('item_type', 'plan')->pluck('item_id'))->get()->keyBy('id'),
            'packages' => AiAllowancePackage::whereIn('id', $prices->where('item_type', 'ai_package')->pluck('item_id'))->get()->keyBy('id'),
            'products' => PhysicalProduct::whereIn('id', $prices->where('item_type', 'physical_product')->pluck('item_id'))->get()->keyBy('id'),
            'rules' => \App\Models\ResellerCommissionRule::where(fn ($q) => $q->whereNull('reseller_id')->orWhere('reseller_id', $r->id))->where('is_active', true)->get(),
        ]);
    }
}
