@extends('layouts.reseller')
@section('title', $account->name)
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="h1">{{ $account->name }}</h1><p class="muted">{{ $account->owner?->name }} · {{ $account->owner?->email }} · {{ $account->owner?->displayMobile() }}</p></div>
    <div class="flex flex-wrap gap-2">
        @if ($canManage)
            <a href="{{ route('reseller.customers.setup', $account->id) }}" class="btn bg-emerald-700 text-white">⚙️ Set up profile, questions & QR</a>
            <a href="{{ route('reseller.customers.feedback', $account->id) }}" class="btn-secondary">⭐ Reviews & answers</a>
        @endif
        <a href="{{ route('reseller.customers.pay', $account->id) }}" class="btn-secondary">Pay subscription / renewal</a>
        <a href="{{ route('reseller.customers.whatsapp', $account->id) }}" class="btn-secondary">WhatsApp package</a>
        <a href="{{ route('reseller.customers.stand', $account->id) }}" class="btn-secondary">🪧 Acrylic stand</a>
        @if (current_reseller()->wallet_enabled)<a href="{{ route('reseller.purchase.form', $account->id) }}" class="btn-secondary">Purchase with wallet</a>@endif
    </div>
</div>
@error('payment')<p class="mt-4 rounded bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror
@include('reseller.customers._login-card')
@php $owner = $account->owner; @endphp
@if ($owner && ($owner->must_change_password || $owner->activation_token))
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 p-3 text-sm ring-1 ring-slate-200">
        <span>🔑 The customer has not set their own password yet{{ $owner->credentials_sent_at ? ' (login emailed '.$owner->credentials_sent_at->format('d M Y H:i').')' : '' }}.</span>
        <form method="POST" action="{{ route('reseller.customers.invitations.resend', $owner->id) }}" data-confirm="Generate a new password for this customer? The old one stops working.">@csrf
            <button class="text-emerald-700 underline">Reset & send new password</button></form>
    </div>
@endif
@unless ($canManage)<p class="mt-4 rounded bg-amber-50 p-3 text-sm text-amber-800">The customer has revoked partner access to their configuration. Subscription status remains visible.</p>@endunless
@if ($canManage && $campaigns->isEmpty())
    <p class="mt-4 rounded bg-sky-50 p-3 text-sm text-sky-800">No business profile yet. <a class="font-semibold underline" href="{{ route('reseller.customers.setup', $account->id) }}">Set it up now</a>: profile → services → questions → pay → QR code.</p>
@endif

<h2 class="h2 mt-6 mb-3">QR campaigns & subscriptions</h2>
@include('shared.table', ['rows' => $campaigns, 'columns' => [
    'Campaign' => fn ($c) => $c->name, 'Status' => fn ($c) => badge($c->status), 'Plan' => fn ($c) => $c->subscription?->snapshot('name') ?? '—',
    'Expires' => fn ($c) => $c->subscription?->expires_at?->format('d M Y') ?? '—',
    'Subscription' => fn ($c) => $c->subscription ? badge($c->subscription->isUsable() ? $c->subscription->status : 'expired') : '—',
    'QR' => fn ($c) => $canManage ? new \Illuminate\Support\HtmlString('<a class="text-emerald-700 underline" href="'.e(route('reseller.customers.setup', [$account->id, 'profile' => $c->business_profile_id, 'step' => 'qr'])).'">'
        .($c->subscription?->isUsable() && $c->active_questionnaire_version_id ? 'Download QR' : 'Setup').'</a>') : '—',
    'Pay' => fn ($c) => new \Illuminate\Support\HtmlString('<a class="font-semibold text-emerald-700" href="'.e(route('reseller.customers.pay', [$account->id, 'campaign' => $c->id, 'plan' => $c->subscription?->snapshot('plan_id')])).'">'
        .($c->subscription && ! $c->subscription->is_trial ? 'Pay renewal' : 'Pay subscription').'</a>'),
    'Customer pays' => fn ($c) => $c->subscription ? new \Illuminate\Support\HtmlString('<form method="POST" action="'.route('reseller.customers.remind', [$account->id, $c->subscription->id]).'">'.csrf_field().'<button class="text-slate-600 underline">Send reminder + payment link</button></form>') : '—',
]])

@if ($canManage && $profiles->isNotEmpty())
<h2 class="h2 mt-6 mb-3">Business profiles</h2>
@include('shared.table', ['rows' => $profiles, 'columns' => ['Name' => fn ($p) => \App\View\Cells::business($p, null, 30, $p->slug ? '/'.$p->slug : null), 'City' => fn ($p) => $p->city, 'Industry' => fn ($p) => $p->industry?->name ?? $p->custom_industry, 'Google link set' => fn ($p) => $p->google_review_url ? 'Yes' : 'No',
    '' => fn ($p) => new \Illuminate\Support\HtmlString('<a class="text-emerald-700 underline" href="'.e(route('reseller.customers.setup', [$account->id, 'profile' => $p->id])).'">Edit setup</a>')]])
@endif

<h2 class="h2 mt-6 mb-3">Orders for this customer</h2>
@include('shared.table', ['rows' => $orders, 'columns' => [
    'Order' => fn ($o) => $o->number, 'Date' => fn ($o) => $o->created_at->format('d M Y'),
    'Paid by' => fn ($o) => $o->purchaser_type === 'reseller' ? 'You' : 'Customer',
    'Item' => fn ($o) => $o->items->map(fn ($i) => label($i->item_type))->unique()->implode(', '),
    'Total' => fn ($o) => inr($o->total_amount), 'Status' => fn ($o) => badge($o->status),
    '' => fn ($o) => $o->status === 'pending_payment' && $o->purchaser_type === 'reseller' && $o->channel === 'reseller_referral'
        ? new \Illuminate\Support\HtmlString('<a class="text-emerald-700 underline" href="'.e(route('reseller.customer-payments.pay', $o)).'">Complete payment</a>') : '',
]])
@endsection
