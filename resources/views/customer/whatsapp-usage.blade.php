@extends('layouts.app')
@section('title', 'WhatsApp Message Usage')
@section('content')
@php $current = $summary['current']; @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">WhatsApp message usage</h1><a href="{{ route('whatsapp.plans') }}" class="btn-primary">Purchase / Renew Plan</a></div>
@unless ($summary['can_send'])@include('shared.whatsapp-empty')@endunless
@if ($summary['partner'])<p class="mb-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 ring-1 ring-slate-200">WhatsApp sending is enabled for your account by your partner. The figures below count only the packages you bought yourself.</p>@endif

<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2"><h2 class="h2 mb-4">WhatsApp messages</h2>@include('shared.whatsapp-usage')</div>
    <div class="card">
        <h2 class="h2">Current package</h2>
        @if ($current)
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-2"><dt class="muted">Package</dt><dd class="font-semibold">{{ $current->package_name }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="muted">Purchased on</dt><dd>{{ $current->created_at->format('d M Y') }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="muted">Expires on</dt><dd>{{ $current->expires_at->format('d M Y') }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="muted">Status</dt><dd>{{ badge($current->displayStatus()) }}</dd></div>
            </dl>
        @else
            <p class="muted mt-4">You have not bought a package yet.</p>
        @endif
        <p class="mt-4 border-t pt-3 text-sm">Total messages sent: <strong>{{ number_format($summary['sent']) }}</strong></p>
    </div>
</div>

<h2 class="h2 mb-3 mt-8">Purchase and renewal history</h2>
@include('customer.partials.whatsapp-purchases', ['rows' => $purchases])

<h2 class="h2 mb-3 mt-8">Message credit history</h2>
@include('shared.table', ['rows' => $transactions, 'columns' => [
    'Date' => fn ($t) => $t->created_at->format('d M Y, h:i A'), 'Type' => fn ($t) => \App\Models\WhatsappCreditTransaction::TYPES[$t->type] ?? label($t->type),
    'Client' => fn ($t) => $t->message?->client?->name ?? '—', 'Package' => fn ($t) => $t->purchase->package_name,
    'Credits' => fn ($t) => ($t->credits > 0 ? '+' : '').number_format($t->credits), 'Left in package' => fn ($t) => number_format($t->balance_after),
], 'empty' => 'Nothing yet.'])
@endsection
