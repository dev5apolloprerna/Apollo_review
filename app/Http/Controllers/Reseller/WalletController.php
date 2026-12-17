<?php

namespace App\Http\Controllers\Reseller;

use App\Exports\SheetsExport;
use App\Http\Controllers\Controller;
use App\Models\AiAllowancePackage;
use App\Models\BusinessAccount;
use App\Models\Order;
use App\Models\PhysicalProduct;
use App\Models\ResellerPlanPrice;
use App\Models\SubscriptionPlan;
use App\Services\Billing\CheckoutService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use App\Services\Reseller\WalletPurchaseService;
use App\Services\Reseller\WalletService;
use App\Services\Subscription\EntitlementService;
use App\Services\Tax\TaxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;

class WalletController extends Controller
{
    public function index(WalletService $wallet)
    {
        $r = current_reseller();

        return view('reseller.wallet', ['balance' => $wallet->balance($r), 'transactions' => $r->walletTransactions()->latest('id')->paginate(30),
            'min' => (int) setting('wallet.min_topup', 100000), 'lowAlert' => (int) setting('wallet.low_balance_alert', 200000)]);
    }

    public function topup(Request $request, CheckoutService $checkout)
    {
        $r = current_reseller();
        $data = $request->validate(['amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'], 'accept' => 'accepted']);
        $billing = $r->billingProfiles()->where('is_default', true)->first() ?? $r->billingProfiles()->first();
        if (! $billing) {
            return redirect()->route('reseller.profile')->withErrors(['billing' => 'Add your billing details first.']);
        }
        $order = $checkout->build([['type' => 'wallet_topup', 'amount' => $data['amount']]], TaxService::billingSnapshot($billing), null,
            ['business_account_id' => null, 'reseller' => $r, 'purchaser' => 'reseller', 'channel' => 'reseller_wallet', 'payment_method' => 'gateway']);

        return redirect()->route('reseller.wallet.pay', $order);
    }

    private function ownOrder(Order $order): void
    {
        abort_unless($order->reseller_id === current_reseller()->id && $order->purchaser_type === 'reseller', 404);
    }

    public function pay(Order $order, PaymentService $payments)
    {
        $this->ownOrder($order);
        try {
            $checkout = $payments->startGatewayCheckout($order);
        } catch (PaymentException $e) {
            return redirect()->route('reseller.wallet')->withErrors(['payment' => $e->getMessage()]);
        }

        return view('reseller.pay', ['order' => $order, 'checkout' => $checkout, 'callback' => route('reseller.wallet.callback', $order), 'user' => auth('reseller')->user()]);
    }

    public function callback(Request $request, Order $order, PaymentService $payments)
    {
        $this->ownOrder($order);
        $d = $request->validate(['razorpay_payment_id' => 'required', 'razorpay_order_id' => 'required', 'razorpay_signature' => 'required']);
        $ok = $payments->handleCheckoutCallback($order, $d['razorpay_payment_id'], $d['razorpay_order_id'], $d['razorpay_signature']);

        return redirect()->route('reseller.wallet')->with('status', $ok ? 'Wallet funded.' : 'Payment is being confirmed; your balance will update shortly.');
    }

    public function statement()
    {
        $rows = current_reseller()->walletTransactions()->orderBy('id')->get()->map(fn ($t) => [
            'Txn date' => $t->created_at->format('Y-m-d H:i'), 'Type' => $t->type, 'Direction' => $t->direction,
            'Amount' => ($t->direction === 'debit' ? -1 : 1) * $t->amount / 100, 'Balance after' => $t->balance_after / 100, 'Reason' => $t->reason,
        ])->all();

        return Excel::download(new SheetsExport(['Wallet statement' => $rows], ['Reseller' => current_reseller()->code, 'Exported at' => now()->toDateTimeString()]), 'wallet-statement.xlsx');
    }

    public function purchaseForm(int $account, EntitlementService $e)
    {
        abort_unless(current_reseller()->ownsCustomer($account), 404);
        $acc = BusinessAccount::findOrFail($account);
        $r = current_reseller();
        $prices = ResellerPlanPrice::where('reseller_pricing_profile_id', $r->reseller_pricing_profile_id)->where('effective_from', '<=', now())
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', now()))->get();

        return view('reseller.purchase', [
            'account' => $acc, 'campaigns' => $acc->campaigns->each(fn ($c) => $c->setAttribute('subscription', $e->latestFor($c))),
            'prices' => $prices, 'plans' => SubscriptionPlan::whereIn('id', $prices->where('item_type', 'plan')->pluck('item_id'))->where('reseller_eligible', true)->get(),
            'whatsappPackages' => \App\Models\WhatsappPackage::onSale()->where('reseller_eligible', true)->whereIn('id', $prices->where('item_type', 'whatsapp_package')->pluck('item_id'))->get(),
            'packages' => AiAllowancePackage::whereIn('id', $prices->where('item_type', 'ai_package')->pluck('item_id'))->get(),
            'balance' => app(WalletService::class)->balance($r),
        ]);
    }

    public function purchase(Request $request, int $account, WalletPurchaseService $service)
    {
        abort_unless(current_reseller()->ownsCustomer($account), 404);
        $data = $request->validate(['type' => 'required|in:plan,ai_package,whatsapp_package', 'item_id' => 'required|integer',
            'campaign_id' => 'exclude_if:type,whatsapp_package|required|integer', 'confirm' => 'accepted', 'form_token' => 'required|string|max:40']);
        // The wallet is charged at once, so the same form must never be processed twice (double click, page refresh).
        $once = 'wallet-purchase:'.current_reseller()->id.':'.$data['form_token'];
        if (! Cache::add($once, true, now()->addDay())) {
            return redirect()->route('reseller.customers.show', $account)->with('warning', 'This purchase was already submitted. Please check the orders below.');
        }
        $cart = match ($data['type']) {
            'plan' => [['type' => 'plan', 'plan_id' => $data['item_id'], 'campaign_id' => $data['campaign_id']]],
            'ai_package' => [['type' => 'ai_package', 'package_id' => $data['item_id'], 'campaign_id' => $data['campaign_id']]],
            'whatsapp_package' => [['type' => 'whatsapp_package', 'whatsapp_package_id' => $data['item_id']]],
        };
        try {
            $order = $service->purchase(current_reseller(), BusinessAccount::findOrFail($account), $cart);
        } catch (\Throwable $e) {
            Cache::forget($once); // nothing was charged: the same form may be corrected and sent again
            throw $e;
        }

        return redirect()->route('reseller.customers.show', $account)->with('status', 'Purchase complete ('.$order->number.'). The customer\'s entitlement is active.');
    }
}
