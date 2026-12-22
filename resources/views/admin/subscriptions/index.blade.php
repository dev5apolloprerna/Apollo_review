@extends('layouts.admin')
@section('title', 'Subscription Management')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Customer subscriptions</h1>
    <form class="flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Customer, email, mobile or campaign" class="input w-60">
        <select name="status" class="input w-auto"><option value="">Any status</option>@foreach (array_keys(\App\Models\Subscription::TRANSITIONS) as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
        <select name="source" class="input w-auto"><option value="">Any source</option>@foreach (['direct', 'reseller_wallet', 'complimentary', 'trial'] as $s)<option value="{{ $s }}" @selected(request('source') === $s)>{{ label($s) }}</option>@endforeach</select>
        <select name="trial" class="input w-auto"><option value="">Trial & paid</option><option value="1" @selected(request('trial') === '1')>Trials</option><option value="0" @selected(request('trial') === '0')>Paid</option></select>
        <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="expiring" value="1" @checked(request('expiring'))> Expiring in 30d</label>
        <button class="btn-secondary">Filter</button></form></div>
{{-- Subscription type: one click filters (same filters as the form above). WhatsApp subscriptions have their own tab. --}}
@php
    $types = ['All' => [], 'Free trial' => ['trial' => '1'], 'Free (complimentary)' => ['source' => 'complimentary'], 'Paid (online)' => ['source' => 'direct', 'trial' => '0'], 'Paid from reseller wallet' => ['source' => 'reseller_wallet']];
    $currentType = collect($types)->search(fn ($f) => collect(['source', 'trial'])->every(fn ($k) => (string) request($k) === (string) ($f[$k] ?? '')));
@endphp
<div class="mb-4 flex flex-wrap gap-2" aria-label="Subscription type">
    @foreach ($types as $label => $filter)
        <a href="{{ route('admin.subscriptions.index', $filter + array_filter(request()->only('q', 'status', 'expiring'))) }}" @if ($currentType === $label) aria-current="true" @endif
           class="rounded-full px-3 py-1 text-sm font-semibold ring-1 {{ $currentType === $label ? 'bg-slate-900 text-white ring-slate-900' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
    @endforeach
    <a href="{{ route('admin.whatsapp.purchases') }}" class="rounded-full bg-white px-3 py-1 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">WhatsApp →</a>
</div>
@include('shared.table', ['rows' => $subs, 'columns' => [
    'Customer' => fn ($s) => new \Illuminate\Support\HtmlString('<a href="'.e(route('admin.customers.show', $s->business_account_id)).'" class="text-brand-700 hover:underline">'.e($s->businessAccount->name).'</a>'), 'Campaign' => fn ($s) => $s->campaign?->name, 'Plan' => fn ($s) => $s->snapshot('name'), 'Source' => fn ($s) => label($s->source), 'Purchased by' => fn ($s) => ($o = $s->purchases->last()?->order) ? ($o->purchaser_type === 'reseller' ? 'Reseller: '.$o->reseller?->company_name : 'Customer') : '—', 
    'Status' => fn ($s) => badge($s->status), 'Expires' => fn ($s) => $s->expires_at?->format('d M Y'), 'AI used' => fn ($s) => $s->ai_used.' / '.$s->ai_allowance, 'Auto-renew' => fn ($s) => $s->auto_renew ? 'On' : 'Off',
], 'link' => fn ($s) => route('admin.subscriptions.show', $s)])
@endsection
