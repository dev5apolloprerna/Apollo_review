@extends('layouts.admin')
@section('title', 'Refunds')
@section('content')
<h1 class="h1 mb-4">Refunds</h1>
<p class="muted mb-4">Refunds are requested from an order page and need approval by an administrator other than the requester.</p>
@include('shared.table', ['rows' => $refunds, 'columns' => [
    'Requested' => fn ($r) => $r->created_at->format('d M Y'), 'Order' => fn ($r) => $r->order->number, 'Amount' => fn ($r) => inr($r->amount),
    'Gateway refund' => fn ($r) => $r->gateway_refund_id ?? '—', 'Reason' => fn ($r) => \Illuminate\Support\Str::limit($r->reason, 50), 'Status' => fn ($r) => badge($r->status),
], 'link' => fn ($r) => route('admin.orders.show', $r->order_id)])
@endsection
