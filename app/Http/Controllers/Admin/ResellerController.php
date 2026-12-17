<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAllowancePackage;
use App\Models\Order;
use App\Models\PhysicalProduct;
use App\Models\Reseller;
use App\Models\ResellerPricingProfile;
use App\Models\SubscriptionPlan;
use App\Services\AuditLogger;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\ResellerService;
use App\Services\Reseller\WalletService;
use App\Support\Gstin;
use App\Support\Mobile;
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
            $q->where(fn ($w) => $w->where('company_name', 'like', "%{$t}%")->orWhere('code', $t)->orWhere('email', 'like', "%{$t}%")->orWhere('mobile', $t));
        }

        return view('admin.resellers.index', ['resellers' => $q->paginate(30)->withQueryString()]);
    }

    /** Products a reseller discount can be set on. */
    private function products(): array
    {
        return [
            'plan' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'regular_price', 'offer_price']),
            'ai_package' => AiAllowancePackage::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'price']),
            'whatsapp_package' => \App\Models\WhatsappPackage::onSale()->get(['id', 'name', 'price']),
            'physical_product' => PhysicalProduct::where('is_available', true)->get(['id', 'name', 'regular_price', 'offer_price']),
        ];
    }

    public function create()
    {
        return view('admin.resellers.create', [
            'states' => Gstin::STATES, 'profiles' => ResellerPricingProfile::where('is_active', true)->get(),
            'products' => $this->products(), 'discounts' => collect(),
        ]);
    }

    /** Admin is the ONLY place a reseller can be created. Login ID + temporary password are emailed to the reseller. */
    public function store(Request $request)
    {
        $request->merge(['mobile' => Mobile::normalize($request->input('mobile')), 'email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'contact_name' => 'required|string|max:120', 'company_name' => 'required|string|max:160',
            'business_type' => 'required|string|max:60',
            'email' => (app()->isProduction() ? 'required|email:rfc,dns' : 'required|email:rfc').'|max:190|unique:reseller_users,email|unique:resellers,email',
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:resellers,mobile'], 'website' => 'nullable|url|max:190',
            'address' => 'required|string|max:255', 'city' => 'required|string|max:100', 'state_code' => 'required|in:'.implode(',', array_keys(Gstin::STATES)),
            'pin_code' => ['required', 'regex:/^\d{6}$/'], 'gst_registered' => 'boolean',
            'gstin' => ['nullable', 'required_if:gst_registered,1', fn ($a, $v, $fail) => $v && ! Gstin::isValid($v, $request->state_code) ? $fail('Enter a valid GSTIN for the selected state.') : null],
            'pan' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'], 'expected_volume' => 'nullable|string|max:60',
            'commission_enabled' => 'boolean', 'renewal_commission_enabled' => 'boolean',
            'reseller_pricing_profile_id' => 'nullable|exists:reseller_pricing_profiles,id',
            'discounts' => 'nullable|array',
        ], ['mobile.unique' => 'Another reseller already uses this mobile number.', 'email.unique' => 'A reseller with this email already exists.']);
        $data['state'] = Gstin::STATES[$data['state_code']];
        $data['gstin'] = ! empty($data['gstin']) ? strtoupper($data['gstin']) : null;
        $data['commission_enabled'] = $request->boolean('commission_enabled', true);
        $data['renewal_commission_enabled'] = $request->boolean('renewal_commission_enabled', true);

        $reseller = $this->service->createByAdmin($data, (array) $request->input('discounts', []), $request->user('admin'));
        $sent = (bool) $reseller->users()->first()?->credentials_sent_at;

        return redirect()->route('admin.resellers.show', $reseller)->with('status', $sent
            ? "Reseller created (code {$reseller->code}). Login ID and a temporary password have been emailed to {$reseller->email}."
            : "Reseller created (code {$reseller->code}), but the login email could not be sent. Check mail settings, then use “Reset & email new login”.");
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
            'products' => $this->products(),
            'discounts' => $reseller->productDiscounts()->get()->keyBy(fn ($d) => $d->product_type.':'.$d->product_id),
        ]);
    }

    /** Edit the product-wise discounts agreed with the reseller. Earned commission keeps its original rate. */
    public function discounts(Request $request, Reseller $reseller)
    {
        $request->validate(['discounts' => 'nullable|array']);
        $this->service->saveDiscounts($reseller, (array) $request->input('discounts', []), $request->user('admin'));

        return back()->with('status', 'Product-wise discounts saved. They apply to new sales from now on.');
    }

    /** Re-issue login: generates a NEW temporary password and emails it. */
    public function resendCredentials(Request $request, Reseller $reseller)
    {
        $sent = $this->service->resetCredentials($reseller, $request->user('admin'));

        return $sent ? back()->with('status', 'A new temporary password has been emailed to '.$reseller->users()->first()?->email.'.')
            : back()->withErrors(['email' => 'The email could not be sent — check mail settings and try again.']);
    }

    /** Kept for legacy applications created before self-signup was removed. */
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
