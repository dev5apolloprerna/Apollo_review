@extends('layouts.reseller')
@section('title', 'Reseller Pricing')
@section('content')
<h1 class="h1">Your pricing</h1>
<p class="muted">Pricing profile: {{ $reseller->pricingProfile?->name ?? 'Not assigned' }}. Prices include GST. Set by Apollo Infotech.</p>

@php
    $name = fn ($type, $id) => match ($type) { 'plan' => $plans[$id]->name ?? '#'.$id, 'ai_package' => $packages[$id]->name ?? '#'.$id, 'whatsapp_package' => $whatsappPackages[$id]->name ?? '#'.$id, default => $products[$id]->name ?? '#'.$id };
@endphp

@if ($reseller->commission_enabled && $discounts->isNotEmpty())
<h2 class="h2 mt-6 mb-3">Your product-wise discount</h2>
@include('shared.table', ['rows' => $discounts, 'columns' => [
    'Product' => fn ($d) => $name($d->product_type, $d->product_id), 'Type' => fn ($d) => \App\Models\ResellerProductDiscount::PRODUCT_TYPES[$d->product_type] ?? $d->product_type,
    'Your discount' => fn ($d) => $d->label(), 'On renewals' => fn ($d) => $d->product_type === 'plan' ? ($d->applies_to_renewal && $reseller->renewal_commission_enabled ? 'Yes' : 'No') : '—',
]])
<p class="help mt-2">Earned on every payment made by your customers for these products, on the GST-exclusive value, and credited as commission after the hold period. Products not listed here use the standard rates below.</p>
@endif

@if ($reseller->wallet_enabled)
<h2 class="h2 mt-6 mb-3">Wholesale prices</h2>
@include('shared.table', ['rows' => $prices, 'columns' => [
    'Item' => fn ($p) => $name($p->item_type, $p->item_id),
    'Wholesale price' => fn ($p) => inr($p->wholesale_price), 'Max resale price' => fn ($p) => $p->max_resale_price ? inr($p->max_resale_price) : '—',
    'Min qty' => fn ($p) => $p->min_quantity, 'Valid until' => fn ($p) => $p->effective_to?->format('d M Y') ?? 'Until changed',
], 'empty' => 'No wholesale prices assigned.'])
@endif
@if ($reseller->commission_enabled)
<h2 class="h2 mt-6 mb-3">Standard commission rates</h2>
@include('shared.table', ['rows' => $rules, 'columns' => [
    'Applies to' => fn ($r) => label($r->item_type), 'Rate' => fn ($r) => $r->calc_type === 'percent' ? $r->value.'%' : inr((int) round($r->value * 100)).' per unit',
    'Basis' => fn ($r) => 'GST-exclusive value after discounts'.($r->deduct_gateway_fees ? ', less gateway fees' : ''), 'Scope' => fn ($r) => $r->reseller_id ? 'Your custom rate' : 'Standard',
], 'empty' => 'No standard rates.'])
<p class="help mt-2">Commission is not paid on GST, shipping, refunds, failed payments or complimentary benefits. {{ $reseller->renewal_commission_enabled ? 'Renewal commission is enabled for your account.' : 'Renewal commission is not enabled for your account.' }}</p>
@endif
@endsection
