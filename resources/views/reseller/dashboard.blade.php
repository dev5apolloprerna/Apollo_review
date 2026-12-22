@extends('layouts.reseller')
@section('title', 'Partner Dashboard')
@section('content')
<div class="mr-dashboard-welcome flex flex-wrap items-end justify-between gap-3">
    <div>
        <div class="mr-dashboard-eyebrow"><span aria-hidden="true">&#10022;</span> Partner overview</div>
        <h1 class="mr-dashboard-title">Welcome, <em>{{ $reseller->contact_name }}</em></h1>
        <p class="mr-dashboard-description">Partner code <strong>{{ $reseller->code }}</strong> &middot; <a class="text-brand-700 font-semibold" href="{{ route('reseller.referral') }}">Referral link &amp; QR</a></p>
    </div>
    <form class="mr-reseller-filters flex gap-2">
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto" aria-label="From date">
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto" aria-label="To date">
        <button class="btn-secondary">Apply</button>
    </form>
</div>
<div class="mr-reseller-stats grid grid-cols-2 gap-4 md:grid-cols-4">
    @include('shared.stat', ['label' => 'Referred customers', 'value' => $metrics['customers']])
    @include('shared.stat', ['label' => 'Active trials', 'value' => $metrics['active_trials'], 'hint' => $metrics['trial_expired'].' trials expired'])
    @include('shared.stat', ['label' => 'Paying customers', 'value' => $metrics['paying'], 'hint' => $metrics['conversion'].'% trial-to-paid'])
    @include('shared.stat', ['label' => 'Active subscriptions', 'value' => $metrics['active_subs'], 'hint' => $metrics['expired_subs']."\u{00B7}".$metrics['upcoming'].' renewing in 30 days'])
    @include('shared.stat', ['label' => 'Eligible sales (excl. GST)', 'value' => inr($metrics['eligible_sales'])])
    @if ($reseller->commission_enabled)
        @include('shared.stat', ['label' => 'Pending commission', 'value' => inr($metrics['pending']), 'hint' => 'Approved: '.inr($metrics['approved'])])
        @include('shared.stat', ['label' => 'Available for payout', 'value' => inr($metrics['available'])])
        @include('shared.stat', ['label' => 'Paid commission', 'value' => inr($metrics['paid']), 'hint' => 'Reversed: '.inr($metrics['reversed'])])
    @endif
    @if ($metrics['wallet'] !== null)@include('shared.stat', ['label' => 'Wallet balance', 'value' => inr($metrics['wallet'])])@endif
    @include('shared.stat', ['label' => 'Acrylic stand orders', 'value' => $metrics['stand_orders']])
</div>
{{-- The acrylic stand is offered to the reseller right on the dashboard (21 Dec 2026). --}}
@if ($stand = \App\Models\PhysicalProduct::where('is_available', true)->where('reseller_eligible', true)->first())
    <div class="card mt-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4"><span class="text-4xl" aria-hidden="true">🪧</span>
            <div><div class="font-semibold">{{ $stand->name }}</div>
                <div class="text-sm text-slate-600">Printed with your customer's name, logo and QR code. From {{ inr($stand->offer_price ?? $stand->regular_price) }} per stand; your discount is applied at checkout.</div></div></div>
        <a href="{{ route('reseller.stand.index') }}" class="btn bg-emerald-700 text-white">Buy acrylic stand</a>
    </div>
@endif
<div class="mt-6 flex flex-wrap gap-2">
    <a href="{{ route('reseller.customers.create') }}" class="btn-primary">+ Add customer</a>
    <a href="{{ route('reseller.expiring') }}" class="btn-secondary">Expiring subscriptions</a>
    <a href="{{ route('reseller.marketing') }}" class="btn-secondary">Marketing materials</a>
</div>
<div class="mt-8 mr-reseller-table">
    <h2 class="h2 mb-3">Recent customers</h2>
    @include('shared.table', ['rows' => $recent, 'columns' => ['Business' => fn ($a) => $a->name, 'Owner' => fn ($a) => $a->owner?->name, 'Joined' => fn ($a) => $a->created_at->format('d M Y')], 'link' => fn ($a) => route('reseller.customers.show', $a->id)])
</div>
<p class="mt-6 text-xs text-slate-500">Figures shown relate only to your own customers and commissions. Earnings are not guaranteed.</p>
@endsection