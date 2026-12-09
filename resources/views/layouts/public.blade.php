@extends('layouts.base')

@php
    $home = fn (string $path) => asset('assets/home/'.$path);
    /* Footer: split long policy lists across "Legal" and "More policies", like the design. */
    $policies = collect($footerPolicies ?? []);
    [$legalA, $legalB] = $policies->count() > 9
        ? [$policies->take((int) ceil($policies->count() / 2)), $policies->slice((int) ceil($policies->count() / 2))]
        : [$policies, collect()];
    $footCols = 3 + ($legalA->isNotEmpty() ? 1 : 0) + ($legalB->isNotEmpty() ? 1 : 0);

    $company = $site['company'] ?? 'Apollo Infotech';
    $address = $site['address'] ?? 'Gujarat, India';

    $isCustomer = auth('web')->check();
@endphp
@section('html_class', '')
@section('body_class', '')
@section('public_layout', '1')

@section('meta')
    <meta name="description" content="@yield('description', 'Apollo Review helps businesses collect genuine customer feedback and assists customers in writing honest Google reviews with AI.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Apollo Review')">
    <meta property="og:description" content="@yield('description', 'AI-assisted customer feedback and review drafting for businesses.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="#682D43">
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'Apollo Review', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'publisher' => ['@type' => 'Organization', 'name' => 'Apollo Infotech']], JSON_UNESCAPED_SLASHES) !!}</script>
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif
    
@endsection

@section('public_assets')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght,SOFT@0,9..144,300..800,50..100;1,9..144,300..800,50..100&family=Hanken+Grotesk:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">

    <link rel="stylesheet" href="{{ $home('css/style.css') }}">
    <link rel="stylesheet" href="{{ $home('css/depth.css') }}">
    <link rel="stylesheet" href="{{ $home('css/sections.css') }}">
    <link rel="stylesheet" href="{{ $home('css/v8.css') }}">
    <link rel="stylesheet" href="{{ $home('css/header.css') }}">
    <link rel="stylesheet" href="{{ $home('css/marquee.css') }}">
    <link rel="stylesheet" href="{{ $home('css/home.css') }}">
    <link rel="stylesheet" href="{{ $home('css/blog.css') }}">
    <noscript><style>.loader{display:none}.reveal{opacity:1;transform:none}.hero__title .line>span{transform:none}.split .w{opacity:1}</style></noscript>
    
    <style>
        .brand-logo { display:block; height:auto; object-fit:contain; max-width:100%; }
        .nav .nav__logo { flex-shrink:0; }
        .nav .nav__logo .brand-logo--nav { width:clamp(120px, 13vw, 180px); height:auto; max-height:75px; }
        .foot .foot__brand .brand-logo--footer { width:min(300px, 75vw); height:auto; background:#fff; padding:12px; border-radius:12px; }
        .loader .loader__mark.brand-loader { width:min(300px, 75vw); height:auto; aspect-ratio:auto; background:transparent; border:0; }
        .loader .brand-logo--loader { width:100%; height:auto; background:#fff; padding:12px; border-radius:12px; }
        .phone-logo .brand-logo--phone { width:105px; height:auto; margin:0 auto; }
        @media(max-width:767px) { .nav .nav__logo .brand-logo--nav { width:140px; max-height:54px; } }
    </style>
    
    @stack('head_scripts')
@endsection

@section('body')
<a class="skip-link" href="#top">Skip to content</a>

@yield('before_content')

{{-- Header --}}
<header class="nav" id="nav">
    <a class="nav__logo" href="{{ route('home') }}" aria-label="My Reviews home">
        <img class="brand-logo brand-logo--nav" src="{{ asset('assets/home/images/my-reviews-logo.png') }}" alt="My Reviews" width="842" height="350">
    </a>
    <nav class="nav__links" id="navLinks" aria-label="Primary">
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ request()->routeIs('home') ? '#how' : route('how') }}">How it works</a>
        <a href="{{ request()->routeIs('home') ? '#features' : route('features') }}">Features</a>
        <a href="{{ request()->routeIs('home') ? '#pricing' : route('pricing') }}">Pricing</a>
        <a href="{{ route('blog') }}">Blog</a>
        <a href="{{ request()->routeIs('home') ? '#reseller' : route('reseller.program') }}">Become a Reseller</a>
        @if ($isCustomer)
            <a class="btn btn--small" href="{{ route('dashboard') }}">Go to dashboard</a>
        @else
            <a class="nav__login" href="{{ route('login') }}">Login</a>
            <a class="btn btn--small" href="{{ route('register') }}">Start free trial</a>
        @endif
    </nav>
    <button class="nav__burger" id="burger" type="button" aria-label="Open menu" aria-controls="navLinks"><span></span><span></span></button>
</header>

<main id="top">
    @yield('content')
</main>

@yield('after_content')

{{-- ================= FOOTER ================= --}}
<footer class="footer foot">
    <div class="foot__top">
        <a class="foot__brand" href="{{ route('home') }}" aria-label="My Reviews home">
            <img class="brand-logo brand-logo--footer" src="{{ asset('assets/home/images/my-reviews-logo.png') }}" alt="My Reviews" width="842" height="350" loading="lazy">
        </a>
        <p class="foot__line">Helping real customers find the words.<br>A product of {{ $company }}, {{ $address }}.</p>
    </div>

    <div class="foot__cols" style="--cols:{{ $footCols }}">
        <div>
            <h4>Product</h4>
            <a href="{{ route('features') }}">Features</a>
            <a href="{{ route('how') }}">How it works</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('industries') }}">Industries</a>
            <a href="{{ route('stand') }}">Acrylic Desk Stand</a>
            <a href="{{ route('faq') }}">FAQ</a>
        </div>
        <div>
            <h4>Company</h4>
            <a href="{{ route('about') }}">About us</a>
            <a href="{{ route('contact') }}">Contact us</a>
            <a href="{{ route('blog') }}">Blog</a>
            <a href="{{ route('reseller.program') }}">Reseller program</a>
            <a href="{{ route('reseller.login') }}">Reseller login</a>
        </div>
        @if ($legalA->isNotEmpty())
        <div>
            <h4>Legal</h4>
            @foreach ($legalA as $p)<a href="{{ route('policy', $p->slug) }}">{{ $p->title }}</a>@endforeach
        </div>
        @endif
        @if ($legalB->isNotEmpty())
        <div>
            <h4>More policies</h4>
            @foreach ($legalB as $p)<a href="{{ route('policy', $p->slug) }}">{{ $p->title }}</a>@endforeach
        </div>
        @endif
        <div class="foot__support">
            <h4>Support</h4>
            @if (! empty($site['support_email']))<a class="foot__mail" href="mailto:{{ $site['support_email'] }}">{{ $site['support_email'] }}</a>@endif
            @if (! empty($site['support_phone']))<a class="foot__phone" href="tel:{{ preg_replace('/[^\d+]/', '', $site['support_phone']) }}">{{ $site['support_phone'] }}</a>@endif
            @if ($isCustomer)
                <a class="foot__cta" href="{{ route('dashboard') }}">Go to dashboard →</a>
            @else
                <a class="foot__cta" href="{{ route('register') }}">Start free trial →</a>
            @endif
        </div>
    </div>

    <div class="foot__base">
        <p>© {{ date('Y') }} {{ $company }} · {{ $address }}</p>
        <p>Apollo Review does not publish reviews on behalf of customers and does not guarantee search rankings.</p>
    </div>
</footer>


@endsection

@section('public_scripts')
@stack('scripts_before_header')
<script src="{{ $home('js/header.js') }}"></script>

@endsection