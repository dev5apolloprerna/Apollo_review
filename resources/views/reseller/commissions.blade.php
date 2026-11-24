@extends('layouts.reseller')
@section('title', 'Commission Earnings')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Commissions</h1>
    <form action="{{ route('reseller.commissions.statement') }}" class="flex gap-2"><input type="date" name="from" class="input w-auto"><input type="date" name="to" class="input w-auto"><button class="btn-secondary">Statement PDF</button></form></div>
<div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-6">
    @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'available' => 'Available', 'requested' => 'In payout', 'paid' => 'Paid', 'reversed' => 'Reversed'] as $k => $l)
        @include('shared.stat', ['label' => $l, 'value' => inr($summary[$k])])
    @endforeach
</div>
<form class="mb-3"><select name="status" onchange="this.form.submit()" class="input w-auto"><option value="">All statuses</option>@foreach (['pending', 'on_hold', 'approved', 'available', 'payout_requested', 'processing', 'paid', 'reversed', 'rejected'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></form>
@include('shared.table', ['rows' => $entries, 'columns' => [
    'Date' => fn ($e) => $e->created_at->format('d M Y'), 'Customer' => fn ($e) => $e->businessAccount?->name, 'Order' => fn ($e) => $e->order?->number,
    'Type' => fn ($e) => label($e->entry_type), 'Basis (excl. GST)' => fn ($e) => inr($e->basis_amount),
    'Rate' => fn ($e) => isset($e->rule_snapshot['value']) ? ($e->rule_snapshot['calc_type'] === 'percent' ? $e->rule_snapshot['value'].'%' : '₹'.$e->rule_snapshot['value']) : '—',
    'Amount' => fn ($e) => inr($e->amount), 'Status' => fn ($e) => badge($e->status), 'Available from' => fn ($e) => $e->hold_until?->format('d M Y') ?? '—',
]])
<p class="help mt-3">A commission statement is not a GST tax invoice. GST-registered partners should raise their own tax invoice for commission as per the payout policy.</p>
@endsection
