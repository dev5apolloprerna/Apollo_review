@extends('layouts.admin')
@section('title', $account->name)
@section('content')
@php $admin = auth('admin')->user(); @endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="h1">{{ $account->name }}</h1><p class="muted">Account #{{ $account->id }} · {{ badge($account->status) }} · joined {{ $account->created_at->format('d M Y') }} · trial {{ $account->trial_used ? 'used' : 'unused' }}</p></div>
    <a href="{{ route('admin.feedback.index', ['account' => $account->id]) }}" class="btn-primary">View all feedback &amp; reviews →</a>
</div>

<nav class="mt-4 flex flex-wrap gap-2 text-sm" aria-label="Sections">
    @foreach (['details' => 'Details', 'profiles' => 'Business profiles', 'feedback' => 'Feedback & reviews', 'campaigns' => 'QR campaigns', 'subscriptions' => 'Subscriptions', 'orders' => 'Orders & invoices'] as $id => $name)
        <a href="#{{ $id }}" class="rounded-full bg-white px-3 py-1 ring-1 ring-slate-200 hover:bg-slate-50">{{ $name }}</a>
    @endforeach
</nav>

<div class="mt-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
    @foreach ($stats as $name => $value)
        <div class="card p-4"><div class="text-xs text-slate-500">{{ $name }}</div><div class="mt-1 text-xl font-bold">{{ $value }}</div></div>
    @endforeach
</div>
<div id="details"></div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card"><h2 class="h2">Users</h2><ul class="mt-2 text-sm">@foreach ($account->users as $u)<li>{{ $u->name }} · {{ $u->email }} · {{ $u->mobile }} <span class="text-slate-400">({{ $u->role }}{{ $u->email_verified_at ? ', verified' : '' }})</span></li>@endforeach</ul>
        <h2 class="h2 mt-4">Billing profiles</h2><ul class="mt-2 text-sm">@forelse ($account->billingProfiles as $b)<li>{{ $b->legal_name }} · {{ $b->gstin ?: 'Unregistered' }} · {{ $b->state }}</li>@empty<li class="text-slate-400">None</li>@endforelse</ul>
        <h2 class="h2 mt-4">AI usage</h2><ul class="mt-2 text-sm">@foreach ($aiUsage as $u)<li>{{ label($u->request_type) }} · {{ $u->status }}: {{ $u->c }}</li>@endforeach</ul></div>

    @if ($admin->hasPermission('customers.manage'))
    <div class="card space-y-4">
        <form method="POST" action="{{ route('admin.customers.status', $account) }}" class="space-y-2">@csrf<h2 class="h2">Account status</h2>
            <select name="status" class="input">@foreach (['active', 'suspended', 'deleted'] as $s)<option @selected($account->status === $s)>{{ $s }}</option>@endforeach</select>
            <input name="reason" required placeholder="Reason (audited)" class="input"><button class="btn-secondary btn-sm">Update</button></form>
        <form method="POST" action="{{ route('admin.customers.notes', $account) }}" class="space-y-2">@csrf<h2 class="h2">Admin notes</h2><textarea name="admin_notes" rows="3" class="input">{{ $account->admin_notes }}</textarea><button class="btn-secondary btn-sm">Save notes</button></form>
    </div>
    @endif

    <div class="card space-y-4">
        <div><h2 class="h2">Reseller attribution</h2><p class="text-sm">{{ $account->resellerAssignment?->reseller?->company_name ?? 'Direct customer' }} @if ($account->resellerAssignment)<span class="text-slate-400">({{ $account->resellerAssignment->source }}, {{ $account->resellerAssignment->attributed_at->format('d M Y') }})</span>@endif</p></div>
        @if ($admin->hasPermission('resellers.manage'))
        <form method="POST" action="{{ route('admin.customers.transfer', $account) }}" class="space-y-2">@csrf
            <select name="reseller_id" class="input"><option value="">— Direct (no reseller) —</option>@foreach ($resellers as $r)<option value="{{ $r->id }}">{{ $r->company_name }} ({{ $r->code }})</option>@endforeach</select>
            <input name="reason" required placeholder="Reason for transfer (audited)" class="input"><button class="btn-secondary btn-sm">Transfer attribution</button>
            <p class="help">Already-earned commissions are not changed.</p></form>
        @endif
        @if ($transfers->isNotEmpty())<ul class="text-xs text-slate-500">@foreach ($transfers as $t)<li>{{ $t->created_at->format('d M Y') }} by {{ $t->admin->name }}: {{ $t->reason }}</li>@endforeach</ul>@endif
        @if ($admin->hasPermission('entitlements.grant'))
        <form method="POST" action="{{ route('admin.customers.grant-qr', $account) }}" class="space-y-2 border-t pt-4">@csrf<h2 class="h2">Grant complimentary QR</h2>
            <div class="grid grid-cols-2 gap-2"><input name="days" type="number" required placeholder="Days" class="input"><input name="ai" type="number" required placeholder="AI drafts" class="input"></div>
            <input name="reason" required placeholder="Reason" class="input"><button class="btn-secondary btn-sm">Grant</button></form>
        @endif
    </div>
</div>

<h2 id="profiles" class="h2 mb-3 mt-8">Business profiles</h2>
@include('shared.table', ['rows' => $account->profiles, 'columns' => [
    'Profile' => fn ($p) => $p->name, 'Industry' => fn ($p) => $p->industry?->name ?? $p->custom_industry ?? '—',
    'City' => fn ($p) => trim(($p->city ?? '').', '.($p->state ?? ''), ', ') ?: '—', 'Language' => fn ($p) => strtoupper((string) $p->preferred_language),
    'Google review link' => fn ($p) => $p->google_review_url ? new \Illuminate\Support\HtmlString('<a href="'.e($p->google_review_url).'" target="_blank" rel="noopener" class="text-brand-700 hover:underline">Open ↗</a>') : 'Not set',
    'Active' => fn ($p) => $p->is_active ? 'Yes' : 'No',
], 'empty' => 'No business profile yet.'])

<div id="feedback" class="mb-3 mt-8 flex items-center justify-between"><h2 class="h2">Latest feedback &amp; reviews</h2><a href="{{ route('admin.feedback.index', ['account' => $account->id]) }}" class="text-sm text-brand-700">See all →</a></div>
@include('shared.table', ['rows' => $recentFeedback, 'columns' => [
    'Date' => fn ($s) => $s->completed_at->format('d M Y, h:i A'), 'Campaign' => fn ($s) => $s->campaign->name,
    'Rating' => fn ($s) => new \Illuminate\Support\HtmlString(view('shared.rating', ['session' => $s])->render()),
    'Product/service' => fn ($s) => $s->productService?->name ?? '—',
    'Comment' => fn ($s) => \Illuminate\Support\Str::limit($s->additional_comments ?? '', 50) ?: '—', 'AI drafts' => fn ($s) => $s->drafts_count,
], 'link' => fn ($s) => route('admin.feedback.show', $s), 'empty' => 'No feedback received yet.'])

<h2 id="campaigns" class="h2 mb-3 mt-8">QR campaigns</h2>
@include('shared.table', ['rows' => $campaigns, 'columns' => [
    'Campaign' => fn ($c) => $c->name, 'Public ID' => fn ($c) => $c->public_id, 'Status' => fn ($c) => badge($c->status),
    'Plan' => fn ($c) => $c->subscription?->snapshot('name') ?? '—', 'Expires' => fn ($c) => $c->subscription?->expires_at?->format('d M Y') ?? '—',
    'Grant' => fn ($c) => $admin->hasPermission('entitlements.grant') ? new \Illuminate\Support\HtmlString('<form method="POST" class="flex gap-1" action="'.route('admin.campaigns.grant-subscription', $c).'">'.csrf_field().'<input name="days" type="number" placeholder="days" required class="input w-20 py-1"><input name="ai" type="number" placeholder="AI" required class="input w-20 py-1"><input name="reason" placeholder="reason" required class="input w-28 py-1"><button class="btn-secondary btn-sm">Comp. sub</button></form>') : '',
]])

<h2 id="subscriptions" class="h2 mb-3 mt-8">Subscriptions</h2>
@include('shared.table', ['rows' => $subscriptions, 'columns' => [
    'Campaign' => fn ($s) => $s->campaign?->name, 'Plan' => fn ($s) => $s->snapshot('name'), 'Source' => fn ($s) => label($s->source), 'Status' => fn ($s) => badge($s->status),
    'Expires' => fn ($s) => $s->expires_at?->format('d M Y'), 'AI' => fn ($s) => $s->ai_used.' / '.$s->ai_allowance, 'Extensions' => fn ($s) => $s->extensions->count(),
], 'link' => fn ($s) => route('admin.subscriptions.show', $s)])

<h2 id="orders" class="h2 mb-3 mt-8">Orders & invoices</h2>
@include('shared.table', ['rows' => $orders, 'columns' => ['Order' => fn ($o) => $o->number, 'Date' => fn ($o) => $o->created_at->format('d M Y'), 'Channel' => fn ($o) => label($o->channel), 'Total' => fn ($o) => inr($o->total_amount), 'Status' => fn ($o) => badge($o->status), 'Invoice' => fn ($o) => $o->invoice?->number ?? '—'], 'link' => fn ($o) => route('admin.orders.show', $o)])

@if ($complimentary->isNotEmpty())
<h2 class="h2 mb-3 mt-8">Complimentary entitlements</h2>
@include('shared.table', ['rows' => $complimentary, 'columns' => ['Date' => fn ($c) => $c->created_at->format('d M Y'), 'Type' => fn ($c) => label($c->type), 'Days' => fn ($c) => $c->days, 'Qty/AI' => fn ($c) => $c->quantity, 'Admin' => fn ($c) => $c->admin?->name, 'Reason' => fn ($c) => $c->reason]])
@endif
@endsection
