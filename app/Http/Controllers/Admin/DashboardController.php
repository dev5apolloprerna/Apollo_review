<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\BusinessAccount;
use App\Models\ComplimentaryEntitlement;
use App\Models\GatewaySettlement;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PhysicalOrder;
use App\Models\Refund;
use App\Models\Reseller;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerPayoutRequest;
use App\Models\ReviewCampaign;
use App\Models\ReviewEvent;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $paid = Subscription::where('is_trial', false)->whereIn('source', ['direct', 'reseller_wallet']);
        $active = (clone $paid)->whereIn('status', ['active', 'grace_period', 'payment_failed'])->where('expires_at', '>', now())->get();
        // MRR equivalent = Σ(price paid excl. nothing) / term months, for currently active paid terms.
        $mrr = (int) $active->sum(function ($s) {
            $months = match ($s->snapshot('duration_unit')) { 'year' => 12 * (int) $s->snapshot('duration'), 'month' => (int) $s->snapshot('duration'), default => max(1, round(((int) $s->snapshot('duration')) / 30)) };

            return (int) $s->snapshot('price_paid', 0) / max(1, $months);
        });
        $trials = Subscription::where('is_trial', true);
        $trialAccounts = (clone $trials)->pluck('business_account_id')->unique();
        $converted = Order::whereIn('business_account_id', $trialAccounts)->whereIn('status', ['fulfilled', 'partially_refunded'])->distinct()->count('business_account_id');

        return view('admin.dashboard', ['from' => $from, 'to' => $to, 'm' => [
            'registrations' => BusinessAccount::whereBetween('created_at', [$from, $to])->count(),
            'total_accounts' => BusinessAccount::count(),
            'active_trials' => (clone $trials)->where('status', 'trial')->where('expires_at', '>', now())->count(),
            'expired_trials' => (clone $trials)->where('status', 'expired')->count(),
            'trial_conversion' => $trialAccounts->count() ? round(100 * $converted / $trialAccounts->count(), 1) : 0,
            'paying_customers' => $active->pluck('business_account_id')->unique()->count(),
            'active_subscriptions' => $active->count(),
            'expired_subscriptions' => (clone $paid)->where('status', 'expired')->count(),
            'upcoming_renewals' => (clone $paid)->where('status', 'active')->whereBetween('expires_at', [now(), now()->addDays(30)])->count(),
            'complimentary' => ComplimentaryEntitlement::whereBetween('created_at', [$from, $to])->count(),
            'mrr' => $mrr, 'arr' => $mrr * 12,
            'collections' => (int) Payment::whereIn('status', ['captured', 'partially_refunded', 'refunded'])->whereBetween('captured_at', [$from, $to])->sum('amount'),
            'output_gst' => (int) Invoice::whereBetween('issued_at', [$from, $to])->sum(DB::raw('cgst_amount+sgst_amount+igst_amount')),
            'gateway_deductions' => (int) Payment::whereBetween('captured_at', [$from, $to])->sum(DB::raw('COALESCE(gateway_fee,0)+COALESCE(gateway_fee_tax,0)')),
            'refunds' => (int) Refund::where('status', 'processed')->whereBetween('processed_at', [$from, $to])->sum('amount'),
            'ai_expense' => round((float) AiUsageLog::whereBetween('created_at', [$from, $to])->sum('estimated_cost_inr'), 2),
            'resellers' => Reseller::count(), 'active_resellers' => Reseller::whereIn('status', ['approved', 'active'])->count(),
            'pending_applications' => Reseller::where('status', 'pending_approval')->count(),
            'reseller_sales' => (int) Order::whereNotNull('reseller_id')->whereIn('channel', ['reseller_referral', 'reseller_wallet'])->whereBetween('paid_at', [$from, $to])->sum('total_amount'),
            'reseller_commissions' => (int) ResellerCommissionTransaction::whereBetween('created_at', [$from, $to])->sum('amount'),
            'pending_payouts' => (int) ResellerPayoutRequest::whereIn('status', ['requested', 'under_review', 'approved', 'processing'])->sum('net_amount'),
            'active_campaigns' => ReviewCampaign::where('status', 'active')->count(),
            'scans' => ReviewEvent::where('type', 'visit')->whereBetween('event_date', [$from->toDateString(), $to->toDateString()])->count(),
            'ai_requests' => AiUsageLog::where('request_type', 'review_generation')->whereBetween('created_at', [$from, $to])->count(),
            'stand_sales' => (int) \App\Models\OrderItem::where('item_type', 'acrylic_stand')->whereHas('order', fn ($q) => $q->whereBetween('paid_at', [$from, $to])->whereIn('status', ['fulfilled', 'partially_refunded']))->sum('total_amount'),
            'pending_physical' => PhysicalOrder::whereNotIn('status', ['delivered', 'cancelled', 'refunded'])->count(),
            'payment_failures' => Payment::where('status', 'failed')->whereBetween('created_at', [$from, $to])->count(),
            'settlement_discrepancies' => GatewaySettlement::where('status', 'discrepancy')->count(),
        ]]);
    }
}
