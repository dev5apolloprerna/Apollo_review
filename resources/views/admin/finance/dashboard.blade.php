@extends('layouts.admin')
@section('title', 'Finance Dashboard')
@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="h1">Finance & accounting</h1><p class="muted">{{ $d['from']->format('d M Y') }} – {{ $d['to']->format('d M Y') }}</p></div>
    <form class="flex flex-wrap gap-2"><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input w-auto"><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input w-auto">
        <input name="fy" value="{{ $filters['fy'] ?? '' }}" placeholder="FY e.g. 2627" class="input w-32"><button class="btn-secondary">Apply</button></form>
</div>
@php
$sections = [
    'Cash & channels' => ['Gross collections (cash)' => $d['gross_collections'], 'Reseller wallet funding (advance, not sales)' => $d['wallet_funding'], 'Direct customer sales' => $d['direct_sales'],
        'Reseller-associated customer sales' => $d['reseller_associated_sales'], 'Wholesale reseller sales' => $d['wholesale_sales']],
    'Sales by product (invoiced, incl. GST)' => ['Subscriptions' => $d['subscription_sales'], 'Additional QR' => $d['additional_qr_sales'], 'AI allowances' => $d['ai_sales'], 'WhatsApp packages' => $d['whatsapp_sales'], 'Physical products' => $d['physical_sales'], 'Discounts' => $d['discounts']],
    'GST' => ['Taxable sales (net of credit notes)' => $d['taxable_sales'], 'CGST' => $d['cgst'], 'SGST/UTGST' => $d['sgst'], 'IGST' => $d['igst'], 'Output GST' => $d['output_gst'],
        'Eligible input GST recorded' => $d['eligible_itc'], 'Estimated net GST payable' => $d['net_gst_estimate']],
    'Refunds & gateway' => ['Refunds' => $d['refunds'], 'Credit notes' => $d['credit_notes'], 'Gateway fees' => $d['gateway_fees'], 'GST on gateway fees' => $d['gateway_fee_gst'], 'Bank settlements' => $d['settled'], 'Pending settlements' => $d['pending_settlement']],
    'Costs & liabilities' => ['AI expenses' => $d['ai_expense'], 'Manufacturing' => $d['manufacturing_expense'], 'Shipping' => $d['shipping_expense'], 'Reseller commission expense' => $d['commission_expense'],
        'Pending reseller payouts' => $d['pending_payouts'], 'Commission liability' => $d['commission_liability'], 'Reseller wallet liability' => $d['wallet_liability'], 'Recorded operating expenses' => $d['other_expenses'], 'Deferred subscription revenue' => $d['deferred_revenue']],
    'Estimates' => ['Estimated contribution' => $d['estimated_contribution'], 'Estimated operating surplus' => $d['estimated_operating_surplus']],
];
@endphp
@foreach ($sections as $title => $items)
    <h2 class="h2 mb-3 mt-6">{{ $title }}</h2>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-5">@foreach ($items as $l => $v)@include('shared.stat', ['label' => $l, 'value' => inr((int) $v)])@endforeach</div>
@endforeach
<p class="mt-6 text-xs text-slate-500">Management estimates for the CA — not audited accounts. Wallet funding is a liability, not revenue; reseller-associated sales are counted once. Revenue recognition uses straight-line deferral of paid subscription terms.</p>
@endsection
