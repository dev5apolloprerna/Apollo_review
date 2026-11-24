<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Reseller;
use App\Models\ResellerPricingProfile;
use App\Services\AuditLogger;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\ResellerService;
use App\Services\Reseller\WalletService;
use Illuminate\Http\Request;

class ResellerController extends Controller
{
    public function __construct(private ResellerService $service) {}

    public function index(Request $request)
    {
        $q = Reseller::withCount('assignments')->latest();
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        if ($t = $request->query('q')) {
            $q->where(fn ($w) => $w->where('company_name', 'like', "%{$t}%")->orWhere('code', $t)->orWhere('email', 'like', "%{$t}%"));
        }

        return view('admin.resellers.index', ['resellers' => $q->paginate(30)->withQueryString()]);
    }

    public function dashboard()
    {
        $rows = Reseller::whereIn('status', ['approved', 'active', 'suspended'])->get()->map(function ($r) {
            $orders = Order::where('reseller_id', $r->id)->whereIn('status', ['fulfilled', 'partially_refunded']);
            $commission = (int) $r->commissions()->sum('amount');
            $taxable = (int) (clone $orders)->sum('taxable_amount');

            return ['reseller' => $r, 'customers' => $r->assignments()->count(),
                'trials' => \App\Models\Subscription::whereIn('business_account_id', $r->assignments()->pluck('business_account_id'))->where('is_trial', true)->count(),
                'paid' => (clone $orders)->distinct()->count('business_account_id'), 'sales' => (int) (clone $orders)->sum('total_amount'),
                'taxable' => $taxable, 'renewals' => (int) \App\Models\OrderItem::where('item_type', 'subscription_renewal')->whereIn('order_id', (clone $orders)->select('id'))->sum('total_amount'),
                'commission' => $commission, 'profit_estimate' => $taxable - $commission];
        });

        return view('admin.resellers.dashboard', compact('rows'));
    }

    public function show(Reseller $reseller, CommissionService $commissions, WalletService $wallet)
    {
        return view('admin.resellers.show', [
            'r' => $reseller->load('users', 'payoutProfile', 'pricingProfile', 'billingProfiles'),
            'customers' => $reseller->customers()->with('owner')->get(), 'summary' => $commissions->summary($reseller),
            'wallet' => $wallet->balance($reseller), 'profiles' => ResellerPricingProfile::where('is_active', true)->get(),
            'rules' => \App\Models\ResellerCommissionRule::where('reseller_id', $reseller->id)->get(),
        ]);
    }

    public function approve(Request $request, Reseller $reseller)
    {
        $this->service->approve($reseller, $request->user('admin'));

        return back()->with('status', 'Reseller approved. Code '.$reseller->fresh()->code.' issued.');
    }

    public function status(Request $request, Reseller $reseller)
    {
        $data = $request->validate(['status' => 'required|in:pending_verification,pending_approval,active,suspended,rejected,terminated', 'reason' => 'required|string|max:500']);
        $this->service->setStatus($reseller, $data['status'], $data['reason']);

        return back()->with('status', 'Reseller status updated. Customer accounts are unaffected.');
    }

    /** Commercial model is Admin-only. Wallet (Model B) must be enabled explicitly per reseller. */
    public function commercial(Request $request, Reseller $reseller, AuditLogger $audit)
    {
        $data = $request->validate([
            'commission_enabled' => 'boolean', 'wallet_enabled' => 'boolean', 'renewal_commission_enabled' => 'boolean',
            'reseller_pricing_profile_id' => 'nullable|exists:reseller_pricing_profiles,id', 'wallet_legal_approval' => 'nullable|accepted',
        ]);
        if (! empty($data['wallet_enabled']) && ! $reseller->wallet_enabled && empty($data['wallet_legal_approval'])) {
            return back()->withErrors(['wallet_enabled' => 'Confirm that business, tax and legal approval for the prepaid wallet model has been obtained.']);
        }
        unset($data['wallet_legal_approval']);
        $before = $reseller->only(array_keys($data));
        $reseller->forceFill($data)->save();
        $audit->log('reseller.commercial_updated', $reseller, $before, $data);

        return back()->with('status', 'Commercial settings saved.');
    }

    public function verifyPayoutProfile(Reseller $reseller, AuditLogger $audit)
    {
        abort_unless($reseller->payoutProfile, 404);
        $reseller->payoutProfile->update(['verified' => true]);
        $audit->log('reseller.payout_profile_verified', $reseller);

        return back()->with('status', 'Payout details marked as verified.');
    }
}
