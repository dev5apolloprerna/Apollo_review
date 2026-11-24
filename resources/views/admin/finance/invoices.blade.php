@extends('layouts.admin')
@section('title', 'Tax Invoices')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Tax invoices</h1>
    <form class="flex flex-wrap gap-2" method="GET">
        <input type="date" name="from" value="{{ request('from') }}" class="input w-auto"><input type="date" name="to" value="{{ request('to') }}" class="input w-auto"><input name="fy" value="{{ request('fy') }}" placeholder="FY 2627" class="input w-24">
        <select name="b2b" class="input w-auto"><option value="">B2B + B2C</option><option value="b2b" @selected(request('b2b') === 'b2b')>B2B</option><option value="b2c" @selected(request('b2b') === 'b2c')>B2C</option></select>
        <input name="gstin" value="{{ request('gstin') }}" placeholder="GSTIN" class="input w-40"><button class="btn-secondary">Filter</button>
        @csrf<button formmethod="POST" formaction="{{ route('admin.invoices.zip') }}" class="btn-secondary">Download ZIP</button>
    </form></div>
@include('shared.table', ['rows' => $invoices, 'columns' => [
    'Invoice' => fn ($i) => $i->number, 'Date' => fn ($i) => $i->issued_at->format('d M Y'), 'Recipient' => fn ($i) => $i->recipient_snapshot['legal_name'] ?? '', 'GSTIN' => fn ($i) => $i->recipient_snapshot['gstin'] ?? '—',
    'POS' => fn ($i) => $i->place_of_supply, 'Taxable' => fn ($i) => inr($i->taxable_amount), 'CGST' => fn ($i) => inr($i->cgst_amount), 'SGST' => fn ($i) => inr($i->sgst_amount), 'IGST' => fn ($i) => inr($i->igst_amount),
    'Total' => fn ($i) => inr($i->total_amount), 'Status' => fn ($i) => badge($i->status),
], 'link' => fn ($i) => route('admin.invoices.pdf', $i)])
@endsection
