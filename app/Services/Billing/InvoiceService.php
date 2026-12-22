<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\DocumentNotification;
use App\Services\Tax\TaxService;
use App\Support\AmountInWords;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Issues one invoice per paid order (unique order_id enforces "no duplicates").
 * Amounts, tax, supplier and recipient are copied as immutable snapshots.
 * Complimentary grants never reach this service, so they never create invoices or revenue.
 *
 * GST optional: when "Charge GST on sales" is OFF the invoice is titled "Invoice" and shows no GST columns.
 * The choice is frozen in supplier_snapshot.gst_enabled, so older invoices keep their original layout.
 */
class InvoiceService
{
    public function __construct(private TaxService $tax, private DocumentSequence $sequence) {}

    /** "Tax Invoice" when GST was charged on this invoice, otherwise "Invoice". Old invoices (no flag) stay "Tax Invoice". */
    public static function title(Invoice $invoice): string
    {
        return ($invoice->supplier_snapshot['gst_enabled'] ?? true) ? 'Tax Invoice' : 'Invoice';
    }

    public function issueForOrder(Order $order, ?Payment $payment = null): Invoice
    {
        return DB::transaction(function () use ($order, $payment) {
            if ($existing = Invoice::where('order_id', $order->id)->first()) {
                return $existing;
            }
            $supplier = $this->tax->supplierSnapshot($order->paid_at ?? now());
            if (app()->isProduction() && empty($supplier['is_production_ready'])) {
                throw new \DomainException('Company tax profile is not marked production-ready; live invoices are blocked.');
            }
            // From 21 Dec 2026: the customer's GSTIN line is printed only when the customer gave a GST number
            // (taken from their saved billing details when the order was placed). Invoices issued before keep their old layout.
            $supplier['customer_gstin_only_if_given'] = true;
            $taxedItems = $order->items->where('item_type', '!=', 'wallet_topup');
            $seq = $this->sequence->next($supplier['invoice_prefix'] ?: 'AR', $order->paid_at ?? now());

            $validity = $order->items->filter(fn ($i) => $i->subscription_id)->map(function ($i) {
                $s = $i->subscription;

                return $s ? "{$i->campaign?->name}: valid until ".$s->expires_at?->format('d M Y') : null;
            })->filter()->implode('; ');

            $invoice = Invoice::create([
                'number' => $seq['number'], 'financial_year' => $seq['fy'], 'order_id' => $order->id,
                'business_account_id' => $order->purchaser_type === 'customer' ? $order->business_account_id : null,
                'reseller_id' => $order->purchaser_type === 'reseller' ? $order->reseller_id : null,
                'supplier_snapshot' => $supplier, 'recipient_snapshot' => $order->billing_snapshot, 'shipping_snapshot' => $order->shipping_snapshot,
                'place_of_supply' => $order->place_of_supply, 'is_interstate' => $order->is_interstate, 'is_b2b' => $order->is_b2b,
                'gross_amount' => $taxedItems->sum('gross_amount'), 'discount_amount' => $taxedItems->sum('discount_amount'),
                'taxable_amount' => $taxedItems->sum('taxable_amount'), 'cgst_amount' => $taxedItems->sum('cgst_amount'),
                'sgst_amount' => $taxedItems->sum('sgst_amount'), 'igst_amount' => $taxedItems->sum('igst_amount'),
                'total_amount' => $taxedItems->sum('total_amount'), 'shipping_amount' => $order->shipping_amount, 'round_off' => 0,
                'status' => 'issued', 'issued_at' => now(), 'subscription_validity' => $validity ?: null,
                'payment_snapshot' => ['status' => 'Paid', 'method' => $payment?->method ?? $order->payment_method, 'transaction_id' => $payment?->gateway_payment_id, 'order_number' => $order->number],
            ]);
            foreach ($taxedItems as $i) {
                $half = $order->is_interstate ? 0 : round($i->gst_rate / 2, 2);
                $invoice->items()->create([
                    'order_item_id' => $i->id, 'description' => $i->description, 'hsn_sac' => $i->hsn_sac, 'quantity' => $i->quantity,
                    'unit_price' => $i->unit_price, 'gst_rate' => $i->gst_rate, 'cgst_rate' => $half, 'sgst_rate' => $half,
                    'igst_rate' => $order->is_interstate ? $i->gst_rate : 0,
                ] + $i->only(['gross_amount', 'discount_amount', 'taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'total_amount']));
            }
            DB::afterCommit(fn () => dispatch(new \App\Jobs\RenderAndEmailInvoice($invoice->id)));

            return $invoice;
        });
    }

    public function pdf(Invoice $invoice): string
    {
        $disk = Storage::disk(config('apollo.documents_disk'));
        if ($invoice->pdf_path && $disk->exists($invoice->pdf_path)) {
            return $disk->get($invoice->pdf_path);
        }
        $content = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice->load('items'), 'words' => AmountInWords::inr($invoice->total_amount + $invoice->round_off),
            'title' => self::title($invoice),
        ])->setPaper('a4')->output();
        $path = 'invoices/'.$invoice->financial_year.'/'.str_replace('/', '-', $invoice->number).'.pdf';
        $disk->put($path, $content);
        $invoice->update(['pdf_path' => $path]);

        return $content;
    }

    public function email(Invoice $invoice): void
    {
        $this->pdf($invoice);
        $recipient = $invoice->business_account_id ? $invoice->businessAccount->owner : $invoice->reseller?->users()->first();
        $recipient?->notify(new DocumentNotification(self::title($invoice), $invoice->number, $invoice->fresh()->pdf_path));
        $invoice->update(['emailed_at' => now()]);
    }
}
