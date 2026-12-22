@extends('layouts.reseller')
@section('title', 'Acrylic QR stand')
@section('content')
{{-- The acrylic stand as a product the reseller can buy for its customers (21 Dec 2026). --}}
<h1 class="h1 mb-4">Acrylic QR stand</h1>
@if (! $product)
    <div class="card text-center text-slate-500">The acrylic stand is not available right now.</div>
@else
<div class="card mb-6 grid gap-6 md:grid-cols-[220px,1fr]">
    <div class="flex items-center justify-center rounded-xl bg-slate-50 p-4">
        @if ($img = collect($product->images)->first())
            <img src="{{ str_starts_with($img, 'http') ? $img : asset($img) }}" alt="{{ $product->name }}" class="max-h-48 object-contain">
        @else
            <div class="flex h-48 w-32 flex-col items-center justify-center rounded-xl bg-white text-center text-xs text-slate-500 shadow ring-1 ring-slate-200"><span class="text-3xl">🪧</span>Your customer's<br>name, logo & QR</div>
        @endif
    </div>
    <div>
        <h2 class="h2">{{ $product->name }}</h2>
        @if ($product->description)<p class="muted mt-1">{{ $product->description }}</p>@endif
        <div class="mt-3 flex flex-wrap items-baseline gap-3">
            <span class="text-3xl font-bold">{{ inr($prices['net']) }}</span><span class="text-sm text-slate-500">per stand, for you</span>
            @if ($prices['net'] < $prices['customer'])<span class="text-sm text-slate-500">Customer price <s>{{ inr($prices['customer']) }}</s></span>@endif
        </div>
        <ul class="mt-3 space-y-1 text-sm text-slate-600">
            <li>✔ Printed with the customer's business name, logo and QR code (4×6 in, 3 mm acrylic)</li>
            <li>✔ {{ $product->min_quantity }}–{{ $product->max_quantity }} stands per order{{ $product->shipping_charge ? ' · delivery '.inr($product->shipping_charge) : ' · free delivery' }}</li>
            @if ($product->dispatch_estimate)<li>✔ Dispatch: {{ $product->dispatch_estimate }}</li>@endif
            <li>✔ You pay online; the invoice is issued to you. Apollo prints and ships it to the address you give.</li>
        </ul>
    </div>
</div>

<div class="mb-3 flex flex-wrap items-center justify-between gap-3">
    <h2 class="h2">Order for a customer</h2>
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Customer name"><button class="btn-secondary">Search</button></form>
</div>
@include('shared.table', ['rows' => $customers, 'columns' => [
    'Customer' => fn ($a) => $a->name,
    'QR codes' => fn ($a) => $a->campaigns_count,
    '' => fn ($a) => $a->campaigns_count
        ? new \Illuminate\Support\HtmlString('<a class="btn bg-emerald-700 text-white btn-sm" href="'.e(route('reseller.customers.stand', $a->id)).'">Order stand</a>')
        : new \Illuminate\Support\HtmlString('<a class="text-sm text-emerald-700 underline" href="'.e(route('reseller.customers.setup', $a->id)).'">Set up a QR first</a>'),
], 'empty' => 'No customers yet. Add a customer first.'])
@endif
@endsection
