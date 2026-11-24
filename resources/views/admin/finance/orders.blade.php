@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Orders</h1>
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Order number" class="input w-44">
        <select name="status" class="input w-auto"><option value="">Any status</option>@foreach (['pending_payment', 'paid', 'fulfilled', 'cancelled', 'failed', 'partially_refunded', 'refunded'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
        <select name="channel" class="input w-auto"><option value="">Any channel</option>@foreach (['direct', 'reseller_referral', 'reseller_wallet'] as $s)<option value="{{ $s }}" @selected(request('channel') === $s)>{{ label($s) }}</option>@endforeach</select><button class="btn-secondary">Filter</button></form></div>
@include('shared.table', ['rows' => $orders, 'columns' => [
    'Order' => fn ($o) => $o->number, 'Date' => fn ($o) => $o->created_at->format('d M Y'), 'Customer' => fn ($o) => $o->businessAccount?->name ?? '—', 'Reseller' => fn ($o) => $o->reseller?->company_name ?? '—',
    'Channel' => fn ($o) => label($o->channel), 'Total' => fn ($o) => inr($o->total_amount), 'Status' => fn ($o) => badge($o->status), 'Invoice' => fn ($o) => $o->invoice?->number ?? '—',
], 'link' => fn ($o) => route('admin.orders.show', $o)])
@endsection
