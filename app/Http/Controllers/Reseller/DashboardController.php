<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Subscription;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\WalletService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, CommissionService $commissions, WalletService $wallet)
    {
        $r = current_reseller();
        $from = $request->date('from') ?? now()->subMonths(12)->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $ids = $r->assignments()->pluck('business_account_id');
        $subs = Subscription::whereIn('business_account_id', $ids)->whereNotIn('status', ['pending_payment', 'cancelled'])->get();
        $paidAccounts = Order::whereIn('business_account_id', $ids)->whereIn('status', ['fulfilled', 'partially_refunded'])->distinct()->pluck('business_account_id');
        $orders = Order::where('reseller_id', $r->id)->whereIn('status', ['fulfilled', 'partially_refunded'])->whereBetween('paid_at', [$from, $to]);
        $trials = $subs->where('is_trial', true);

        return view('reseller.dashboard', [
            'reseller' => $r, 'from' => $from, 'to' => $to,
            'metrics' => [
                'customers' => $ids->count(),
                'active_trials' => $trials->filter->isUsable()->count(),
                'trial_expired' => $trials->where('status', 'expired')->count(),
                'paying' => $paidAccounts->count(),
                'conversion' => $trials->count() ? round(100 * $paidAccounts->intersect($trials->pluck('business_account_id'))->count() / $trials->count(), 1) : 0,
                'active_subs' => $subs->where('is_trial', false)->filter->isUsable()->count(),
                'expired_subs' => $subs->where('is_trial', false)->where('status', 'expired')->count(),
                'upcoming' => $subs->where('is_trial', false)->filter(fn ($s) => $s->isUsable() && $s->expires_at <= now()->addDays(30))->count(),
                'eligible_sales' => (int) (clone $orders)->sum('taxable_amount'),
                'stand_orders' => (clone $orders)->whereHas('items', fn ($q) => $q->where('item_type', 'acrylic_stand'))->count(),
            ] + $commissions->summary($r) + ['wallet' => $r->wallet_enabled ? $wallet->balance($r) : null],
            'recent' => $r->customers()->with('owner')->latest('reseller_customer_assignments.attributed_at')->take(8)->get(),
        ]);
    }

    public function referral()
    {
        return view('reseller.referral', ['reseller' => current_reseller()]);
    }

    public function referralQr()
    {
        $png = Builder::create()->writer(new PngWriter)->data(current_reseller()->referralUrl())->size(600)->margin(16)->build()->getString();

        return response($png, 200, ['Content-Type' => 'image/png', 'Content-Disposition' => 'attachment; filename=apollo-review-referral.png']);
    }
}
