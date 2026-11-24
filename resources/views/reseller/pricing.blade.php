@extends('layouts.reseller')
@section('title', 'Reseller Pricing')
@section('content')
<h1 class="h1">Your pricing</h1>
<p class="muted">Pricing profile: {{ $reseller->pricingProfile?->name ?? 'Not assigned' }}. Prices include GST. Set by Apollo Infotech.</p>
@if ($reseller->wallet_enabled)
<h2 class="h2 mt-6 mb-3">Wholesale prices</h2>
@include('shared.table', ['rows' => $prices, 'columns' => [
    'Item' => fn ($p) => match ($p->item_type) { 'plan' => $plans[$p->item_id]->name ?? '#'.$p->item_id, 'ai_package' => $packages[$p->item_id]->name ?? '#'.$p->item_id, default => $products[$p->item_id]->name ?? '#'.$p->item_id },
    'Wholesale price' => fn ($p) => inr($p->wholesale_price), 'Max resale price' => fn ($p) => $p->max_resale_price ? inr($p->max_resale_price) : '—',
    'Min qty' => fn ($p) => $p->min_quantity, 'Valid until' => fn ($p) => $p->effective_to?->format('d M Y') ?? 'Until changed',
], 'empty' => 'No wholesale prices assigned.'])
@endif
@if ($reseller->commission_enabled)
<h2 class="h2 mt-6 mb-3">Commission rates</h2>
@include('shared.table', ['rows' => $rules, 'columns' => [
    'Applies to' => fn ($r) => label($r->item_type), 'Rate' => fn ($r) => $r->calc_type === 'percent' ? $r->value.'%' : inr((int) round($r->value * 100)).' per unit',
    'Basis' => fn ($r) => 'GST-exclusive value after discounts'.($r->deduct_gateway_fees ? ', less gateway fees' : ''), 'Scope' => fn ($r) => $r->reseller_id ? 'Your custom rate' : 'Standard',
]])
<p class="help mt-2">Commission is not paid on GST, shipping, refunds, failed payments or complimentary benefits. {{ $reseller->renewal_commission_enabled ? 'Renewal commission is enabled for your account.' : 'Renewal commission is not enabled for your account.' }}</p>
@endif
@endsection
