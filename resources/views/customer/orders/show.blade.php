@extends('layouts.app')
@section('title', 'Order '.$order->number)
@section('content')
<div class="flex items-center justify-between"><h1 class="h1">Order {{ $order->number }}</h1>{{ badge($order->status) }}</div>
@if ($order->status === 'pending_payment')
    <div class="mt-4 rounded-lg bg-amber-50 p-4 text-sm text-amber-900">Awaiting payment confirmation. If you have paid, this page updates automatically once the gateway confirms. <a href="{{ route('orders.pay', $order) }}" class="font-semibold underline">Pay now</a> · <a href="{{ route('orders.show', $order) }}" class="underline">Refresh</a></div>
@endif
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <table class="table"><thead><tr><th>Item</th><th>Qty</th><th>Taxable</th><th>GST</th><th>Total</th></tr></thead><tbody>
            @foreach ($order->items as $i)<tr><td class="whitespace-normal">{{ $i->description }}</td><td>{{ $i->quantity }}</td><td>{{ inr($i->taxable_amount) }}</td><td>{{ inr($i->cgst_amount + $i->sgst_amount + $i->igst_amount) }}</td><td>{{ inr($i->total_amount) }}</td></tr>@endforeach
        </tbody><tfoot><tr><th colspan="4" class="text-right">Total</th><th>{{ inr($order->total_amount) }}</th></tr></tfoot></table>
        @if ($order->invoice)<a href="{{ route('billing.invoice.pdf', $order->invoice) }}" class="btn-secondary mt-4">Download tax invoice {{ $order->invoice->number }}</a>@endif
    </div>
    @if ($order->physicalOrder)
        <div class="card">
            <h2 class="h2">Delivery</h2>
            <div class="mt-2">{{ badge($order->physicalOrder->status) }}</div>
            @foreach ($order->physicalOrder->shipments as $s)
                <dl class="mt-4 space-y-1 text-sm"><div>Courier: {{ $s->courier }}</div><div>Tracking: {{ $s->tracking_number }} @if ($s->tracking_url)<a href="{{ $s->tracking_url }}" target="_blank" rel="noopener" class="text-brand-700">Track ↗</a>@endif</div>
                    <div>Dispatched: {{ $s->dispatched_on?->format('d M Y') ?? '—' }}</div><div>Estimated delivery: {{ $s->estimated_delivery?->format('d M Y') ?? '—' }}</div><div>Delivered: {{ $s->delivered_on?->format('d M Y') ?? '—' }}</div></dl>
            @endforeach
        </div>
    @endif
</div>
@endsection
