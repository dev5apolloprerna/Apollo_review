<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\RefundService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $q = Invoice::where('business_account_id', current_business()->id)->with(['order.items.campaign', 'order.payments', 'creditNotes'])->latest('issued_at');
        if ($request->filled('fy')) {
            $q->where('financial_year', $request->query('fy'));
        }
        if ($request->filled('from')) {
            $q->whereDate('issued_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('issued_at', '<=', $request->date('to'));
        }
        if ($request->filled('type')) {
            $q->whereHas('order.items', fn ($i) => $i->where('item_type', $request->query('type')));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        return view('customer.billing.index', [
            'invoices' => $q->paginate(20)->withQueryString(),
            'years' => Invoice::where('business_account_id', current_business()->id)->distinct()->pluck('financial_year'),
        ]);
    }

    public function payments()
    {
        return view('customer.billing.payments', ['payments' => Payment::whereHas('order', fn ($q) => $q->where('business_account_id', current_business()->id)->where('purchaser_type', 'customer'))->with('order')->latest()->paginate(25)]);
    }

    public function invoice(Invoice $invoice)
    {
        $this->own($invoice);

        return view('pdf.invoice', ['invoice' => $invoice->load('items'), 'words' => \App\Support\AmountInWords::inr($invoice->total_amount + $invoice->round_off), 'title' => 'Tax Invoice', 'screen' => true]);
    }

    public function invoicePdf(Invoice $invoice, InvoiceService $service)
    {
        $this->own($invoice);

        return response($service->pdf($invoice), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename='.str_replace('/', '-', $invoice->number).'.pdf']);
    }

    public function creditNotePdf(CreditNote $creditNote, RefundService $service)
    {
        abort_unless($creditNote->invoice->business_account_id === current_business()->id, 404);

        return response($service->creditNotePdf($creditNote), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename='.str_replace('/', '-', $creditNote->number).'.pdf']);
    }

    /** Payment receipt (acknowledgement of money received — distinct from the tax invoice). */
    public function receipt(Payment $payment)
    {
        abort_unless($payment->order && $payment->order->business_account_id === current_business()->id && $payment->order->purchaser_type === 'customer' && $payment->status !== 'failed', 404);

        return view('customer.billing.receipt', ['payment' => $payment->load('order.invoice')]);
    }
}
