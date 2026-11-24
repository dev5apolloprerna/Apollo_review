@extends('layouts.reseller')
@section('title', $account->name)
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="h1">{{ $account->name }}</h1><p class="muted">{{ $account->owner?->name }} · {{ $account->owner?->email }} · {{ $account->owner?->mobile }}</p></div>
    @if (current_reseller()->wallet_enabled)<a href="{{ route('reseller.purchase.form', $account->id) }}" class="btn bg-emerald-700 text-white">Purchase with wallet</a>@endif
</div>
@unless ($canManage)<p class="mt-4 rounded bg-amber-50 p-3 text-sm text-amber-800">The customer has revoked partner access to their configuration. Subscription status remains visible.</p>@endunless

<h2 class="h2 mt-6 mb-3">QR campaigns & subscriptions</h2>
@include('shared.table', ['rows' => $campaigns, 'columns' => [
    'Campaign' => fn ($c) => $c->name, 'Status' => fn ($c) => badge($c->status), 'Plan' => fn ($c) => $c->subscription?->snapshot('name') ?? '—',
    'Expires' => fn ($c) => $c->subscription?->expires_at?->format('d M Y') ?? '—',
    'Subscription' => fn ($c) => $c->subscription ? badge($c->subscription->isUsable() ? $c->subscription->status : 'expired') : '—',
    'Renewal' => fn ($c) => $c->subscription ? new \Illuminate\Support\HtmlString('<form method="POST" action="'.route('reseller.customers.remind', [$account->id, $c->subscription->id]).'">'.csrf_field().'<button class="text-emerald-700">Send reminder + payment link</button></form>') : '—',
]])

@if ($canManage && $profiles->isNotEmpty())
<h2 class="h2 mt-6 mb-3">Business profiles</h2>
@include('shared.table', ['rows' => $profiles, 'columns' => ['Name' => fn ($p) => $p->name, 'City' => fn ($p) => $p->city, 'Industry' => fn ($p) => $p->industry?->name ?? $p->custom_industry, 'Google link set' => fn ($p) => $p->google_review_url ? 'Yes' : 'No']])
@endif

<h2 class="h2 mt-6 mb-3">Your orders for this customer</h2>
@include('shared.table', ['rows' => $orders, 'columns' => ['Order' => fn ($o) => $o->number, 'Date' => fn ($o) => $o->created_at->format('d M Y'), 'Channel' => fn ($o) => label($o->channel), 'Total' => fn ($o) => inr($o->total_amount), 'Status' => fn ($o) => badge($o->status)]])
@endsection
