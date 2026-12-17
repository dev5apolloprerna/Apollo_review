@extends('layouts.reseller')
@section('title', 'WhatsApp package for '.$account->name)
@section('content')
<a href="{{ route('reseller.customers.show', $account->id) }}" class="text-sm text-emerald-700">← {{ $account->name }}</a>
<h1 class="h1 mb-4 mt-2">WhatsApp messages for {{ $account->name }}</h1>
<div class="card mb-6">@include('shared.whatsapp-usage')
    @unless ($account->reseller_access_allowed)<p class="mt-3 text-sm text-amber-800">This customer has turned off partner access, so only the packages you bought are counted.</p>@endunless
</div>

<h2 class="h2 mb-3">Buy a package</h2>
@if ($packages->isEmpty())
    <div class="card text-center text-slate-500">No WhatsApp packages are on sale right now.</div>
@else
<form method="POST" action="{{ route('reseller.customers.whatsapp.store', $account->id) }}" class="card space-y-5">@csrf
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($packages as $p)
            <label class="cursor-pointer rounded-xl p-4 ring-1 ring-slate-200 has-[:checked]:ring-2 has-[:checked]:ring-brand-500">
                <input type="radio" name="package_id" value="{{ $p->id }}" required class="mr-2" @checked(old('package_id') == $p->id)><span class="font-semibold">{{ $p->name }}</span>
                <div class="mt-1 text-2xl font-bold">{{ inr($p->net) }}</div>
                @if ($p->net < $p->price)<div class="text-xs text-slate-500">Customer price {{ inr($p->price) }}</div>@endif
                <div class="mt-2 text-sm">{{ number_format($p->messages) }} messages · {{ $p->validity_days }} days</div>
                @if ($p->description)<p class="muted mt-2 text-sm">{{ $p->description }}</p>@endif
            </label>
        @endforeach
    </div>
    <p class="text-sm text-slate-600"><strong>Invoice to:</strong> {{ $billTo['legal_name'] }}@if ($billTo['gstin']) · GSTIN {{ $billTo['gstin'] }}@endif. <a class="underline" href="{{ route('reseller.profile') }}">Change in Profile</a>. {{ gst_enabled() ? 'Prices include GST.' : 'No GST is charged.' }}</p>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required class="mt-1 rounded"> <span>I am buying this package for {{ $account->name }}. The messages can only be used by this customer.</span></label>
    <button class="btn bg-emerald-700 text-white">Continue to payment</button>
</form>
@endif

<h2 class="h2 mb-3 mt-8">Purchase history</h2>
@include('shared.table', ['rows' => $purchases, 'columns' => [
    'Purchased' => fn ($p) => $p->created_at->format('d M Y'), 'Package' => fn ($p) => $p->package_name, 'Paid by' => fn ($p) => $p->purchaser_type === 'reseller' ? 'You' : 'Customer',
    'Messages' => fn ($p) => number_format($p->messages_total), 'Used' => fn ($p) => number_format($p->messages_used), 'Amount' => fn ($p) => inr($p->amount_paid),
    'Transaction ID' => fn ($p) => $p->purchaser_type === 'reseller' ? ($p->payment?->gateway_payment_id ?? 'Wallet') : '—', 'Expires' => fn ($p) => $p->expires_at->format('d M Y'), 'Status' => fn ($p) => badge($p->displayStatus()),
], 'empty' => 'No WhatsApp packages for this customer yet.'])
@endsection
