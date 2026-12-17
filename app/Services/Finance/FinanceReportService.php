<?php

namespace App\Services\Finance;

use App\Models\AiUsageLog;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerPayoutRequest;
use App\Models\ResellerWalletTransaction;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\Subscription;
use App\Support\Gstin;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Reporting for Apollo's CA. Distinguishes cash collections, taxable sales, GST liabilities, settlements,
 * deferred vs recognised revenue, commission and wallet liabilities. Wallet top-ups are NOT sales.
 * Figures are management estimates, not audited accounts.
 */
class FinanceReportService
{
    public function range(array $f): array
    {
        $from = isset($f['from']) ? CarbonImmutable::parse($f['from'])->startOfDay() : now()->startOfMonth()->toImmutable();
        $to = isset($f['to']) ? CarbonImmutable::parse($f['to'])->endOfDay() : now()->endOfDay()->toImmutable();
        if (! empty($f['fy'])) {
            [$from, $to] = array_map(fn ($d) => CarbonImmutable::instance($d), \App\Support\FinancialYear::bounds($f['fy']));
        }

        return [$from, $to];
    }

    public function dashboard(array $f): array
    {
        [$from, $to] = $this->range($f);
        $inv = Invoice::whereBetween('issued_at', [$from, $to]);
        $items = InvoiceItem::whereHas('invoice', fn ($q) => $q->whereBetween('issued_at', [$from, $to]))->join('order_items', 'order_items.id', '=', 'invoice_items.order_item_id');
        $byType = (clone $items)->groupBy('order_items.item_type')->selectRaw('order_items.item_type, SUM(invoice_items.total_amount) total, SUM(invoice_items.taxable_amount) taxable')->get()->keyBy('item_type');
        $payments = Payment::where('status', '!=', 'failed')->whereBetween('captured_at', [$from, $to]);
        $topups = ResellerWalletTransaction::where('type', 'topup')->whereBetween('created_at', [$from, $to])->sum('amount');
        $refunds = Refund::where('status', 'processed')->whereBetween('processed_at', [$from, $to])->sum('amount');
        $cn = CreditNote::whereBetween('issued_at', [$from, $to]);
        $output = (int) (clone $inv)->sum(DB::raw('cgst_amount+sgst_amount+igst_amount')) - (int) (clone $cn)->sum(DB::raw('cgst_amount+sgst_amount+igst_amount'));
        $itc = (int) Expense::where('itc_eligible', true)->where('itc_status', '!=', 'ineligible')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->sum(DB::raw('cgst_amount+sgst_amount+igst_amount'));
        $gatewayFees = (int) (clone $payments)->sum('gateway_fee');
        $gatewayTax = (int) (clone $payments)->sum('gateway_fee_tax');
        $aiInr = (float) AiUsageLog::whereBetween('created_at', [$from, $to])->sum(DB::raw('COALESCE(actual_cost_inr, estimated_cost_inr)'));
        $commission = (int) ResellerCommissionTransaction::whereBetween('created_at', [$from, $to])->sum('amount');
        $expenses = Expense::whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->with('category')->get();
        $expByCat = $expenses->groupBy(fn ($e) => $e->category->code)->map->sum('taxable_amount');
        $shippingCost = (int) Shipment::whereBetween('dispatched_on', [$from->toDateString(), $to->toDateString()])->sum('shipping_cost');
        $taxable = (int) (clone $inv)->sum('taxable_amount') - (int) (clone $cn)->sum('taxable_amount');
        $variable = $gatewayFees + (int) round($aiInr * 100) + $commission + $shippingCost
            + (int) $expByCat->only(['manufacturing', 'printing', 'packaging', 'courier'])->sum();
        $fixed = (int) $expenses->filter(fn ($e) => $e->category->is_fixed)->sum('taxable_amount');

        return [
            'from' => $from, 'to' => $to,
            'gross_collections' => (int) (clone $payments)->sum('amount') + 0,
            'wallet_funding' => (int) $topups,
            'direct_sales' => (int) Invoice::whereBetween('issued_at', [$from, $to])->whereHas('order', fn ($q) => $q->where('channel', 'direct'))->sum('total_amount'),
            'reseller_associated_sales' => (int) Invoice::whereBetween('issued_at', [$from, $to])->whereHas('order', fn ($q) => $q->where('channel', 'reseller_referral'))->sum('total_amount'),
            'wholesale_sales' => (int) Invoice::whereBetween('issued_at', [$from, $to])->whereHas('order', fn ($q) => $q->where('channel', 'reseller_wallet'))->sum('total_amount'),
            'subscription_sales' => (int) $byType->only(['subscription_new', 'subscription_renewal', 'extension'])->sum('total'),
            'additional_qr_sales' => (int) ($byType['additional_qr']->total ?? 0),
            'ai_sales' => (int) ($byType['ai_package']->total ?? 0),
            'whatsapp_sales' => (int) ($byType['whatsapp_package']->total ?? 0),
            'physical_sales' => (int) ($byType['acrylic_stand']->total ?? 0) + (int) ($byType['shipping']->total ?? 0),
            'taxable_sales' => $taxable,
            'cgst' => (int) (clone $inv)->sum('cgst_amount') - (int) (clone $cn)->sum('cgst_amount'),
            'sgst' => (int) (clone $inv)->sum('sgst_amount') - (int) (clone $cn)->sum('sgst_amount'),
            'igst' => (int) (clone $inv)->sum('igst_amount') - (int) (clone $cn)->sum('igst_amount'),
            'output_gst' => $output,
            'discounts' => (int) (clone $inv)->sum('discount_amount'),
            'refunds' => (int) $refunds,
            'credit_notes' => (int) (clone $cn)->sum('total_amount'),
            'gateway_fees' => $gatewayFees,
            'gateway_fee_gst' => $gatewayTax,
            'settled' => (int) DB::table('gateway_settlements')->whereBetween('settlement_date', [$from->toDateString(), $to->toDateString()])->sum('amount'),
            'pending_settlement' => (int) Payment::where('status', 'captured')->whereNotIn('id', DB::table('gateway_settlement_items')->whereNotNull('payment_id')->select('payment_id'))->sum('amount'),
            'eligible_itc' => $itc + $gatewayTax,
            'net_gst_estimate' => $output - $itc - $gatewayTax,
            'ai_expense' => (int) round($aiInr * 100),
            'manufacturing_expense' => (int) ($expByCat['manufacturing'] ?? 0) + (int) ($expByCat['printing'] ?? 0) + (int) ($expByCat['packaging'] ?? 0),
            'shipping_expense' => $shippingCost + (int) ($expByCat['courier'] ?? 0),
            'commission_expense' => $commission,
            'pending_payouts' => (int) ResellerPayoutRequest::whereIn('status', ['requested', 'under_review', 'approved', 'processing'])->sum('net_amount'),
            'commission_liability' => (int) ResellerCommissionTransaction::whereIn('status', ['pending', 'on_hold', 'approved', 'available', 'payout_requested', 'processing'])->sum('amount'),
            'wallet_liability' => $this->walletLiability(),
            'other_expenses' => (int) $expenses->sum('taxable_amount'),
            'deferred_revenue' => $this->deferredRevenue($to),
            'estimated_contribution' => $taxable - $variable,
            'estimated_operating_surplus' => $taxable - $variable - $fixed,
        ];
    }

    public function walletLiability(): int
    {
        return (int) DB::table('reseller_wallet_transactions as w')
            ->whereRaw('w.id = (select max(id) from reseller_wallet_transactions w2 where w2.reseller_id = w.reseller_id and w2.status = \'confirmed\')')
            ->sum('balance_after');
    }

    /** Straight-line recognition of paid subscription terms: unexpired share of taxable value is deferred. */
    public function deferredRevenue(\DateTimeInterface $asOf): int
    {
        $total = 0;
        $rate = (string) app(\App\Services\Tax\TaxService::class)->category('saas', $asOf)->gst_rate;
        $gst = new \App\Support\Gst\GstCalculator;
        Subscription::where('is_trial', false)->where('source', '!=', 'complimentary')->where('expires_at', '>', $asOf)->whereNotNull('starts_at')
            ->get()->each(function ($s) use ($asOf, &$total, $rate, $gst) {
                $price = (int) $s->snapshot('price_paid', 0);
                $taxable = $gst->taxableFromInclusive($price, $rate);
                $termDays = max(1, $s->starts_at->diffInDays($s->expires_at));
                $left = max(0, min($termDays, (int) CarbonImmutable::instance($asOf)->diffInDays($s->expires_at)));
                $total += Money::divRound($taxable * $left, $termDays);
            });

        return $total;
    }

    /** Line-level sales register (one row per invoice line; invoice totals are NOT repeated per line). */
    public function salesRegisterLines(array $f)
    {
        return $this->invoiceQuery($f)->with(['items', 'order.payments', 'order.reseller', 'order.refunds'])->orderBy('issued_at')->get()
            ->flatMap(fn (Invoice $i) => $i->items->map(fn ($it) => [
                'Invoice number' => $i->number, 'Invoice date' => $i->issued_at->format('Y-m-d'), 'Financial year' => $i->financial_year,
                'Customer name' => $i->recipient_snapshot['legal_name'] ?? '', 'Customer account ID' => $i->business_account_id,
                'Reseller ID' => $i->order->reseller?->code, 'Reseller name' => $i->order->reseller?->company_name, 'Sales channel' => $i->order->channel,
                'Customer GSTIN' => $i->recipient_snapshot['gstin'] ?? '', 'Registration status' => $i->is_b2b ? 'Registered' : 'Unregistered',
                'State' => $i->recipient_snapshot['state'] ?? '', 'State code' => $i->recipient_snapshot['state_code'] ?? '',
                'Place of supply' => $i->place_of_supply.'-'.(Gstin::STATES[$i->place_of_supply] ?? ''), 'B2B/B2C' => $i->is_b2b ? 'B2B' : 'B2C',
                'Product/service' => $it->description, 'HSN/SAC' => $it->hsn_sac, 'Quantity' => $it->quantity,
                'Unit price' => $it->unit_price / 100, 'Gross value' => $it->gross_amount / 100, 'Discount' => $it->discount_amount / 100,
                'Taxable amount' => $it->taxable_amount / 100, 'GST rate' => (float) $it->gst_rate,
                'CGST rate' => (float) $it->cgst_rate, 'CGST amount' => $it->cgst_amount / 100, 'SGST/UTGST rate' => (float) $it->sgst_rate,
                'SGST/UTGST amount' => $it->sgst_amount / 100, 'IGST rate' => (float) $it->igst_rate, 'IGST amount' => $it->igst_amount / 100,
                'Line total' => $it->total_amount / 100, 'Invoice status' => $i->status,
            ]));
    }

    /** Invoice-level register with payment, settlement and refund columns. */
    public function salesRegisterInvoices(array $f)
    {
        return $this->invoiceQuery($f)->with(['order.payments', 'order.reseller', 'creditNotes'])->orderBy('issued_at')->get()->map(function (Invoice $i) {
            $p = $i->order->payments->firstWhere('status', '!=', 'failed');
            $si = $p ? DB::table('gateway_settlement_items')->join('gateway_settlements', 'gateway_settlements.id', '=', 'gateway_settlement_items.gateway_settlement_id')->where('payment_id', $p->id)->select('gateway_settlements.*')->first() : null;
            $r = $i->recipient_snapshot;

            return [
                'Invoice number' => $i->number, 'Invoice date' => $i->issued_at->format('Y-m-d'), 'Financial year' => $i->financial_year,
                'Customer name' => $r['legal_name'] ?? '', 'Customer account ID' => $i->business_account_id, 'Reseller ID' => $i->order->reseller?->code,
                'Reseller name' => $i->order->reseller?->company_name, 'Sales channel' => $i->order->channel, 'Customer GSTIN' => $r['gstin'] ?? '',
                'Registration status' => $i->is_b2b ? 'Registered' : 'Unregistered',
                'Billing address' => trim(($r['address'] ?? '').', '.($r['city'] ?? '').' '.($r['pin_code'] ?? '')), 'State' => $r['state'] ?? '',
                'State code' => $r['state_code'] ?? '', 'Place of supply' => $i->place_of_supply, 'B2B/B2C' => $i->is_b2b ? 'B2B' : 'B2C',
                'Gross value' => $i->gross_amount / 100, 'Discount' => $i->discount_amount / 100, 'Taxable amount' => $i->taxable_amount / 100,
                'CGST amount' => $i->cgst_amount / 100, 'SGST/UTGST amount' => $i->sgst_amount / 100, 'IGST amount' => $i->igst_amount / 100,
                'Shipping' => $i->shipping_amount / 100, 'Round-off' => $i->round_off / 100, 'Invoice total' => ($i->total_amount + $i->round_off) / 100,
                'Payment method' => $p?->method ?? $i->order->payment_method, 'Transaction ID' => $p?->gateway_payment_id, 'Gateway order ID' => $p?->gateway_order_id,
                'Payment date' => $p?->captured_at?->format('Y-m-d'), 'Gateway fee' => ($p?->gateway_fee ?? 0) / 100, 'GST on gateway fee' => ($p?->gateway_fee_tax ?? 0) / 100,
                'Settlement ID' => $si?->settlement_id, 'Settlement date' => $si?->settlement_date, 'Settlement amount' => $si ? $si->amount / 100 : null,
                'Refund amount' => $i->order->refunded_amount / 100, 'Credit note reference' => $i->creditNotes->pluck('number')->implode(', '),
                'Payment status' => $p?->status, 'Invoice status' => $i->status,
            ];
        });
    }

    public function invoiceQuery(array $f)
    {
        [$from, $to] = $this->range($f);
        $q = Invoice::whereBetween('issued_at', [$from, $to]);
        if (! empty($f['b2b'])) {
            $q->where('is_b2b', $f['b2b'] === 'b2b');
        }
        if (! empty($f['reseller_id'])) {
            $q->whereHas('order', fn ($o) => $o->where('reseller_id', $f['reseller_id']));
        }
        if (! empty($f['customer_id'])) {
            $q->where('business_account_id', $f['customer_id']);
        }
        if (! empty($f['state'])) {
            $q->where('place_of_supply', $f['state']);
        }
        if (! empty($f['status'])) {
            $q->where('status', $f['status']);
        }
        if (! empty($f['gstin'])) {
            $q->where('recipient_snapshot->gstin', strtoupper($f['gstin']));
        }

        return $q;
    }

    public function gstSummary(array $f): array
    {
        [$from, $to] = $this->range($f);
        $rows = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereBetween('invoices.issued_at', [$from, $to])
            ->groupBy('invoices.is_b2b', 'invoices.is_interstate', 'invoice_items.gst_rate')
            ->selectRaw('invoices.is_b2b, invoices.is_interstate, invoice_items.gst_rate, COUNT(DISTINCT invoices.id) invoices, SUM(invoice_items.taxable_amount) taxable, SUM(invoice_items.cgst_amount) cgst, SUM(invoice_items.sgst_amount) sgst, SUM(invoice_items.igst_amount) igst, SUM(invoice_items.total_amount) total')
            ->get();
        $cn = DB::table('credit_note_items')->join('credit_notes', 'credit_notes.id', '=', 'credit_note_items.credit_note_id')
            ->whereBetween('credit_notes.issued_at', [$from, $to])
            ->groupBy('credit_note_items.gst_rate')
            ->selectRaw('credit_note_items.gst_rate, SUM(credit_note_items.taxable_amount) taxable, SUM(credit_note_items.cgst_amount) cgst, SUM(credit_note_items.sgst_amount) sgst, SUM(credit_note_items.igst_amount) igst')->get();
        $b2cLargeLimit = Setting::int('gst.b2cl_threshold', 10000000); // configurable; CA to confirm current limit

        return [
            'by_rate' => $rows->map(fn ($r) => [
                'Supply type' => ($r->is_b2b ? 'B2B' : 'B2C').' '.($r->is_interstate ? 'Inter-state' : 'Intra-state'), 'GST rate' => (float) $r->gst_rate,
                'Invoices' => $r->invoices, 'Taxable' => $r->taxable / 100, 'CGST' => $r->cgst / 100, 'SGST/UTGST' => $r->sgst / 100, 'IGST' => $r->igst / 100, 'Total' => $r->total / 100,
            ])->all(),
            'credit_notes' => $cn->map(fn ($r) => ['GST rate' => (float) $r->gst_rate, 'Taxable' => -$r->taxable / 100, 'CGST' => -$r->cgst / 100, 'SGST/UTGST' => -$r->sgst / 100, 'IGST' => -$r->igst / 100])->all(),
            'b2cl' => Invoice::whereBetween('issued_at', [$from, $to])->where('is_b2b', false)->where('is_interstate', true)->where('total_amount', '>', $b2cLargeLimit)
                ->get()->map(fn ($i) => ['Invoice' => $i->number, 'Date' => $i->issued_at->format('Y-m-d'), 'POS' => $i->place_of_supply, 'Taxable' => $i->taxable_amount / 100, 'IGST' => $i->igst_amount / 100])->all(),
        ];
    }

    public function hsnSummary(array $f)
    {
        [$from, $to] = $this->range($f);

        return DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereBetween('invoices.issued_at', [$from, $to])->groupBy('invoice_items.hsn_sac', 'invoice_items.gst_rate')
            ->selectRaw('invoice_items.hsn_sac, invoice_items.gst_rate, SUM(invoice_items.quantity) qty, SUM(invoice_items.taxable_amount) taxable, SUM(invoice_items.cgst_amount) cgst, SUM(invoice_items.sgst_amount) sgst, SUM(invoice_items.igst_amount) igst, SUM(invoice_items.total_amount) total')
            ->get()->map(fn ($r) => ['HSN/SAC' => $r->hsn_sac, 'GST rate' => (float) $r->gst_rate, 'Quantity' => (int) $r->qty, 'Taxable' => $r->taxable / 100, 'CGST' => $r->cgst / 100, 'SGST/UTGST' => $r->sgst / 100, 'IGST' => $r->igst / 100, 'Total' => $r->total / 100]);
    }

    public function stateWise(array $f)
    {
        [$from, $to] = $this->range($f);

        return Invoice::whereBetween('issued_at', [$from, $to])->groupBy('place_of_supply')
            ->selectRaw('place_of_supply, COUNT(*) invoices, SUM(taxable_amount) taxable, SUM(cgst_amount) cgst, SUM(sgst_amount) sgst, SUM(igst_amount) igst, SUM(total_amount) total')
            ->get()->map(fn ($r) => ['State code' => $r->place_of_supply, 'State' => Gstin::STATES[$r->place_of_supply] ?? '', 'Invoices' => $r->invoices, 'Taxable' => $r->taxable / 100, 'CGST' => $r->cgst / 100, 'SGST/UTGST' => $r->sgst / 100, 'IGST' => $r->igst / 100, 'Total' => $r->total / 100]);
    }

    /** Per-dimension contribution: GST-excl revenue − gateway − AI − support − commission − fulfilment. */
    public function profitability(array $f, string $by = 'plan'): array
    {
        [$from, $to] = $this->range($f);
        $supportPerCustomerMonth = Setting::int('finance.support_cost_per_customer_month', 1500);
        $aiPerGen = Setting::int('finance.ai_cost_per_generation', 20);
        $rows = [];
        $orders = Order::whereIn('status', ['fulfilled', 'partially_refunded'])->whereBetween('paid_at', [$from, $to])->with(['items', 'payments', 'reseller', 'businessAccount', 'physicalOrder.product'])->get();
        foreach ($orders as $o) {
            foreach ($o->items as $it) {
                if ($it->item_type === 'wallet_topup') {
                    continue;
                }
                $key = match ($by) {
                    'reseller' => $o->reseller?->company_name ?? 'Direct',
                    'channel' => $o->channel,
                    'customer' => $o->businessAccount?->name ?? '—',
                    'month' => $o->paid_at->format('Y-m'),
                    'campaign' => $it->campaign?->name ?? '—',
                    default => $it->item_type === 'acrylic_stand' ? 'Acrylic stand' : ($it->meta['plan_code'] ?? label($it->item_type)),
                };
                $rows[$key] ??= ['Dimension' => $key, 'Revenue (excl GST)' => 0, 'Gateway' => 0, 'AI' => 0, 'Support' => 0, 'Commission' => 0, 'Fulfilment' => 0];
                $fee = (int) $o->payments->sum('gateway_fee');
                $rows[$key]['Revenue (excl GST)'] += $it->taxable_amount;
                $rows[$key]['Gateway'] += Money::divRound($fee * $it->total_amount, max(1, $o->total_amount));
                if ($it->subscription_id) {
                    $months = max(1, (int) round(((int) ($it->subscription?->snapshot('duration') ?? 30)) / 30));
                    $rows[$key]['AI'] += (int) ($it->subscription?->snapshot('ai_allowance') ?? 0) * $aiPerGen;
                    $rows[$key]['Support'] += $supportPerCustomerMonth * $months;
                }
                $rows[$key]['Commission'] += (int) ResellerCommissionTransaction::where('order_item_id', $it->id)->sum('amount');
                if ($it->item_type === 'acrylic_stand' && $o->physicalOrder) {
                    $p = $o->physicalOrder->product;
                    $rows[$key]['Fulfilment'] += ($p->manufacturing_cost + $p->packaging_cost + $p->handling_cost) * $it->quantity;
                }
            }
        }

        return array_values(array_map(function ($r) {
            $r['Contribution'] = $r['Revenue (excl GST)'] - $r['Gateway'] - $r['AI'] - $r['Support'] - $r['Commission'] - $r['Fulfilment'];
            foreach ($r as $k => $v) {
                if (is_int($v)) {
                    $r[$k] = $v / 100;
                }
            }

            return $r;
        }, $rows));
    }
}
