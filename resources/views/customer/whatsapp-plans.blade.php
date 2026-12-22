@extends('layouts.app')
@section('title', 'WhatsApp Message Plans')
@section('content')
<div class="mb-2 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">WhatsApp message plans</h1><a href="{{ route('whatsapp.usage') }}" class="btn-secondary">View usage</a></div>
<p class="muted mb-6">One credit is used when WhatsApp accepts a message. Messages that cannot be sent or delivered are not charged. A new package is added to what you have left, and each package has its own validity.</p>
@if ($summary['purchased'])
    <div class="card mb-6">@include('shared.whatsapp-usage')</div>
@endif
@unless ($summary['can_send'])
    <div class="mb-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-900 ring-1 ring-rose-200" role="alert">{{ \App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE }}</div>
@endunless
@if ($summary['partner'])<p class="mb-6 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 ring-1 ring-slate-200">WhatsApp sending is enabled for your account by your partner. You do not need to buy a package to send messages now.</p>@endif

@if ($packages->isEmpty())
    <div class="card text-center text-slate-500">No WhatsApp packages are on sale right now. Please contact support.</div>
@else
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($packages as $p)
        <div class="card flex flex-col">
            <h2 class="h2">{{ $p->name }}</h2>
            <div class="mt-2 text-2xl font-bold">{{ inr($p->price) }}</div>
            <p class="text-xs text-slate-500">{{ gst_enabled() ? 'Includes GST' : 'No GST charged' }}</p>
            <ul class="mt-4 space-y-1 text-sm"><li><strong>{{ number_format($p->messages) }}</strong> WhatsApp messages</li><li>{{ $p->neverExpires() ? 'No expiry' : 'Valid for '.$p->validity_days.' days' }}</li></ul>
            @if ($p->description)<p class="muted mt-3 text-sm">{{ $p->description }}</p>@endif
            <div class="mt-auto pt-4"><a href="{{ route('checkout', ['whatsapp_package' => $p->id]) }}" class="btn-primary w-full">{{ $purchases->contains('whatsapp_package_id', $p->id) ? 'Renew' : 'Buy now' }}</a></div>
        </div>
    @endforeach
</div>
@endif

<h2 class="h2 mb-3 mt-8">Your packages and transactions</h2>
@include('customer.partials.whatsapp-purchases', ['rows' => $purchases])
@endsection
