@extends('layouts.reseller')
@section('title', 'Acrylic stand for '.$account->name)
@section('content')
<a href="{{ route('reseller.customers.show', $account->id) }}" class="text-sm text-emerald-700">← {{ $account->name }}</a>
<h1 class="h1 mb-4 mt-2">Acrylic QR stand for {{ $account->name }}</h1>

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800 ring-1 ring-rose-200">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

@if ($campaigns->isEmpty())
    <div class="card text-center text-slate-600">This customer has no QR code yet. <a class="font-semibold text-emerald-700 underline" href="{{ route('reseller.customers.setup', $account->id) }}">Set up the business and QR first</a>.</div>
@else
<div class="grid gap-8 lg:grid-cols-[340px,1fr]" x-data="{ headline: @js(old('headline', $headlines[0])), subline: @js(old('subline', $sublines[0])), qty: {{ (int) old('quantity', $product->min_quantity) }} }">
    {{-- Artwork preview (the exact design is frozen when the order is placed) --}}
    <div class="flex justify-center">
        <div class="flex h-[480px] w-[320px] flex-col items-center justify-between rounded-2xl bg-gradient-to-b from-white to-slate-50 p-6 text-center shadow-xl ring-1 ring-slate-200">
            <div>
                @if ($logo = $campaign->profile->logoUrl())<img src="{{ $logo }}" alt="" class="mx-auto h-14 w-14 rounded-full bg-white object-contain">@endif
                <div class="mt-2 text-lg font-bold">{{ $campaign->profile->name }}</div>
            </div>
            <div>
                <div class="text-xl font-extrabold" style="color: {{ $campaign->brand_color }}" x-text="headline"></div>
                <img src="{{ $qr }}" class="mx-auto mt-3 w-44" alt="QR code">
                <div class="mt-2 text-sm text-slate-600" x-text="subline"></div>
            </div>
            <div class="text-[10px] text-slate-400">Powered by Apollo Review</div>
        </div>
    </div>

    <form method="POST" action="{{ route('reseller.customers.stand.store', $account->id) }}" class="card space-y-4">@csrf
        <div><label class="label" for="campaign_id">QR code on the stand</label>
            <select id="campaign_id" name="campaign_id" class="input" onchange="window.location = '{{ route('reseller.customers.stand', $account->id) }}?campaign=' + this.value">
                @foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected($c->id === $campaign->id)>{{ $c->profile->name }} — {{ $c->name }}</option>@endforeach
            </select></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Headline</label><select name="headline" x-model="headline" class="input">@foreach ($headlines as $h)<option>{{ $h }}</option>@endforeach</select></div>
            <div><label class="label">Sub-line</label><select name="subline" x-model="subline" class="input">@foreach ($sublines as $s)<option>{{ $s }}</option>@endforeach</select></div>
            <div><label class="label">Quantity</label><input type="number" name="quantity" x-model.number="qty" min="{{ $product->min_quantity }}" max="{{ $product->max_quantity }}" class="input w-32" required></div>
            <div><span class="label">Price for you</span>
                <div class="text-xl font-bold"><span x-text="'₹' + ({{ $prices['net'] }} * qty / 100).toLocaleString('en-IN', { minimumFractionDigits: 2 })"></span></div>
                <div class="text-xs text-slate-500">{{ inr($prices['net']) }} each{{ $prices['net'] < $prices['customer'] ? ' (customer price '.inr($prices['customer']).')' : '' }}{{ $product->shipping_charge ? ' + delivery '.inr($product->shipping_charge) : '' }}. {{ gst_enabled() ? 'Prices include GST.' : 'No GST is charged.' }}</div></div>
        </div>

        <fieldset class="space-y-3">
            <legend class="font-semibold">Deliver to</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <input name="ship_name" required placeholder="Recipient name" class="input" value="{{ old('ship_name', $ship['name']) }}" aria-label="Recipient name">
                <input name="ship_mobile" required placeholder="Mobile" class="input" value="{{ old('ship_mobile', $ship['mobile']) }}" aria-label="Mobile">
                <input name="ship_address" required placeholder="Address" class="input sm:col-span-2" value="{{ old('ship_address', $ship['address']) }}" aria-label="Address">
                <input name="ship_city" required placeholder="City" class="input" value="{{ old('ship_city', $ship['city']) }}" aria-label="City">
                <select name="ship_state_code" class="input" aria-label="State">@foreach ($states as $code => $state)<option value="{{ $code }}" @selected(old('ship_state_code', $ship['state_code']) == $code)>{{ $state }}</option>@endforeach</select>
                <input name="ship_pin" required placeholder="PIN code" maxlength="6" inputmode="numeric" class="input" value="{{ old('ship_pin') }}" aria-label="PIN code">
            </div>
        </fieldset>

        <p class="text-sm text-slate-600"><strong>Invoice to:</strong> {{ $billTo['legal_name'] }}@if ($billTo['gstin']) · GSTIN {{ $billTo['gstin'] }}@endif. <a class="underline" href="{{ route('reseller.profile') }}">Change in Profile</a>.</p>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="approve" value="1" required class="mt-1 rounded"> <span>I checked the business name, logo and QR code with the customer and approve this artwork for printing. Printed stands cannot be changed.</span></label>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required class="mt-1 rounded"> <span>I am buying this stand for {{ $account->name }} and will pay online now.</span></label>
        <button class="btn bg-emerald-700 text-white">Continue to payment</button>
    </form>
</div>
@endif
@endsection
