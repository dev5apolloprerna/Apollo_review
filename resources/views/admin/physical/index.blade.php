@extends('layouts.admin')
@section('title', 'Physical Orders')
@section('content')
<div class="mb-4 flex items-center justify-between"><h1 class="h1">Acrylic stand orders</h1>
    <form><select name="status" onchange="this.form.submit()" class="input w-auto"><option value="">Any status</option>@foreach (array_merge($statuses, ['delivered', 'cancelled', 'refunded', 'partially_refunded']) as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></form></div>
@include('shared.table', ['rows' => $orders, 'columns' => [
    'Order' => fn ($p) => $p->order->number, 'Date' => fn ($p) => $p->created_at->format('d M Y'), 'Customer' => fn ($p) => $p->order->businessAccount?->name,
    'Campaign' => fn ($p) => $p->campaign?->name ?? '(deleted QR)', 'Qty' => fn ($p) => $p->quantity, 'Ship to' => fn ($p) => ($p->shipping_address['city'] ?? '').', '.($p->shipping_address['state'] ?? ''), 'Status' => fn ($p) => badge($p->status),
], 'link' => fn ($p) => route('admin.physical.show', $p)])
@endsection
