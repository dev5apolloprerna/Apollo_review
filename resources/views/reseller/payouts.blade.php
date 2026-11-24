@extends('layouts.reseller')
@section('title', 'Payouts')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card">
        <h1 class="h2">Request payout</h1>
        <div class="mt-3 text-3xl font-bold">{{ inr($available) }}</div><div class="muted">available · minimum {{ inr($min) }}</div>
        @if (! $profile)
            <a href="{{ route('reseller.payout-profile') }}" class="btn-secondary mt-4">Add bank details first</a>
        @else
            <p class="mt-2 text-xs text-slate-500">Paying to {{ $profile->bank_name }} ••••{{ substr((string) $profile->account_number, -4) }} {{ $profile->verified ? '(verified)' : '(pending verification)' }}</p>
            <form method="POST" action="{{ route('reseller.payouts.request') }}" class="mt-4">@csrf<button class="btn w-full bg-emerald-700 text-white" @disabled($available < $min)>Request full available balance</button></form>
        @endif
        <p class="mt-3 text-xs text-slate-500">Applicable TDS and GST are calculated per Apollo's CA-approved payout policy and shown on the payout statement.</p>
    </div>
    <div class="lg:col-span-2">
        <h2 class="h2 mb-3">Payout history</h2>
        @include('shared.table', ['rows' => $payouts, 'columns' => [
            'Requested' => fn ($p) => $p->created_at->format('d M Y'), 'Gross' => fn ($p) => inr($p->gross_amount), 'GST' => fn ($p) => inr($p->gst_amount), 'TDS' => fn ($p) => inr($p->tds_amount),
            'Net' => fn ($p) => inr($p->net_amount), 'Status' => fn ($p) => badge($p->status), 'Reference' => fn ($p) => $p->payment_reference ?? '—',
        ], 'link' => fn ($p) => route('reseller.payouts.statement', $p)])
    </div>
</div>
@endsection
