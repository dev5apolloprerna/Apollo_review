@extends('layouts.admin')
@section('title', 'GST Reports')
@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="h1">GST return support</h1><p class="muted">{{ $range[0]->format('d M Y') }} – {{ $range[1]->format('d M Y') }}. Prepared to help the CA with GSTR-1 / GSTR-3B; not filed automatically and not validated against current GST portal schemas.</p></div>
    <form class="flex gap-2"><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input w-auto"><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input w-auto"><input name="fy" value="{{ $filters['fy'] ?? '' }}" placeholder="FY" class="input w-20"><button class="btn-secondary">Apply</button></form>
</div>
<h2 class="h2 mb-2">Outward supplies by type & rate</h2>
@include('shared.table', ['rows' => $g['by_rate'], 'columns' => collect(array_keys($g['by_rate'][0] ?? ['Supply type' => 0]))->mapWithKeys(fn ($k) => [$k => fn ($r) => $r[$k] ?? ''])->all()])
<h2 class="h2 mb-2 mt-6">Credit notes (reduce output tax)</h2>
@include('shared.table', ['rows' => $g['credit_notes'], 'columns' => collect(['GST rate', 'Taxable', 'CGST', 'SGST/UTGST', 'IGST'])->mapWithKeys(fn ($k) => [$k => fn ($r) => $r[$k] ?? ''])->all()])
<h2 class="h2 mb-2 mt-6">B2C (large) inter-state invoices</h2>
@include('shared.table', ['rows' => $g['b2cl'], 'columns' => collect(['Invoice', 'Date', 'POS', 'Taxable', 'IGST'])->mapWithKeys(fn ($k) => [$k => fn ($r) => $r[$k] ?? ''])->all(), 'empty' => 'None above the configured threshold.'])
<h2 class="h2 mb-2 mt-6">HSN/SAC summary</h2>
@include('shared.table', ['rows' => $hsn, 'columns' => collect(['HSN/SAC', 'GST rate', 'Quantity', 'Taxable', 'CGST', 'SGST/UTGST', 'IGST', 'Total'])->mapWithKeys(fn ($k) => [$k => fn ($r) => $r[$k] ?? ''])->all()])
<h2 class="h2 mb-2 mt-6">State-wise</h2>
@include('shared.table', ['rows' => $states, 'columns' => collect(['State code', 'State', 'Invoices', 'Taxable', 'CGST', 'SGST/UTGST', 'IGST', 'Total'])->mapWithKeys(fn ($k) => [$k => fn ($r) => $r[$k] ?? ''])->all()])
<p class="mt-4 text-sm"><a href="{{ route('admin.reports.index') }}" class="text-brand-700">Export these as XLSX →</a></p>
@endsection
