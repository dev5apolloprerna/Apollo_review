<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerPayoutRequest;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\PayoutService;
use App\Services\Reseller\WalletService;
use App\Support\Money;
use Illuminate\Http\Request;

class ResellerFinanceController extends Controller
{
    public function commissions(Request $request)
    {
        $q = ResellerCommissionTransaction::with('reseller', 'businessAccount', 'order')->latest();
        foreach (['status', 'entry_type', 'reseller_id'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }

        return view('admin.resellers.commissions', ['entries' => $q->paginate(40)->withQueryString(), 'resellers' => Reseller::orderBy('company_name')->get(['id', 'company_name'])]);
    }

    public function commissionAction(ResellerCommissionTransaction $commission, string $action, CommissionService $service)
    {
        try {
            $action === 'approve' ? $service->approve($commission) : $service->hold($commission);
        } catch (\DomainException $e) {
            return back()->withErrors(['commission' => $e->getMessage()]);
        }
        app(\App\Services\AuditLogger::class)->log('commission.'.$action, $commission);

        return back()->with('status', 'Commission updated.');
    }

    public function payouts(Request $request)
    {
        $q = ResellerPayoutRequest::with('reseller')->latest();
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('admin.resellers.payouts', ['payouts' => $q->paginate(30)->withQueryString()]);
    }

    public function payout(ResellerPayoutRequest $payout)
    {
        return view('admin.resellers.payout', ['payout' => $payout->load('reseller.payoutProfile', 'commissions.order')]);
    }

    public function transition(Request $request, ResellerPayoutRequest $payout, PayoutService $service)
    {
        $data = $request->validate(['to' => 'required|in:under_review,approved,processing,paid,failed,rejected,cancelled', 'payment_reference' => 'nullable|string|max:80', 'notes' => 'nullable|string|max:500']);
        try {
            $service->transition($payout, $data['to'], $request->user('admin'), $data['payment_reference'] ?? null, $data['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        return back()->with('status', 'Payout updated.');
    }

    public function wallets(WalletService $wallet)
    {
        $resellers = Reseller::where('wallet_enabled', true)->get()->map(fn ($r) => ['r' => $r, 'balance' => $wallet->balance($r), 'check' => $wallet->reconcile($r)]);

        return view('admin.resellers.wallets', compact('resellers'));
    }

    public function wallet(Reseller $reseller, WalletService $wallet)
    {
        return view('admin.resellers.wallet', ['r' => $reseller, 'balance' => $wallet->balance($reseller), 'tx' => $reseller->walletTransactions()->latest('id')->paginate(40)]);
    }

    public function adjust(Request $request, Reseller $reseller, WalletService $wallet)
    {
        $data = $request->validate(['direction' => 'required|in:credit,debit', 'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'], 'reason' => 'required|string|max:500', 'supporting_reference' => 'required|string|max:120']);
        try {
            $wallet->adminAdjust($reseller, $request->user('admin')->id, $data['direction'], Money::fromRupees($data['amount']), $data['reason'], $data['supporting_reference']);
        } catch (\App\Services\Reseller\InsufficientBalanceException $e) {
            return back()->withErrors(['amount' => 'A debit cannot make the balance negative.']);
        }

        return back()->with('status', 'Wallet adjusted and audit-logged.');
    }
}
