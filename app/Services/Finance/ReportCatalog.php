<?php

namespace App\Services\Finance;

use App\Models\AiUsageLog;
use App\Models\BusinessAccount;
use App\Models\ComplimentaryEntitlement;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\GatewaySettlementItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reseller;
use App\Models\ResellerCommissionTransaction;
use App\Models\ResellerCustomerAssignment;
use App\Models\ResellerPayoutRequest;
use App\Models\ResellerWalletTransaction;
use App\Models\Subscription;
use App\Models\SubscriptionExtension;

/** Every required report, keyed for the export UI. Each returns [sheet name => rows]. */
class ReportCatalog
{
    public function __construct(private FinanceReportService $finance) {}

    public static function list(): array
    {
        return [
            'sales_register' => 'Sales register (invoice + line level)', 'b2b_sales' => 'B2B sales', 'b2c_sales' => 'B2C sales',
            'gst_summary' => 'GST summary (GSTR-1 / 3B support)', 'hsn_summary' => 'HSN/SAC summary', 'state_wise' => 'State-wise sales',
            'subscription_revenue' => 'Subscription revenue', 'physical_sales' => 'Physical product sales', 'additional_qr_sales' => 'Additional QR sales',
            'ai_sales' => 'Additional AI sales', 'whatsapp_sales' => 'WhatsApp package sales', 'payments' => 'Payment transactions & gateway deductions', 'settlements' => 'Settlement reports',
            'refunds' => 'Refund report', 'credit_notes' => 'Credit note report', 'expenses' => 'Expense report', 'ai_expenses' => 'AI API expenses',
            'profitability' => 'Profitability', 'resellers' => 'Reseller list', 'reseller_customers' => 'Reseller customers',
            'reseller_sales' => 'Reseller sales', 'reseller_renewals' => 'Reseller renewals', 'reseller_commissions' => 'Reseller commissions',
            'reseller_payouts' => 'Reseller payouts', 'wallet_statements' => 'Reseller wallet statements',
            'complimentary' => 'Complimentary subscription report', 'extensions' => 'Manual subscription extension report',
        ];
    }

    public function build(string $key, array $f): array
    {
        [$from, $to] = $this->finance->range($f);
        $byItem = function (array $types) use ($from, $to) {
            return ['Lines' => \App\Models\InvoiceItem::whereHas('invoice', fn ($q) => $q->whereBetween('issued_at', [$from, $to]))
                ->whereHas('orderItem', fn ($q) => $q->whereIn('item_type', $types))->with('invoice')->get()
                ->map(fn ($i) => ['Invoice number' => $i->invoice->number, 'Invoice date' => $i->invoice->issued_at->format('Y-m-d'), 'Customer name' => $i->invoice->recipient_snapshot['legal_name'] ?? '',
                    'Product/service' => $i->description, 'HSN/SAC' => $i->hsn_sac, 'Quantity' => $i->quantity, 'Taxable amount' => $i->taxable_amount / 100,
                    'CGST amount' => $i->cgst_amount / 100, 'SGST/UTGST amount' => $i->sgst_amount / 100, 'IGST amount' => $i->igst_amount / 100, 'Line total' => $i->total_amount / 100])->all()];
        };
        $resellerScope = fn ($q) => ! empty($f['reseller_id']) ? $q->where('reseller_id', $f['reseller_id']) : $q;

        return match ($key) {
            'sales_register' => ['Invoices' => $this->finance->salesRegisterInvoices($f)->all(), 'Line items' => $this->finance->salesRegisterLines($f)->all()],
            'b2b_sales' => ['B2B' => $this->finance->salesRegisterInvoices($f + ['b2b' => 'b2b'])->all()],
            'b2c_sales' => ['B2C' => $this->finance->salesRegisterInvoices($f + ['b2b' => 'b2c'])->all()],
            'gst_summary' => (fn ($g) => ['By rate' => $g['by_rate'], 'Credit notes' => $g['credit_notes'], 'B2C large' => $g['b2cl']])($this->finance->gstSummary($f)),
            'hsn_summary' => ['HSN-SAC' => $this->finance->hsnSummary($f)->all()],
            'state_wise' => ['State-wise' => $this->finance->stateWise($f)->all()],
            'subscription_revenue' => $byItem(['subscription_new', 'subscription_renewal', 'extension']),
            'physical_sales' => $byItem(['acrylic_stand', 'shipping']),
            'additional_qr_sales' => $byItem(['additional_qr']),
            'ai_sales' => $byItem(['ai_package']),
            'whatsapp_sales' => $byItem(['whatsapp_package']),
            'payments' => ['Payments' => Payment::whereBetween('created_at', [$from, $to])->with('order')->get()->map(fn ($p) => [
                'Transaction ID' => $p->gateway_payment_id, 'Gateway order ID' => $p->gateway_order_id, 'Order' => $p->order?->number, 'Payment date' => $p->captured_at?->format('Y-m-d'),
                'Method' => $p->method, 'Status' => $p->status, 'Amount' => $p->amount / 100, 'Gateway fee' => ($p->gateway_fee ?? 0) / 100,
                'GST on gateway fee' => ($p->gateway_fee_tax ?? 0) / 100, 'Net after fees' => ($p->amount - ($p->gateway_fee ?? 0)) / 100, 'Refunded amount' => $p->refunded_amount / 100])->all()],
            'settlements' => ['Settlement items' => GatewaySettlementItem::with('settlement', 'payment')->whereHas('settlement', fn ($q) => $q->whereBetween('settlement_date', [$from->toDateString(), $to->toDateString()]))->get()->map(fn ($i) => [
                'Settlement ID' => $i->settlement->settlement_id, 'Settlement date' => $i->settlement->settlement_date?->format('Y-m-d'), 'UTR' => $i->settlement->utr, 'Entity' => $i->entity_type,
                'Transaction ID' => $i->entity_id, 'Amount' => $i->amount / 100, 'Fee' => $i->fee / 100, 'Tax' => $i->tax / 100, 'Settled amount' => $i->settled_amount / 100,
                'Matched' => $i->matched ? 'Yes' : 'No', 'Discrepancy' => $i->discrepancy, 'Status' => $i->settlement->status])->all()],
            'refunds' => ['Refunds' => Refund::whereBetween('created_at', [$from, $to])->with('order')->get()->map(fn ($r) => ['Order' => $r->order->number, 'Refund amount' => $r->amount / 100, 'Status' => $r->status, 'Gateway refund' => $r->gateway_refund_id, 'Reason' => $r->reason, 'Processed date' => $r->processed_at?->format('Y-m-d')])->all()],
            'credit_notes' => ['Credit notes' => CreditNote::whereBetween('issued_at', [$from, $to])->with('invoice')->get()->map(fn ($c) => ['Credit note' => $c->number, 'Issue date' => $c->issued_at->format('Y-m-d'), 'Invoice number' => $c->invoice->number, 'Reason' => $c->reason, 'Taxable amount' => $c->taxable_amount / 100, 'CGST amount' => $c->cgst_amount / 100, 'SGST/UTGST amount' => $c->sgst_amount / 100, 'IGST amount' => $c->igst_amount / 100, 'Total amount' => $c->total_amount / 100])->all()],
            'expenses' => ['Expenses' => $this->expenses($from, $to)],
            'ai_expenses' => ['AI usage' => AiUsageLog::whereBetween('created_at', [$from, $to])->selectRaw('DATE(created_at) d, request_type, model, status, COUNT(*) c, SUM(input_tokens) i, SUM(output_tokens) o, SUM(estimated_cost_inr) cost')->groupBy('d', 'request_type', 'model', 'status')->get()
                ->map(fn ($r) => ['Usage date' => $r->d, 'Type' => $r->request_type, 'Model' => $r->model, 'Status' => $r->status, 'Count' => $r->c, 'Input tokens' => (int) $r->i, 'Output tokens' => (int) $r->o, 'Estimated cost' => round((float) $r->cost, 2)])->all()],
            'profitability' => ['By plan' => $this->finance->profitability($f, 'plan'), 'By channel' => $this->finance->profitability($f, 'channel'), 'By reseller' => $this->finance->profitability($f, 'reseller'), 'By month' => $this->finance->profitability($f, 'month')],
            'resellers' => ['Resellers' => Reseller::all()->map(fn ($r) => ['Reseller code' => $r->code, 'Company' => $r->company_name, 'Contact' => $r->contact_name, 'Email' => $r->email, 'State' => $r->state, 'GSTIN' => $r->gstin, 'Status' => $r->status, 'Commission model' => $r->commission_enabled ? 'Yes' : 'No', 'Wallet model' => $r->wallet_enabled ? 'Yes' : 'No', 'Customers' => $r->assignments()->count()])->all()],
            'reseller_customers' => ['Customers' => $resellerScope(ResellerCustomerAssignment::with('reseller', 'businessAccount'))->get()->map(fn ($a) => ['Reseller code' => $a->reseller->code, 'Reseller' => $a->reseller->company_name, 'Customer' => $a->businessAccount->name, 'Source' => $a->source, 'Attributed date' => $a->attributed_at->format('Y-m-d'), 'Current' => $a->is_current ? 'Yes' : 'No'])->all()],
            'reseller_sales' => ['Sales' => $this->finance->salesRegisterInvoices($f)->filter(fn ($r) => $r['Reseller ID'])->values()->all()],
            'reseller_renewals' => ['Renewals' => \App\Models\OrderItem::where('item_type', 'subscription_renewal')->whereHas('order', fn ($q) => $resellerScope($q->whereNotNull('reseller_id')->whereBetween('paid_at', [$from, $to])))->with('order.reseller', 'order.businessAccount')->get()
                ->map(fn ($i) => ['Reseller code' => $i->order->reseller->code, 'Customer' => $i->order->businessAccount?->name, 'Order' => $i->order->number, 'Payment date' => $i->order->paid_at->format('Y-m-d'), 'Taxable amount' => $i->taxable_amount / 100, 'Line total' => $i->total_amount / 100])->all()],
            'reseller_commissions' => ['Commissions' => $resellerScope(ResellerCommissionTransaction::with('reseller', 'order', 'businessAccount'))->whereBetween('created_at', [$from, $to])->get()->map(fn ($c) => ['Reseller code' => $c->reseller->code, 'Customer' => $c->businessAccount?->name, 'Order' => $c->order?->number, 'Entry' => $c->entry_type, 'Basis amount' => $c->basis_amount / 100, 'Rule' => ($c->rule_snapshot['calc_type'] ?? '').' '.($c->rule_snapshot['value'] ?? ''), 'Commission amount' => $c->amount / 100, 'Status' => $c->status, 'Created date' => $c->created_at->format('Y-m-d')])->all()],
            'reseller_payouts' => ['Payouts' => $resellerScope(ResellerPayoutRequest::with('reseller'))->whereBetween('created_at', [$from, $to])->get()->map(fn ($p) => ['Reseller code' => $p->reseller->code, 'Requested date' => $p->created_at->format('Y-m-d'), 'Gross amount' => $p->gross_amount / 100, 'GST amount' => $p->gst_amount / 100, 'TDS amount' => $p->tds_amount / 100, 'Net amount' => $p->net_amount / 100, 'Status' => $p->status, 'UTR' => $p->payment_reference, 'Paid date' => $p->paid_at?->format('Y-m-d')])->all()],
            'wallet_statements' => ['Wallet ledger' => $resellerScope(ResellerWalletTransaction::with('reseller'))->whereBetween('created_at', [$from, $to])->orderBy('id')->get()->map(fn ($w) => ['Reseller code' => $w->reseller->code, 'Txn date' => $w->created_at->format('Y-m-d'), 'Type' => $w->type, 'Direction' => $w->direction, 'Amount' => ($w->direction === 'debit' ? -1 : 1) * $w->amount / 100, 'Balance after' => $w->balance_after / 100, 'Reason' => $w->reason])->all()],
            'complimentary' => ['Complimentary' => ComplimentaryEntitlement::with('businessAccount', 'admin')->whereBetween('created_at', [$from, $to])->get()->map(fn ($c) => ['Customer' => $c->businessAccount->name, 'Type' => $c->type, 'Days' => $c->days, 'Quantity' => $c->quantity, 'Granted by' => $c->admin?->name, 'Reason' => $c->reason, 'Granted date' => $c->created_at->format('Y-m-d')])->all()],
            'extensions' => ['Extensions' => SubscriptionExtension::with('subscription.businessAccount', 'subscription.campaign', 'admin')->whereBetween('created_at', [$from, $to])->get()->map(fn ($e) => ['Customer' => $e->subscription->businessAccount->name, 'Campaign' => $e->subscription->campaign?->name, 'Type' => $e->extension_type, 'Previous expiry date' => $e->previous_expires_at?->format('Y-m-d'), 'New expiry date' => $e->new_expires_at->format('Y-m-d'), 'Previous AI' => $e->previous_ai_allowance, 'New AI' => $e->new_ai_allowance, 'Admin' => $e->admin?->name, 'Payment reference' => $e->payment_reference, 'Reason' => $e->reason, 'Created date' => $e->created_at->format('Y-m-d')])->all()],
            default => throw new \InvalidArgumentException('Unknown report'),
        };
    }

    private function expenses($from, $to): array
    {
        return Expense::with('category')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->get()->map(fn ($e) => [
            'Expense date' => $e->expense_date->format('Y-m-d'), 'Vendor' => $e->vendor, 'Vendor GSTIN' => $e->vendor_gstin, 'Category' => $e->category->name,
            'Invoice number' => $e->invoice_number, 'Description' => $e->description, 'Taxable amount' => $e->taxable_amount / 100, 'GST rate' => (float) $e->gst_rate,
            'CGST amount' => $e->cgst_amount / 100, 'SGST/UTGST amount' => $e->sgst_amount / 100, 'IGST amount' => $e->igst_amount / 100, 'Total amount' => $e->total_amount / 100,
            'Payment status' => $e->payment_status, 'ITC eligible' => $e->itc_eligible ? 'Yes' : 'No', 'ITC status' => $e->itc_status,
        ])->all();
    }
}
