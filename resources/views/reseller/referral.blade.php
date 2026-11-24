@extends('layouts.reseller')
@section('title', 'Referral Link & QR')
@section('content')
<div class="card max-w-2xl" x-data="{ c: false }">
    <h1 class="h1">Your referral link</h1>
    <p class="muted mt-1">Businesses that sign up through this link (or enter code <strong>{{ $reseller->code }}</strong>) are attributed to you. Existing customers are never reassigned by clicking a link.</p>
    <div class="mt-4 flex gap-2"><input readonly value="{{ $reseller->referralUrl() }}" class="input font-mono"><button @click="navigator.clipboard.writeText(@js($reseller->referralUrl())); c = true" class="btn-secondary" x-text="c ? 'Copied' : 'Copy'"></button></div>
    <a href="{{ route('reseller.referral.qr') }}" class="btn bg-emerald-700 mt-6 text-white">Download referral QR (PNG)</a>
    <p class="mt-6 text-xs text-slate-500">Promote Apollo Review accurately: do not promise Google rankings, guaranteed reviews or guaranteed income.</p>
</div>
@endsection
