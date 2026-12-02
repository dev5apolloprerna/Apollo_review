@extends('layouts.public')
@section('title', 'Become a Reseller')
@section('content')
<section class="bg-emerald-50">
    <div class="mx-auto max-w-5xl px-4 py-20 text-center">
        <h1 class="text-4xl font-extrabold text-emerald-900">Grow Your Business With the Apollo Review Partner Program.</h1>
        @if (! empty($content['intro_html']))<div class="prose mx-auto mt-6 text-emerald-900">{!! $content['intro_html'] !!}</div>@endif
        <p class="mt-4 text-emerald-900">Partner accounts are set up by our team. Get in touch and we'll discuss terms with you; once agreed, you'll receive your partner login by email.</p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ route('contact') }}" class="btn bg-emerald-700 px-6 py-3 text-white hover:bg-emerald-800">Contact us to become a partner</a>
            <a href="{{ route('reseller.login') }}" class="btn-secondary px-6 py-3">Reseller Login</a>
        </div>
    </div>
</section>
<section class="mx-auto max-w-5xl px-4 py-16">
    <h2 class="text-2xl font-bold">Program benefits</h2>
    <ul class="mt-6 grid gap-3 sm:grid-cols-2">@foreach ($content['benefits'] ?? [] as $b)<li class="card">✓ {{ $b }}</li>@endforeach</ul>
    <h2 class="mt-12 text-2xl font-bold">Eligible products</h2>
    <p class="mt-2 text-slate-600">Apollo Review subscriptions, renewals, additional QR campaigns, AI generation packages and the Premium Acrylic Desk Stand — as enabled for your partner account.</p>
    @if ($showRates && $rates->isNotEmpty())
        <h2 class="mt-12 text-2xl font-bold">Standard commission</h2>
        <ul class="mt-4 space-y-1">@foreach ($rates as $r)<li>{{ label($r->item_type) }}: {{ $r->calc_type === 'percent' ? $r->value.'% of the GST-exclusive sale value' : inr((int) round($r->value * 100)).' per unit' }}</li>@endforeach</ul>
    @endif
    <p class="mt-8 rounded-lg bg-amber-50 p-4 text-sm text-amber-900">{{ $content['disclaimer'] ?? 'Earnings depend entirely on your own sales. Apollo Infotech does not guarantee any income.' }} Partners must not promise Google rankings, guaranteed reviews or guaranteed income to customers.</p>
    <p class="mt-4 text-sm"><a class="underline" href="{{ route('policy', 'reseller-terms-and-conditions') }}">Reseller terms</a> · <a class="underline" href="{{ route('policy', 'reseller-payout-policy') }}">Payout policy</a> · <a class="underline" href="{{ route('policy', 'reseller-commission-policy') }}">Commission policy</a></p>
    @if ($faqs->isNotEmpty())
        <div class="mt-12 divide-y rounded-xl ring-1 ring-slate-200">@foreach ($faqs as $f)<details class="p-5"><summary class="cursor-pointer font-medium">{{ $f->question }}</summary><p class="mt-2 text-slate-600">{{ $f->answer }}</p></details>@endforeach</div>
    @endif
</section>
@endsection
