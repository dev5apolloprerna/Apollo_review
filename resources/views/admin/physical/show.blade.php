@extends('layouts.admin')
@section('title', 'Physical order '.$po->order->number)
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Stand order {{ $po->order->number }}</h1>{{ badge($po->status) }}</div>
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card text-sm">
        <h2 class="h2">Details</h2>
        <p class="mt-2">{{ $po->product->name }} × {{ $po->quantity }}</p>
        <p>QR campaign: @if ($po->campaign){{ $po->campaign->name }} ({{ $po->campaign->publicUrl() }})@else (deleted with its business profile)@endif</p>
        <h3 class="mt-3 font-semibold">Approved artwork snapshot</h3>
        <p>{{ $po->design->snapshot['business_name'] ?? '' }} · “{{ $po->design->snapshot['headline'] ?? '' }}” · approved {{ $po->design->approved_at->format('d M Y H:i') }}</p>
        <a href="{{ route('admin.physical.artwork', $po) }}" class="btn-secondary btn-sm mt-2">Download print-ready artwork</a>
        <h3 class="mt-3 font-semibold">Ship to</h3>
        <p>{{ $po->shipping_address['name'] ?? '' }}, {{ $po->shipping_address['address'] ?? '' }}, {{ $po->shipping_address['city'] ?? '' }}, {{ $po->shipping_address['state'] ?? '' }} {{ $po->shipping_address['pin_code'] ?? '' }} · {{ $po->shipping_address['mobile'] ?? '' }}</p>
    </div>
    <form method="POST" action="{{ route('admin.physical.status', $po) }}" class="card h-fit space-y-3">@csrf
        <h2 class="h2">Move to next stage</h2>
        @if ($next)
            <select name="status" class="input">@foreach ($next as $s)<option value="{{ $s }}">{{ label($s) }}</option>@endforeach</select>
            <button class="btn-primary">Update status</button>
            <p class="help">Run the QR scan quality check before packing.</p>
        @else <p class="muted">No further status changes.</p> @endif
    </form>
    <form method="POST" action="{{ route('admin.physical.shipment', $po) }}" class="card space-y-2">@csrf
        @php $s = $po->shipments->last(); @endphp
        <h2 class="h2">Shipment</h2>
        <input type="hidden" name="shipment_id" value="{{ $s?->id }}">
        <input name="courier" required placeholder="Courier" value="{{ $s?->courier }}" class="input"><input name="tracking_number" required placeholder="Tracking number" value="{{ $s?->tracking_number }}" class="input">
        <input name="tracking_url" placeholder="Tracking URL" value="{{ $s?->tracking_url }}" class="input">
        <label class="label">Dispatched on</label><input type="date" name="dispatched_on" value="{{ $s?->dispatched_on?->toDateString() }}" class="input">
        <label class="label">Estimated delivery</label><input type="date" name="estimated_delivery" value="{{ $s?->estimated_delivery?->toDateString() }}" class="input">
        <label class="label">Delivered on</label><input type="date" name="delivered_on" value="{{ $s?->delivered_on?->toDateString() }}" class="input">
        <input name="shipping_cost" placeholder="Actual courier cost ₹" value="{{ $s ? rupees($s->shipping_cost) : '' }}" class="input">
        <button class="btn-secondary">Save shipment</button>
    </form>
</div>
@endsection
