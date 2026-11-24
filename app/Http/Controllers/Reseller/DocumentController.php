<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\ReceiptVoucher;
use App\Models\ResellerMarketingMaterial;
use App\Services\Billing\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index()
    {
        $r = current_reseller();

        return view('reseller.documents', [
            // Only documents where the reseller is the invoice recipient (wholesale purchases) — not customers' invoices.
            'invoices' => Invoice::where('reseller_id', $r->id)->latest('issued_at')->paginate(20, ['*'], 'inv'),
            'receipts' => ReceiptVoucher::where('reseller_id', $r->id)->latest('issued_at')->paginate(20, ['*'], 'rv'),
            'payouts' => $r->payoutRequests()->latest()->get(),
        ]);
    }

    public function invoice(Invoice $invoice, InvoiceService $service)
    {
        abort_unless($invoice->reseller_id === current_reseller()->id, 404);

        return response($service->pdf($invoice), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename='.str_replace('/', '-', $invoice->number).'.pdf']);
    }

    public function receipt(ReceiptVoucher $voucher)
    {
        abort_unless($voucher->reseller_id === current_reseller()->id, 404);

        return Pdf::loadView('pdf.receipt-voucher', ['voucher' => $voucher, 'words' => \App\Support\AmountInWords::inr($voucher->amount)])->download(str_replace('/', '-', $voucher->number).'.pdf');
    }

    public function marketing()
    {
        return view('reseller.marketing', ['materials' => ResellerMarketingMaterial::where('is_published', true)->with('industry')->latest()->get(), 'reseller' => current_reseller()]);
    }

    public function download(ResellerMarketingMaterial $material)
    {
        abort_unless($material->is_published, 404);
        if ($material->template_body) {
            $body = str_replace(['{{referral_link}}', '{{reseller_code}}', '{{company}}'], [current_reseller()->referralUrl(), current_reseller()->code, current_reseller()->company_name], $material->template_body);

            return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Content-Disposition' => 'attachment; filename='.\Illuminate\Support\Str::slug($material->title).'.txt']);
        }
        if ($material->file_path) {
            return Storage::disk('public')->download($material->file_path);
        }

        return redirect()->away($material->url);
    }
}
