@extends('layouts.public')
@section('title', 'AI-powered review & reputation management')

@section('content')
{{-- Hero --}}
<section class="bg-gradient-to-b from-brand-50 to-white">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-20 lg:grid-cols-2">
        <div>
            <h1 class="text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">{{ $content['hero_title'] ?? 'Turn Real Customer Experiences Into Meaningful Reviews With AI.' }}</h1>
            <p class="mt-6 text-lg text-slate-600">{{ $content['hero_text'] ?? '' }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Start Free Trial</a>
                <a href="{{ route('how') }}" class="btn-secondary px-6 py-3 text-base">See How It Works</a>
            </div>
            @if ($trial['enabled'])
                <p class="mt-4 text-sm text-slate-500">Free for {{ $trial['days'] }} days or {{ $trial['ai'] }} AI review drafts, whichever comes first. No credit card required.</p>
            @endif
        </div>
        <div class="relative mx-auto w-72 rounded-[2.5rem] bg-slate-900 p-3 shadow-2xl">
            <div class="rounded-[2rem] bg-white p-5">
                <div class="text-center text-sm font-semibold">Smile Dental Clinic</div>
                <div class="mt-4 text-sm font-medium">How was your overall experience?</div>
                <div class="mt-2 text-center text-3xl text-amber-400">★★★★<span class="text-slate-300">★</span></div>
                <div class="mt-4 text-sm font-medium">Which service did you receive?</div>
                <div class="mt-2 space-y-1 text-xs"><div class="rounded-lg px-3 py-2 ring-2 ring-brand-500">Dental Cleaning</div><div class="rounded-lg px-3 py-2 ring-1 ring-slate-200">Root Canal Treatment</div></div>
                <div class="mt-4 rounded-lg bg-brand-600 py-2 text-center text-xs font-semibold text-white">Generate My Review with AI</div>
                <div class="mt-2 text-center text-[10px] text-slate-400">Example illustration</div>
            </div>
        </div>
    </div>
</section>

{{-- How it works --}}
<section class="mx-auto max-w-7xl px-4 py-16" id="how">
    <h2 class="text-center text-3xl font-bold">How it works</h2>
    <ol class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($content['how'] ?? [] as $i => $s)
            <li class="card"><div class="text-sm font-bold text-brand-600">Step {{ $i + 1 }}</div><div class="mt-1 font-medium">{{ $s }}</div></li>
        @endforeach
    </ol>
</section>

{{-- Features --}}
<section class="bg-slate-50 py-16">
    <div class="mx-auto max-w-7xl px-4">
        <h2 class="text-center text-3xl font-bold">Everything you need to collect genuine feedback</h2>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($content['features'] ?? [] as $f)
                <div class="rounded-xl bg-white p-5 ring-1 ring-slate-200"><span class="text-brand-600">✓</span> <span class="font-medium">{{ $f }}</span></div>
            @endforeach
        </div>
    </div>
</section>

{{-- Industries --}}
<section class="mx-auto max-w-7xl px-4 py-16">
    <h2 class="text-center text-3xl font-bold">Built for every kind of business</h2>
    <div class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-7">
        @foreach ($industries as $ind)
            <a href="{{ route('industries.show', $ind->slug) }}" class="rounded-xl p-4 text-center ring-1 ring-slate-200 hover:ring-brand-400"><div class="text-2xl">{{ $ind->icon }}</div><div class="mt-1 text-sm font-medium">{{ $ind->name }}</div></a>
        @endforeach
    </div>
</section>

{{-- Pricing --}}
@include('public.partials.plans', ['plans' => $plans])

{{-- Acrylic stand --}}
@if ($stand)
<section class="mx-auto max-w-7xl px-4 py-16">
    <div class="grid items-center gap-10 rounded-2xl bg-slate-900 p-10 text-white lg:grid-cols-2">
        <div>
            <h2 class="text-3xl font-bold">{{ $stand->name }}</h2>
            <p class="mt-3 text-slate-300">{{ $stand->description }}</p>
            <ul class="mt-4 space-y-1 text-sm text-slate-300">@foreach ($stand->specifications ?? [] as $s)<li>• {{ $s }}</li>@endforeach</ul>
            <p class="mt-6 text-2xl font-bold">{{ inr($stand->offer_price ?? $stand->regular_price) }} <span class="text-sm font-normal text-slate-400">incl. GST + delivery</span></p>
        </div>
        <div class="mx-auto flex h-64 w-44 flex-col items-center justify-center rounded-xl bg-white/10 p-4 text-center ring-1 ring-white/20">
            <div class="text-xs uppercase tracking-widest text-white/60">Share Your Experience</div>
            <div class="mt-3 grid h-24 w-24 place-items-center rounded bg-white text-slate-900">QR</div>
            <div class="mt-3 text-xs text-white/60">Your logo · Your name</div>
        </div>
    </div>
</section>
@endif

{{-- Reseller --}}
<section class="bg-emerald-50 py-16">
    <div class="mx-auto max-w-5xl px-4 text-center">
        <h2 class="text-3xl font-bold text-emerald-900">{{ $content['reseller_title'] ?? 'Grow Your Business With the Apollo Review Partner Program.' }}</h2>
        <ul class="mx-auto mt-6 grid max-w-3xl gap-2 text-left sm:grid-cols-2">@foreach ($content['reseller_points'] ?? [] as $p)<li class="rounded-lg bg-white px-4 py-3 ring-1 ring-emerald-100">✓ {{ $p }}</li>@endforeach</ul>
        <p class="mt-4 text-xs text-emerald-800/70">Earnings are not guaranteed and depend entirely on your own sales.</p>
        <a href="{{ route('reseller.program') }}" class="btn mt-6 bg-emerald-700 text-white hover:bg-emerald-800">Become a Reseller</a>
    </div>
</section>

{{-- Testimonials: only verified, genuine testimonials are ever displayed --}}
@if ($testimonials->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-16">
    <h2 class="text-center text-3xl font-bold">What our customers say</h2>
    <div class="mt-10 grid gap-4 md:grid-cols-3">@foreach ($testimonials as $t)<figure class="card"><blockquote class="text-slate-700">“{{ $t->quote }}”</blockquote><figcaption class="mt-3 text-sm font-semibold">{{ $t->name }}<span class="font-normal text-slate-500">{{ $t->business ? ', '.$t->business : '' }}</span></figcaption></figure>@endforeach</div>
</section>
@endif

{{-- FAQ --}}
@if ($faqs->isNotEmpty())
<section class="mx-auto max-w-3xl px-4 py-16">
    <h2 class="text-center text-3xl font-bold">Frequently asked questions</h2>
    <div class="mt-8 divide-y rounded-xl ring-1 ring-slate-200">@foreach ($faqs as $f)<details class="p-5"><summary class="cursor-pointer font-medium">{{ $f->question }}</summary><p class="mt-2 text-slate-600">{{ $f->answer }}</p></details>@endforeach</div>
</section>
@endif

{{-- Blog --}}
@if ($posts->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-16">
    <h2 class="text-3xl font-bold">Latest from the blog</h2>
    <div class="mt-8 grid gap-6 md:grid-cols-3">@foreach ($posts as $p)@include('public.partials.post-card', ['post' => $p])@endforeach</div>
</section>
@endif

{{-- Contact --}}
<section class="mx-auto max-w-3xl px-4 py-16 text-center">
    <h2 class="text-3xl font-bold">Have a question?</h2>
    <p class="mt-2 text-slate-600">Our team is happy to help you get started.</p>
    <a href="{{ route('contact') }}" class="btn-secondary mt-6">Contact us</a>
</section>
@endsection
