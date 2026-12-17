@extends('layouts.admin')
@section('title', 'Subscription #'.$sub->id)
@section('content')
@php $admin = auth('admin')->user(); @endphp
<a href="{{ route('admin.customers.show', $sub->business_account_id) }}" class="text-sm text-brand-700">← {{ $sub->businessAccount->name }}</a>
<h1 class="h1 mt-2">{{ $sub->campaign?->name }} — {{ $sub->snapshot('name') }}</h1>
<div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-6">
    @include('shared.stat', ['label' => 'Status', 'value' => label($sub->status)])
    @include('shared.stat', ['label' => 'Started', 'value' => $sub->starts_at?->format('d M Y') ?? '—'])
    @include('shared.stat', ['label' => 'Expires', 'value' => $sub->expires_at?->format('d M Y') ?? '—'])
    @include('shared.stat', ['label' => 'AI used / allowance', 'value' => $sub->ai_used.' / '.$sub->ai_allowance])
    @include('shared.stat', ['label' => 'Source', 'value' => label($sub->source)])
    @include('shared.stat', ['label' => 'Auto-renew', 'value' => $sub->auto_renew ? 'On ('.$sub->mandate?->status.')' : 'Off'])
</div>
@if ($sub->is_trial && $sub->ai_used >= $sub->ai_allowance)<p class="mt-4 rounded bg-amber-50 p-3 text-sm text-amber-800">This trial has exhausted its AI allowance. A time-only extension will NOT restore AI drafting — add AI credits as well if intended.</p>@endif

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    @if ($admin->hasPermission('subscriptions.extend'))
    <form method="POST" action="{{ route('admin.subscriptions.extend.preview', $sub) }}" class="card space-y-3" x-data="{ mode: 'days' }">@csrf
        <h2 class="h2">Extend subscription (complimentary)</h2>
        <p class="muted">Active: extends from current expiry. Expired: from today unless you choose a start date. Creates no payment, invoice or revenue.</p>
        <div class="flex flex-wrap gap-2">@foreach ([7, 14, 30, 90, 180, 365] as $d)<button type="button" @click="mode='days'; $refs.days.value={{ $d }}" class="btn-secondary btn-sm">{{ $d }} days</button>@endforeach</div>
        <select name="mode" x-model="mode" class="input"><option value="days">By days</option><option value="months">By months</option><option value="until_date">Until a date</option></select>
        <input x-show="mode==='days'" x-ref="days" name="days" type="number" min="1" placeholder="Days" class="input">
        <input x-show="mode==='months'" x-cloak name="months" type="number" min="1" placeholder="Months" class="input">
        <input x-show="mode==='until_date'" x-cloak name="until" type="date" class="input">
        @if (! $sub->isUsable())<div><label class="label">Start from (optional, expired only)</label><input name="start_from" type="date" class="input"></div>@endif
        <div><label class="label">Additional AI credits (optional)</label><input name="additional_ai" type="number" min="0" value="0" class="input"></div>
        @if ($sub->auto_renew && $sub->mandate)
            <div><label class="label">Auto-renew coordination (required)</label><select name="mandate_resolution" class="input" required><option value="">Choose…</option><option value="cancel_mandate">Cancel current mandate (customer re-authorises later)</option><option value="gateway_updated">I have updated the next billing date in Razorpay</option></select></div>
        @endif
        <input name="reason" required placeholder="Reason (audited, required)" class="input">
        <button class="btn-primary">Preview extension</button>
    </form>
    <form method="POST" action="{{ route('admin.subscriptions.paid-extension', $sub) }}" class="card h-fit space-y-3">@csrf
        <h2 class="h2">Paid extension</h2>
        <p class="muted">Sends the customer a payment link. Applied only after verified payment, with a normal GST invoice.</p>
        <div class="grid grid-cols-3 gap-2"><input name="days" type="number" required placeholder="Days" class="input"><input name="price" required placeholder="Price ₹ (incl GST)" class="input"><input name="additional_ai" type="number" placeholder="AI credits" class="input"></div>
        <button class="btn-secondary">Create order & send link</button>
    </form>
    @endif
    @if ($admin->hasPermission('entitlements.grant'))
    <form method="POST" action="{{ route('admin.subscriptions.ai-credits', $sub) }}" class="card h-fit space-y-3">@csrf
        <h2 class="h2">Add AI credits only</h2>
        <input name="credits" type="number" min="1" required placeholder="Credits" class="input"><input name="reason" required placeholder="Reason" class="input">
        <button class="btn-secondary">Grant credits</button>
    </form>
    @endif
</div>

<h2 class="h2 mb-3 mt-8">Extension audit trail</h2>
@include('shared.table', ['rows' => $sub->extensions->sortByDesc('id'), 'columns' => [
    'When' => fn ($e) => $e->created_at->format('d M Y H:i'), 'Admin' => fn ($e) => $e->admin?->name ?? 'System (paid order)', 'Type' => fn ($e) => label($e->extension_type),
    'Expiry' => fn ($e) => ($e->previous_expires_at?->format('d M Y') ?? '—').' → '.$e->new_expires_at->format('d M Y'), 'AI' => fn ($e) => $e->previous_ai_allowance.' → '.$e->new_ai_allowance,
    'Payment ref' => fn ($e) => $e->payment_reference ?? '—', 'Mandate' => fn ($e) => $e->mandate_resolution ?? '—', 'Reason' => fn ($e) => $e->reason,
]])
<h2 class="h2 mb-3 mt-8">Purchases of this subscription</h2>
@include('shared.table', ['rows' => $sub->purchases, 'columns' => [
    'Order' => fn ($i) => $i->order->number, 'Purchased by' => fn ($i) => $i->order->purchaser_type === 'reseller' ? 'Reseller: '.$i->order->reseller?->company_name : 'Customer',
    'From' => fn ($i) => $i->term_starts_at?->format('d M Y') ?? '—', 'To' => fn ($i) => $i->term_ends_at?->format('d M Y') ?? '—', 'Amount' => fn ($i) => inr($i->total_amount),
    'Transaction ID' => fn ($i) => $i->order->payments->whereNotIn('status', ['failed'])->first()?->gateway_payment_id ?? '—', 'Status' => fn ($i) => badge($i->order->status),
], 'empty' => 'No purchases: trial or complimentary.'])
@endsection
