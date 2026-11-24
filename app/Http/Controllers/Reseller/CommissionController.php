<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerPayoutRequest;
use App\Services\Reseller\CommissionService;
use App\Services\Reseller\PayoutService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CommissionController extends Controller
{
    public function index(Request $request, CommissionService $service)
    {
        $q = ResellerCommissionTransaction::where('reseller_id', current_reseller()->id)->with('businessAccount', 'order')->latest();
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('reseller.commissions', ['entries' => $q->paginate(30)->withQueryString(), 'summary' => $service->summary(current_reseller())]);
    }

    /** Commission statement — explicitly NOT a GST tax invoice. */
    public function statement(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $entries = ResellerCommissionTransaction::where('reseller_id', current_reseller()->id)->whereBetween('created_at', [$from, $to])->with('order', 'businessAccount')->orderBy('created_at')->get();

        return Pdf::loadView('pdf.commission-statement', ['reseller' => current_reseller(), 'entries' => $entries, 'from' => $from, 'to' => $to])->download('commission-statement.pdf');
    }

    public function payouts(CommissionService $service)
    {
        $r = current_reseller();

        return view('reseller.payouts', ['payouts' => $r->payoutRequests()->latest()->paginate(20), 'available' => $service->availableBalance($r),
            'min' => \App\Models\Setting::int('reseller.min_payout', 50000), 'profile' => $r->payoutProfile]);
    }

    public function requestPayout(PayoutService $service)
    {
        $service->request(current_reseller());

        return back()->with('status', 'Payout requested. You will be notified once it is processed.');
    }

    public function payoutStatement(ResellerPayoutRequest $payout)
    {
        abort_unless($payout->reseller_id === current_reseller()->id, 404);

        return Pdf::loadView('pdf.payout-statement', ['payout' => $payout->load('commissions.order', 'reseller')])->download('payout-statement-'.$payout->id.'.pdf');
    }

    public function profile()
    {
        return view('reseller.payout-profile', ['profile' => current_reseller()->payoutProfile]);
    }

    public function saveProfile(Request $request)
    {
        $data = $request->validate([
            'account_holder' => 'required|string|max:120', 'bank_name' => 'required|string|max:120',
            'account_number' => ['required', 'regex:/^\d{9,18}$/'], 'ifsc' => ['required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'upi_id' => ['nullable', 'regex:/^[\w.\-]{2,256}@[a-zA-Z]{2,64}$/'],
        ]);
        // Any change requires fresh Admin verification before the next payout.
        current_reseller()->payoutProfile()->updateOrCreate([], $data + ['verified' => false]);

        return back()->with('status', 'Payout details saved. They will be verified before your next payout.');
    }
}
