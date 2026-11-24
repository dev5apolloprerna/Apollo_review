<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditNote;
use App\Models\GatewaySettlement;
use App\Models\GatewaySettlementItem;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\AuditLogger;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\RefundService;
use App\Services\Finance\FinanceReportService;
use App\Services\Finance\SettlementImportService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FinanceController extends Controller
{
    public function dashboard(Request $request, FinanceReportService $finance)
    {
        return view('admin.finance.dashboard', ['d' => $finance->dashboard($request->only('from', 'to', 'fy')), 'filters' => $request->only('from', 'to', 'fy')]);
    }

    public function orders(Request $request)
    {
        $q = Order::with('businessAccount', 'reseller', 'invoice')->latest();
        foreach (['status', 'channel'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }
        if ($s = $request->query('q')) {
            $q->where('number', 'like', "%{$s}%");
        }

        return view('admin.finance.orders', ['orders' => $q->paginate(40)->withQueryString()]);
    }

    public function order(Order $order)
    {
        return view('admin.finance.order', ['order' => $order->load('items', 'payments', 'invoice.creditNotes', 'refunds', 'businessAccount', 'reseller', 'physicalOrder')]);
    }

    public function payments(Request $request)
    {
        $q = Payment::with('order')->latest();
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('admin.finance.payments', ['payments' => $q->paginate(40)->withQueryString()]);
    }

    public function invoices(Request $request, FinanceReportService $finance)
    {
        $q = $finance->invoiceQuery($request->only('from', 'to', 'fy', 'b2b', 'state', 'status', 'gstin', 'customer_id', 'reseller_id') + ['from' => $request->query('from', now()->subYear()->toDateString())])->latest('issued_at');

        return view('admin.finance.invoices', ['invoices' => $q->paginate(40)->withQueryString()]);
    }

    public function invoicePdf(Invoice $invoice, InvoiceService $service)
    {
        return response($service->pdf($invoice), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename='.str_replace('/', '-', $invoice->number).'.pdf']);
    }

    /** Bulk invoice ZIP for the CA. */
    public function bulkZip(Request $request, FinanceReportService $finance, InvoiceService $service)
    {
        $invoices = $finance->invoiceQuery($request->only('from', 'to', 'fy', 'b2b', 'state'))->limit(2000)->get();
        $tmp = tempnam(sys_get_temp_dir(), 'inv').'.zip';
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::CREATE);
        foreach ($invoices as $i) {
            $zip->addFromString(str_replace('/', '-', $i->number).'.pdf', $service->pdf($i));
        }
        $zip->close();
        app(AuditLogger::class)->log('invoices.bulk_zip', null, null, ['count' => $invoices->count(), 'filters' => $request->only('from', 'to', 'fy')]);

        return response()->download($tmp, 'invoices-'.now()->format('Ymd-His').'.zip')->deleteFileAfterSend();
    }

    public function creditNotes()
    {
        return view('admin.finance.credit-notes', ['notes' => CreditNote::with('invoice')->latest('issued_at')->paginate(40)]);
    }

    public function creditNotePdf(CreditNote $creditNote, RefundService $service)
    {
        return response($service->creditNotePdf($creditNote), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename='.str_replace('/', '-', $creditNote->number).'.pdf']);
    }

    public function refunds()
    {
        return view('admin.finance.refunds', ['refunds' => Refund::with('order')->latest()->paginate(40)]);
    }

    public function requestRefund(Request $request, Order $order, RefundService $service)
    {
        $data = $request->validate(['items' => 'required|array', 'items.*' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'], 'reason' => 'required|string|max:500', 'revoke_entitlement' => 'boolean']);
        $amounts = collect($data['items'])->filter()->map(fn ($v) => Money::fromRupees($v))->filter(fn ($v) => $v > 0)->all();
        if (! $amounts) {
            throw ValidationException::withMessages(['items' => 'Enter an amount for at least one line.']);
        }
        $service->request($order, $amounts, $data['reason'], $request->user('admin'), $request->boolean('revoke_entitlement', true));

        return back()->with('status', 'Refund requested. An authorised admin must approve it.');
    }

    public function approveRefund(Request $request, Refund $refund, RefundService $service)
    {
        if ($refund->requested_by_admin === $request->user('admin')->id && ! $request->user('admin')->role->is_super) {
            return back()->withErrors(['refund' => 'A different administrator must approve this refund (maker-checker).']);
        }
        try {
            $service->approveAndProcess($refund, $request->user('admin'));
        } catch (\Throwable $e) {
            return back()->withErrors(['refund' => $e->getMessage()]);
        }

        return back()->with('status', 'Refund approved and submitted to the gateway.');
    }

    public function rejectRefund(Request $request, Refund $refund, AuditLogger $audit)
    {
        abort_unless($refund->status === 'requested', 422);
        $refund->update(['status' => 'rejected']);
        $audit->log('refund.rejected', $refund, null, null, $request->input('reason'));

        return back()->with('status', 'Refund rejected.');
    }

    public function settlements()
    {
        return view('admin.finance.settlements', ['settlements' => GatewaySettlement::withCount('items')->latest('settlement_date')->paginate(30)]);
    }

    public function settlement(GatewaySettlement $settlement)
    {
        return view('admin.finance.settlement', ['s' => $settlement->load('items.payment.order')]);
    }

    public function importSettlements(Request $request, SettlementImportService $service)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:10240']);
        $stats = $service->importCsv($request->file('file')->getRealPath());
        app(AuditLogger::class)->log('settlements.imported', null, null, $stats);

        return back()->with('status', "Imported {$stats['rows']} rows: {$stats['matched']} matched, {$stats['discrepancies']} discrepancies.");
    }

    public function resolveItem(Request $request, GatewaySettlementItem $item, AuditLogger $audit)
    {
        $data = $request->validate(['note' => 'required|string|max:500']);
        $item->update(['matched' => true, 'discrepancy' => trim(($item->discrepancy ?? '').' | Resolved: '.$data['note'])]);
        $s = $item->settlement;
        $s->update(['status' => $s->items()->where('matched', false)->exists() ? 'partially_reconciled' : 'reconciled']);
        $audit->log('settlement.item_resolved', $s, null, ['item' => $item->id], $data['note']);

        return back()->with('status', 'Marked as reconciled with audit note.');
    }
}
