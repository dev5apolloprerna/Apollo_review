@extends('layouts.admin')
@section('title', 'Payments')
@section('content')
<div class="mb-4 flex items-center justify-between"><h1 class="h1">Payment transactions</h1>
    <form><select name="status" onchange="this.form.submit()" class="input w-auto"><option value="">Any status</option>@foreach (['captured', 'authorized', 'pending', 'failed', 'partially_refunded', 'refunded', 'disputed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></form></div>
@include('shared.table', ['rows' => $payments, 'columns' => [
    'Date' => fn ($p) => ($p->captured_at ?? $p->created_at)->format('d M Y H:i'), 'Payment ID' => fn ($p) => $p->gateway_payment_id, 'Order' => fn ($p) => $p->order?->number,
    'Method' => fn ($p) => $p->method, 'Amount' => fn ($p) => inr($p->amount), 'Fee' => fn ($p) => $p->gateway_fee !== null ? inr($p->gateway_fee) : '—',
    'GST on fee' => fn ($p) => $p->gateway_fee_tax !== null ? inr($p->gateway_fee_tax) : '—', 'Refunded' => fn ($p) => inr($p->refunded_amount), 'Status' => fn ($p) => badge($p->status),
], 'link' => fn ($p) => $p->order ? route('admin.orders.show', $p->order) : '#'])
@endsection
