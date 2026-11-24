@extends('layouts.reseller')
@section('title', 'Invoices & Statements')
@section('content')
<h1 class="h1 mb-4">Invoices & statements</h1>
<h2 class="h2 mb-2">Wholesale purchase tax invoices</h2>
@include('shared.table', ['rows' => $invoices, 'columns' => ['Invoice' => fn ($i) => $i->number, 'Date' => fn ($i) => $i->issued_at->format('d M Y'), 'Taxable' => fn ($i) => inr($i->taxable_amount), 'GST' => fn ($i) => inr($i->totalTax()), 'Total' => fn ($i) => inr($i->total_amount), 'Status' => fn ($i) => badge($i->status)], 'link' => fn ($i) => route('reseller.documents.invoice', $i)])
<h2 class="h2 mb-2 mt-8">Wallet funding receipt vouchers</h2>
@include('shared.table', ['rows' => $receipts, 'columns' => ['Voucher' => fn ($r) => $r->number, 'Date' => fn ($r) => $r->issued_at->format('d M Y'), 'Amount' => fn ($r) => inr($r->amount)], 'link' => fn ($r) => route('reseller.documents.receipt', $r)])
<h2 class="h2 mb-2 mt-8">Payout statements</h2>
@include('shared.table', ['rows' => $payouts, 'columns' => ['Requested' => fn ($p) => $p->created_at->format('d M Y'), 'Net' => fn ($p) => inr($p->net_amount), 'Status' => fn ($p) => badge($p->status)], 'link' => fn ($p) => current_reseller()->commission_enabled ? route('reseller.payouts.statement', $p) : '#'])
<div class="mt-6 flex gap-2">@if (current_reseller()->commission_enabled)<a href="{{ route('reseller.commissions.statement') }}" class="btn-secondary">Commission statement (PDF)</a>@endif @if (current_reseller()->wallet_enabled)<a href="{{ route('reseller.wallet.statement') }}" class="btn-secondary">Wallet statement (XLSX)</a>@endif</div>
@endsection
