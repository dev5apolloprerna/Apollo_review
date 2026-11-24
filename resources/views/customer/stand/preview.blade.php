@extends('layouts.app')
@section('title', 'Stand artwork preview')
@section('content')
@php $combos = app(\App\Services\Billing\PricingService::class)->combos(); @endphp
<div class="grid gap-8 lg:grid-cols-2" x-data="{ headline: @js($headline), subline: @js($subline) }">
    <div class="flex justify-center">
        <div class="flex h-[480px] w-[320px] flex-col items-center justify-between rounded-2xl bg-gradient-to-b from-white to-slate-50 p-6 text-center shadow-xl ring-1 ring-slate-200">
            <div>
                @if ($campaign->profile->logo_path)<img src="{{ asset('storage/'.$campaign->profile->logo_path) }}" class="mx-auto h-14 w-14 rounded-full object-cover">@endif
                <div class="mt-2 text-lg font-bold">{{ $campaign->profile->name }}</div>
            </div>
            <div><div class="text-xl font-extrabold" style="color: {{ $campaign->brand_color }}" x-text="headline"></div><img src="{{ $qr }}" class="mx-auto mt-3 w-44" alt="QR"><div class="mt-2 text-sm text-slate-600" x-text="subline"></div></div>
            <div class="text-[10px] text-slate-400">Powered by Apollo Review</div>
        </div>
    </div>
    <form method="POST" action="{{ route('stand.approve', $campaign) }}" class="card space-y-4">@csrf
        <h1 class="h1">Customise & approve</h1>
        <div><label class="label">Headline</label><select name="headline" x-model="headline" class="input">@foreach (['Share Your Experience', 'Tell Us How We Did', 'Your Feedback Matters'] as $h)<option>{{ $h }}</option>@endforeach</select></div>
        <div><label class="label">Sub-line</label><select name="subline" x-model="subline" class="input">@foreach (['Scan to tell us how we did', 'Scan to share your feedback', 'Scan to leave a review'] as $h)<option>{{ $h }}</option>@endforeach</select></div>
        <div><label class="label">Quantity</label><input type="number" name="quantity" min="{{ $product->min_quantity }}" max="{{ $product->max_quantity }}" value="1" class="input w-32"></div>
        @if ($combos)
            <div><label class="label">Offer</label><select name="combo" class="input"><option value="">Stand only — {{ inr($product->offer_price ?? $product->regular_price) }} each</option>@foreach ($combos as $c)<option value="{{ $c['code'] }}" @selected($combo === $c['code'])>{{ $c['name'] }} — {{ inr($c['price']) }}</option>@endforeach</select></div>
        @endif
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="approve" value="1" required class="mt-1 rounded"> I approve this artwork for printing. The printed QR is permanent and keeps working after renewals.</label>
        <button class="btn-primary">Approve & continue to checkout</button>
    </form>
</div>
@endsection
