@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
@php $gstOn = gst_enabled(); @endphp
<h1 class="h1 mb-4">Checkout</h1>

@if (! $cart)
    {{-- Plan picker for a campaign --}}
    <form method="GET" action="{{ route('checkout') }}" class="card max-w-3xl space-y-4">
        <div><label class="label">QR campaign</label><select name="campaign" class="input">@foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected($campaignId == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($plans as $p)
                <label class="cursor-pointer rounded-xl p-4 ring-1 ring-slate-200 has-[:checked]:ring-2 has-[:checked]:ring-brand-500">
                    <input type="radio" name="plan" value="{{ $p->id }}" required class="mr-2">
                    <span class="font-semibold">{{ $p->name }}</span>
                    <div class="mt-1 text-2xl font-bold">{{ inr(app(\App\Services\Billing\PricingService::class)->planPrice($p)) }}</div>
                    <div class="text-xs text-slate-500">{{ $p->duration }} {{ $p->duration_unit }}s · {{ number_format($p->ai_allowance) }} AI drafts @if ($p->whatsapp_messages)· {{ number_format($p->whatsapp_messages) }} WhatsApp messages @endif @if ($gstOn)· incl. GST @endif</div>
                </label>
            @endforeach
        </div>
        <button class="btn-primary">Continue</button>
    </form>
@elseif ($billingProfiles->isEmpty())
    <div class="card max-w-2xl">
        <h2 class="h2">Add billing details</h2>
        <p class="muted">{{ $gstOn ? 'Required for your GST tax invoice.' : 'Required for your invoice.' }} We filled in the details you already gave us — check them, edit if needed and add what is missing.</p>
        @include('customer.billing.profile-fields', ['profile' => $billingPrefill, 'action' => route('billing-profiles.store'), 'method' => 'POST', 'returnTo' => request()->getRequestUri()])
    </div>
@else
<form method="POST" action="{{ route('checkout.store') }}" class="grid gap-6 lg:grid-cols-3">@csrf
    <input type="hidden" name="cart" value="{{ $cartToken }}">
    <div class="space-y-6 lg:col-span-2">
        <div class="card">
            <h2 class="h2">Billing details</h2>
            <div class="mt-3 space-y-2">
                @foreach ($billingProfiles as $b)
                    <label class="flex items-start gap-3 rounded-lg p-3 ring-1 ring-slate-200"><input type="radio" name="billing_profile_id" value="{{ $b->id }}" @checked(request('billing_profile_id', $billingProfiles->first()->id) == $b->id) onchange="location.search = new URLSearchParams({...Object.fromEntries(new URLSearchParams(location.search)), billing_profile_id: this.value})">
                        <span class="min-w-0 flex-1 text-sm"><strong>{{ $b->legal_name }}</strong>@if ($b->gstin) · GSTIN {{ $b->gstin }}@endif
                            @if ($b->contact_name)<br>Contact: {{ $b->contact_name }}@endif
                            <br>{{ $b->email }}@if ($b->mobile) · {{ $b->mobile }}@endif
                            <br>{{ $b->address }}, {{ $b->city }}, {{ $b->state }} {{ $b->pin_code }}</span>
                        <a href="{{ route('billing-profiles.edit', ['billing_profile' => $b->id, 'return_to' => request()->getRequestUri()]) }}" class="shrink-0 text-sm font-semibold text-brand-700 hover:underline">Edit</a></label>
                @endforeach
                <a href="{{ route('billing-profiles.create', ['return_to' => request()->getRequestUri()]) }}" class="text-sm text-brand-700">+ Add billing profile</a>
            </div>
        </div>
        @if ($preview && collect($preview['items'])->contains('item_type', 'acrylic_stand') || collect($cart)->contains(fn ($c) => in_array($c['type'], ['acrylic_stand', 'combo'])))
        <div class="card">
            <h2 class="h2">Shipping address</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input name="ship_name" required placeholder="Recipient name" class="input" value="{{ old('ship_name', request('ship_name')) }}">
                <input name="ship_mobile" required placeholder="Mobile" class="input" value="{{ old('ship_mobile', request('ship_mobile')) }}">
                <input name="ship_address" required placeholder="Address" class="input sm:col-span-2" value="{{ old('ship_address', request('ship_address')) }}">
                <input name="ship_city" required placeholder="City" class="input" value="{{ old('ship_city', request('ship_city')) }}">
                <select name="ship_state_code" class="input">@foreach ($states as $c => $s)<option value="{{ $c }}" @selected(old('ship_state_code', request('ship_state_code', '24')) == $c)>{{ $s }}</option>@endforeach</select>
                <input name="ship_pin" required placeholder="PIN code" maxlength="6" class="input" value="{{ old('ship_pin', request('ship_pin')) }}">
            </div>
            @if ($gstOn)<p class="help mt-2">GST for goods is based on the delivery state.</p>@endif
        </div>
        @endif
        <div class="card space-y-3">
            <div class="flex gap-2"><input name="coupon" value="{{ request('coupon') }}" placeholder="Coupon code" class="input uppercase"><button formmethod="GET" formaction="{{ route('checkout') }}" formnovalidate class="btn-secondary">Apply</button></div>
            @if ($autoRenewEligible)
                <label class="flex items-start gap-2 text-sm"><input type="hidden" name="auto_renew" value="0"><input type="checkbox" name="auto_renew" value="1" class="mt-1 rounded"> <span>I’d like to set up auto-renew after this payment (requires a separate authorisation — you will not be charged automatically without it).</span></label>
            @endif
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_terms" value="1" required class="mt-1 rounded"> <span>I agree to the
                @foreach ($policies as $p)<a target="_blank" class="underline" href="{{ route('policy', $p->slug) }}">{{ $p->title }}</a>{{ ! $loop->last ? ', ' : '' }}@endforeach.</span></label>
        </div>
    </div>

    <div class="card h-fit">
        <h2 class="h2">Order summary</h2>
        @if ($error)
            <p class="mt-3 rounded bg-rose-50 p-3 text-sm text-rose-700">{{ $error }}</p>
        @elseif ($preview)
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ($preview['items'] as $i)
                    <li><div class="flex justify-between gap-2"><span>{{ $i['description'] }} × {{ $i['quantity'] }}</span><span>{{ inr($i['gross_amount']) }}</span></div>
                        @if ($i['discount_amount'])<div class="flex justify-between text-emerald-700"><span>Discount</span><span>−{{ inr($i['discount_amount']) }}</span></div>@endif</li>
                @endforeach
            </ul>
            <dl class="mt-4 space-y-1 border-t pt-3 text-sm">
                @if ($gstOn)
                    <div class="flex justify-between"><dt>Taxable value</dt><dd>{{ inr($preview['taxable_amount']) }}</dd></div>
                    @if ($preview['is_interstate'])
                        <div class="flex justify-between"><dt>IGST</dt><dd>{{ inr($preview['igst_amount']) }}</dd></div>
                    @else
                        <div class="flex justify-between"><dt>CGST</dt><dd>{{ inr($preview['cgst_amount']) }}</dd></div>
                        <div class="flex justify-between"><dt>SGST</dt><dd>{{ inr($preview['sgst_amount']) }}</dd></div>
                    @endif
                @endif
                @if ($preview['shipping_amount'])<div class="flex justify-between"><dt>Shipping (incl. above)</dt><dd>{{ inr($preview['shipping_amount']) }}</dd></div>@endif
                <div class="flex justify-between border-t pt-2 text-lg font-bold"><dt>Total</dt><dd>{{ inr($preview['total_amount']) }}</dd></div>
            </dl>
            @if ($gstOn)
                <p class="mt-2 text-xs text-slate-500">Place of supply: {{ \App\Support\Gstin::placeName($preview['place_of_supply']) ?: $preview['place_of_supply'] }}. Prices include GST.</p>
            @endif
            <button class="btn-primary mt-4 w-full">Proceed to secure payment</button>
        @endif
    </div>
</form>
@endif
@endsection
