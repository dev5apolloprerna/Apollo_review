<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\WhatsappPackage;
use App\Models\WhatsappPackagePurchase;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\PricingService;
use App\Services\Whatsapp\WhatsappCredits;
use Illuminate\Http\Request;

/**
 * Reseller buys WhatsApp message packages for one of its own customers. The messages belong to that customer's
 * business account. Payment uses the same Razorpay pages as subscriptions (CustomerPaymentController).
 */
class WhatsappPackageController extends Controller
{
    private function account(int $id): BusinessAccount
    {
        abort_unless(current_reseller()->ownsCustomer($id), 404);

        return BusinessAccount::findOrFail($id);
    }

    private function purchases(BusinessAccount $account)
    {
        return WhatsappPackagePurchase::where('business_account_id', $account->id)->visibleToReseller(current_reseller(), $account->reseller_access_allowed);
    }

    public function index(Request $request)
    {
        $customers = current_reseller()->customers()->with('owner')
            ->when(trim((string) $request->query('q')), fn ($q, $s) => $q->where('business_accounts.name', 'like', "%{$s}%"))
            ->orderBy('business_accounts.name')->paginate(25)->withQueryString();
        $customers->each(fn ($a) => $a->setAttribute('whatsapp', WhatsappCredits::sum($this->purchases($a)->running())));

        return view('reseller.whatsapp.index', compact('customers'));
    }

    public function show(int $account, PricingService $pricing)
    {
        $acc = $this->account($account);
        $r = current_reseller();

        return view('reseller.whatsapp.show', [
            'account' => $acc, 'summary' => WhatsappCredits::sum($this->purchases($acc)->running()),
            'purchases' => $this->purchases($acc)->with('order', 'payment')->latest('id')->paginate(20),
            'packages' => WhatsappPackage::onSale()->where('reseller_eligible', true)->get()
                ->each(fn ($p) => $p->setAttribute('net', $p->price - $pricing->resellerDiscount($r, 'whatsapp_package', $p->id, $p->price))),
            'billTo' => CustomerPaymentController::billingSnapshot($r),
        ]);
    }

    public function store(Request $request, int $account, CheckoutService $checkout)
    {
        $acc = $this->account($account);
        $data = $request->validate(['package_id' => 'required|integer', 'confirm' => 'accepted'], ['package_id.required' => 'Choose a package.', 'confirm.accepted' => 'Please confirm the purchase.']);
        $billing = CustomerPaymentController::billingSnapshot(current_reseller());
        if (empty($billing['legal_name']) || empty($billing['state_code'])) {
            return redirect()->route('reseller.profile')->withErrors(['billing' => 'Add your company name and address in Profile first (GST details are optional).']);
        }
        $order = $checkout->build([['type' => 'whatsapp_package', 'whatsapp_package_id' => $data['package_id']]], $billing, null,
            ['business_account_id' => $acc->id, 'reseller' => current_reseller(), 'purchaser' => 'reseller', 'channel' => 'reseller_referral', 'payment_method' => 'gateway', 'reseller_pays' => true]);

        return redirect()->route('reseller.customer-payments.pay', $order);
    }
}
