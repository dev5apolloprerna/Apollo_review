@extends('layouts.public')
@section('title', 'Pricing')
@section('description', 'Apollo Review pricing — monthly, half-yearly and annual plans. All prices include GST.')

@section('content')
@if ($trial['enabled'])
<div class="bg-brand-600 py-3 text-center text-sm text-white">Start free: {{ $trial['days'] }} days or {{ $trial['ai'] }} AI review drafts — whichever comes first. No credit card.</div>
@endif
@include('public.partials.plans', ['plans' => $plans])

<section class="mx-auto grid max-w-7xl gap-6 px-4 md:grid-cols-3">
    <div class="card">
        <h3 class="h2">Additional QR campaigns</h3>
        <p class="muted mt-1">Add more locations or departments under the same login.</p>
        <ul class="mt-4 space-y-2 text-sm">@foreach ($qrPlans as $p)<li class="flex justify-between"><span>{{ $p->name }}</span><strong>{{ inr($p->offer_price ?? $p->regular_price) }}</strong></li>@endforeach</ul>
    </div>
    <div class="card">
        <h3 class="h2">Additional AI drafts</h3>
        <p class="muted mt-1">Top up AI review generations on an active plan.</p>
        <ul class="mt-4 space-y-2 text-sm">@foreach ($aiPackages as $p)<li class="flex justify-between"><span>{{ $p->name }}</span><strong>{{ inr($p->price) }}</strong></li>@endforeach</ul>
    </div>
    @if ($stand)
    <div class="card">
        <h3 class="h2">{{ $stand->name }}</h3>
        <p class="muted mt-1">4 × 6 in, 3 mm acrylic with your logo, name and permanent QR.</p>
        <p class="mt-4 text-2xl font-bold">{{ inr($stand->offer_price ?? $stand->regular_price) }}</p>
        <p class="text-xs text-slate-500">incl. GST · delivery charges extra{{ $stand->shipping_charge ? ' ('.inr($stand->shipping_charge).')' : '' }}</p>
    </div>
    @endif
</section>

@if ($combos)
<section class="mx-auto max-w-7xl px-4 py-12">
    <h2 class="text-2xl font-bold">Combination offers</h2>
    <div class="mt-6 grid gap-4 md:grid-cols-2">@foreach ($combos as $c)<div class="card flex items-center justify-between"><span class="font-medium">{{ $c['name'] }}</span><span class="text-xl font-bold">{{ inr($c['price']) }}</span></div>@endforeach</div>
</section>
@endif

@if ($faqs->isNotEmpty())
<section class="mx-auto max-w-3xl px-4 py-12">
    <h2 class="text-2xl font-bold">Pricing FAQ</h2>
    <div class="mt-6 divide-y rounded-xl ring-1 ring-slate-200">@foreach ($faqs as $f)<details class="p-5"><summary class="cursor-pointer font-medium">{{ $f->question }}</summary><p class="mt-2 text-slate-600">{{ $f->answer }}</p></details>@endforeach</div>
</section>
@endif
@endsection
