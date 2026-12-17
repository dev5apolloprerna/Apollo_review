@extends('layouts.admin')
@section('title', 'Customer Subscriptions')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Subscriptions</h1>
    <form class="flex flex-wrap gap-2">
        <select name="status" class="input w-auto"><option value="">Any status</option>@foreach (array_keys(\App\Models\Subscription::TRANSITIONS) as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
        <select name="source" class="input w-auto"><option value="">Any source</option>@foreach (['direct', 'reseller_wallet', 'complimentary', 'trial'] as $s)<option value="{{ $s }}" @selected(request('source') === $s)>{{ label($s) }}</option>@endforeach</select>
        <select name="trial" class="input w-auto"><option value="">Trial & paid</option><option value="1" @selected(request('trial') === '1')>Trials</option><option value="0" @selected(request('trial') === '0')>Paid</option></select>
        <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="expiring" value="1" @checked(request('expiring'))> Expiring in 30d</label>
        <button class="btn-secondary">Filter</button></form></div>
@include('shared.table', ['rows' => $subs, 'columns' => [
    'Customer' => fn ($s) => $s->businessAccount->name, 'Campaign' => fn ($s) => $s->campaign?->name, 'Plan' => fn ($s) => $s->snapshot('name'), 'Source' => fn ($s) => label($s->source), 'Purchased by' => fn ($s) => ($o = $s->purchases->last()?->order) ? ($o->purchaser_type === 'reseller' ? 'Reseller: '.$o->reseller?->company_name : 'Customer') : '—', 
    'Status' => fn ($s) => badge($s->status), 'Expires' => fn ($s) => $s->expires_at?->format('d M Y'), 'AI used' => fn ($s) => $s->ai_used.' / '.$s->ai_allowance, 'Auto-renew' => fn ($s) => $s->auto_renew ? 'On' : 'Off',
], 'link' => fn ($s) => route('admin.subscriptions.show', $s)])
@endsection
