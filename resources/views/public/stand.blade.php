@extends('layouts.public')
@section('title', $stand->name)
@section('content')
<section class="mx-auto grid max-w-5xl gap-10 px-4 py-16 md:grid-cols-2">
    <div class="grid place-items-center rounded-2xl bg-slate-100 p-10">
        @if (! empty($stand->images[0]))<img src="{{ str_starts_with($stand->images[0], 'http') ? $stand->images[0] : asset('storage/'.$stand->images[0]) }}" alt="{{ $stand->name }}" class="rounded-xl">@else<div class="text-slate-400">Product image</div>@endif
    </div>
    <div>
        <h1 class="text-3xl font-extrabold">{{ $stand->name }}</h1>
        <p class="mt-4 text-slate-600">{{ $stand->description }}</p>
        <ul class="mt-4 space-y-1">@foreach ($stand->specifications ?? [] as $s)<li>• {{ $s }}</li>@endforeach</ul>
        <p class="mt-6 text-3xl font-bold">{{ inr($stand->offer_price ?? $stand->regular_price) }}</p>
        <p class="text-sm text-slate-500">Inclusive of GST. Delivery charges are additional{{ $stand->shipping_charge ? ' ('.inr($stand->shipping_charge).')' : '' }}. {{ $stand->dispatch_estimate }}</p>
        <p class="mt-4 text-sm text-slate-500">Your stand invites customers to “Share Your Experience” — it never asks for a specific star rating. Renewing your subscription never requires a new stand.</p>
        <a href="{{ route('register') }}" class="btn-primary mt-6">Get started</a>
    </div>
</section>
@endsection
