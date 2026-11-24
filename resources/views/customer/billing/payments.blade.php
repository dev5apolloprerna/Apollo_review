@extends('layouts.app')
@section('title', 'Payment History')
@section('content')
<h1 class="h1 mb-4">Payment history</h1>
@include('shared.table', ['rows' => $payments, 'columns' => [
    'Date' => fn ($p) => ($p->captured_at ?? $p->created_at)->format('d M Y H:i'), 'Order' => fn ($p) => $p->order?->number, 'Transaction ID' => fn ($p) => $p->gateway_payment_id,
    'Method' => fn ($p) => strtoupper((string) $p->method), 'Amount' => fn ($p) => inr($p->amount), 'Refunded' => fn ($p) => $p->refunded_amount ? inr($p->refunded_amount) : '—', 'Status' => fn ($p) => badge($p->status),
], 'link' => fn ($p) => route('billing.receipt', $p)])
@endsection
