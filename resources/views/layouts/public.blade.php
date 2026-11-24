@extends('layouts.base')

@section('meta')
    <meta name="description" content="@yield('description', 'Apollo Review helps businesses collect genuine customer feedback and assists customers in writing honest Google reviews with AI.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Apollo Review')">
    <meta property="og:description" content="@yield('description', 'AI-assisted customer feedback and review drafting for businesses.')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'Apollo Review', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'publisher' => ['@type' => 'Organization', 'name' => 'Apollo Infotech']], JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@section('body')
<div x-data="{ m: false }" class="bg-white">
    <header class="sticky top-0 z-30 border-b border-slate-100 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4">
            <a href="{{ route('home') }}" class="text-xl font-extrabold text-brand-700">Apollo Review</a>
            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex" aria-label="Primary">
                <a href="{{ route('home') }}" class="hover:text-brand-700">Home</a>
                <a href="{{ route('features') }}" class="hover:text-brand-700">Features</a>
                <a href="{{ route('how') }}" class="hover:text-brand-700">How It Works</a>
                <a href="{{ route('pricing') }}" class="hover:text-brand-700">Pricing</a>
                <a href="{{ route('blog') }}" class="hover:text-brand-700">Blog</a>
                <a href="{{ route('reseller.program') }}" class="hover:text-brand-700">Become a Reseller</a>
            </nav>
            <div class="hidden items-center gap-3 md:flex">
                <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700">Login</a>
                <a href="{{ route('register') }}" class="btn-primary">Start Free Trial</a>
            </div>
            <button class="md:hidden" @click="m = !m" aria-label="Menu">☰</button>
        </div>
        <div x-show="m" x-cloak class="space-y-2 border-t px-4 py-3 text-sm md:hidden">
            @foreach (['home' => 'Home', 'features' => 'Features', 'how' => 'How It Works', 'pricing' => 'Pricing', 'blog' => 'Blog', 'reseller.program' => 'Become a Reseller', 'login' => 'Login'] as $r => $l)
                <a href="{{ route($r) }}" class="block">{{ $l }}</a>
            @endforeach
            <a href="{{ route('register') }}" class="btn-primary w-full">Start Free Trial</a>
        </div>
    </header>

    <main>@yield('content')</main>

    <footer class="mt-20 bg-slate-900 text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <div class="text-lg font-bold text-white">Apollo Review</div>
                <p class="mt-2 text-sm">A product of {{ $site['company'] ?? 'Apollo Infotech' }}, {{ $site['address'] ?? 'Gujarat, India' }}.</p>
                @if (! empty($site['support_email']))<p class="mt-2 text-sm">Support: <a class="underline" href="mailto:{{ $site['support_email'] }}">{{ $site['support_email'] }}</a></p>@endif
                @if (! empty($site['support_phone']))<p class="text-sm">Phone: {{ $site['support_phone'] }}</p>@endif
            </div>
            <div>
                <div class="font-semibold text-white">Product</div>
                <ul class="mt-2 space-y-1 text-sm">
                    <li><a href="{{ route('features') }}">Features</a></li><li><a href="{{ route('pricing') }}">Pricing</a></li>
                    <li><a href="{{ route('industries') }}">Industries</a></li><li><a href="{{ route('stand') }}">Acrylic Desk Stand</a></li><li><a href="{{ route('faq') }}">FAQ</a></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold text-white">Company</div>
                <ul class="mt-2 space-y-1 text-sm">
                    <li><a href="{{ route('about') }}">About Us</a></li><li><a href="{{ route('contact') }}">Contact Us</a></li><li><a href="{{ route('blog') }}">Blog</a></li>
                    <li><a href="{{ route('reseller.program') }}">Reseller Program</a></li><li><a href="{{ route('reseller.login') }}">Reseller Login</a></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold text-white">Legal</div>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($footerPolicies ?? [] as $p)
                        <li><a href="{{ route('policy', $p->slug) }}">{{ $p->title }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="border-t border-slate-800 py-4 text-center text-xs text-slate-500">© {{ date('Y') }} {{ $site['company'] ?? 'Apollo Infotech' }}. Apollo Review does not publish reviews on behalf of customers and does not guarantee search rankings.</div>
    </footer>
</div>
@endsection
