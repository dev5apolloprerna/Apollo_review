@extends('layouts.reseller')
@section('title', 'Partner Dashboard')
@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="h1">Welcome, {{ $reseller->contact_name }}</h1><p class="muted">Partner code <strong>{{ $reseller->code }}</strong> · <a class="text-emerald-700" href="{{ route('reseller.referral') }}">Referral link & QR</a></p></div>
    <form class="flex gap-2"><input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto"><button class="btn-secondary">Apply</button></form>
</div>
<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    @include('shared.stat', ['label' => 'Referred customers', 'value' => $metrics['customers']])
    @include('shared.stat', ['label' => 'Active trials', 'value' => $metrics['active_trials'], 'hint' => $metrics['trial_expired'].' trials expired'])
    @include('shared.stat', ['label' => 'Paying customers', 'value' => $metrics['paying'], 'hint' => $metrics['conversion'].'% trial-to-paid'])
    @include('shared.stat', ['label' => 'Active subscriptions', 'value' => $metrics['active_subs'], 'hint' => $metrics['expired_subs'].' expired · '.$metrics['upcoming'].' renewing in 30 days'])
    @include('shared.stat', ['label' => 'Eligible sales (excl. GST)', 'value' => inr($metrics['eligible_sales'])])
    @if ($reseller->commission_enabled)
        @include('shared.stat', ['label' => 'Pending commission', 'value' => inr($metrics['pending']), 'hint' => 'Approved: '.inr($metrics['approved'])])
        @include('shared.stat', ['label' => 'Available for payout', 'value' => inr($metrics['available'])])
        @include('shared.stat', ['label' => 'Paid commission', 'value' => inr($metrics['paid']), 'hint' => 'Reversed: '.inr($metrics['reversed'])])
    @endif
    @if ($metrics['wallet'] !== null)@include('shared.stat', ['label' => 'Wallet balance', 'value' => inr($metrics['wallet'])])@endif
    @include('shared.stat', ['label' => 'Acrylic stand orders', 'value' => $metrics['stand_orders']])
</div>
<div class="mt-6 flex flex-wrap gap-2"><a href="{{ route('reseller.customers.create') }}" class="btn bg-emerald-700 text-white">+ Add customer</a><a href="{{ route('reseller.expiring') }}" class="btn-secondary">Expiring subscriptions</a><a href="{{ route('reseller.marketing') }}" class="btn-secondary">Marketing materials</a></div>
<h2 class="h2 mt-8 mb-3">Recent customers</h2>
@include('shared.table', ['rows' => $recent, 'columns' => ['Business' => fn ($a) => $a->name, 'Owner' => fn ($a) => $a->owner?->name, 'Joined' => fn ($a) => $a->created_at->format('d M Y')], 'link' => fn ($a) => route('reseller.customers.show', $a->id)])
<p class="mt-6 text-xs text-slate-500">Figures shown relate only to your own customers and commissions. Earnings are not guaranteed.</p>
@endsection
