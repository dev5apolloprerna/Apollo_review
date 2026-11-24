@extends('layouts.admin')
@section('title', 'Commissions')
@section('content')
@php $can = auth('admin')->user()->hasPermission('commissions.approve'); @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Commission transactions</h1>
    <form class="flex gap-2">
        <select name="reseller_id" class="input w-auto"><option value="">All resellers</option>@foreach ($resellers as $r)<option value="{{ $r->id }}" @selected(request('reseller_id') == $r->id)>{{ $r->company_name }}</option>@endforeach</select>
        <select name="status" class="input w-auto"><option value="">Any status</option>@foreach (['pending', 'on_hold', 'approved', 'available', 'payout_requested', 'processing', 'paid', 'reversed', 'rejected'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
        <select name="entry_type" class="input w-auto"><option value="">Any type</option>@foreach (['earning', 'reversal', 'adjustment'] as $s)<option @selected(request('entry_type') === $s)>{{ $s }}</option>@endforeach</select>
        <button class="btn-secondary">Filter</button></form></div>
@include('shared.table', ['rows' => $entries, 'columns' => [
    'Date' => fn ($e) => $e->created_at->format('d M Y'), 'Reseller' => fn ($e) => $e->reseller->company_name, 'Customer' => fn ($e) => $e->businessAccount?->name,
    'Order' => fn ($e) => $e->order?->number, 'Type' => fn ($e) => label($e->entry_type), 'Basis' => fn ($e) => inr($e->basis_amount),
    'Rule' => fn ($e) => isset($e->rule_snapshot['value']) ? $e->rule_snapshot['calc_type'].' '.$e->rule_snapshot['value'] : '—', 'Amount' => fn ($e) => inr($e->amount),
    'Status' => fn ($e) => badge($e->status), 'Hold until' => fn ($e) => $e->hold_until?->format('d M Y') ?? '—',
    'Action' => fn ($e) => $can && $e->entry_type === 'earning' && in_array($e->status, ['pending', 'on_hold', 'approved', 'available']) ? new \Illuminate\Support\HtmlString(
        (in_array($e->status, ['pending', 'on_hold', 'approved']) ? '<form class="inline" method="POST" action="'.route('admin.commissions.action', [$e, 'approve']).'">'.csrf_field().'<button class="text-emerald-700">Approve</button></form> ' : '')
        .($e->status !== 'on_hold' ? '<form class="inline" method="POST" action="'.route('admin.commissions.action', [$e, 'hold']).'">'.csrf_field().'<button class="text-amber-700">Hold</button></form>' : '')) : '',
]])
@endsection
