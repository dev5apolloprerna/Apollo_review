@extends('layouts.app')
@section('title', 'Order Acrylic Stand')
@section('content')
<h1 class="h1">Premium Acrylic Desk Stand</h1>
@if ($product)
    <p class="muted">{{ $product->description }} — {{ inr($product->offer_price ?? $product->regular_price) }} incl. GST{{ $product->shipping_charge ? ' + '.inr($product->shipping_charge).' delivery' : '' }}.</p>
    <p class="mt-2 text-sm text-slate-500">Several stands can share the same QR. Choose the campaign whose QR should be printed:</p>
    <div class="mt-6 grid gap-4 md:grid-cols-3">
        @foreach ($campaigns as $c)
            <a href="{{ route('stand.preview', $c) }}" class="card hover:ring-brand-400"><div class="font-semibold">{{ $c->name }}</div><div class="muted">{{ $c->profile->name }}</div><div class="mt-3 text-sm text-brand-700">Preview & order →</div></a>
        @endforeach
    </div>
@else
    <p class="muted mt-4">The acrylic stand is currently unavailable.</p>
@endif
@endsection
