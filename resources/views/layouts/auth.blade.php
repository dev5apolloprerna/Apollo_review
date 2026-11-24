@extends('layouts.base', ['noindex' => true])

{{-- Role-specific auth screens: $tone = customer | reseller | admin --}}
@section('body')
@php
    $tone = $tone ?? 'customer';
    $bg = ['customer' => 'from-brand-700 to-brand-900', 'reseller' => 'from-emerald-700 to-emerald-900', 'admin' => 'from-slate-800 to-slate-950'][$tone];
    $tag = ['customer' => 'Business Login', 'reseller' => 'Partner Portal', 'admin' => 'Administration'][$tone];
@endphp
<div class="flex min-h-full">
    <div class="hidden w-1/2 flex-col justify-between bg-gradient-to-br {{ $bg }} p-12 text-white lg:flex">
        <a href="{{ route('home') }}" class="text-xl font-bold">Apollo Review</a>
        <div>
            <div class="text-sm uppercase tracking-widest text-white/60">{{ $tag }}</div>
            <p class="mt-3 max-w-md text-3xl font-semibold leading-tight">@yield('tagline', 'Turn real customer experiences into meaningful reviews.')</p>
        </div>
        <div class="text-xs text-white/50">A product of Apollo Infotech · Gujarat, India</div>
    </div>
    <div class="flex w-full items-center justify-center p-6 lg:w-1/2">
        <div class="w-full max-w-md">
            <div class="mb-6 lg:hidden"><a href="{{ route('home') }}" class="text-lg font-bold text-brand-700">Apollo Review</a> <span class="badge-gray ml-2">{{ $tag }}</span></div>
            @include('layouts.partials.flash')
            @yield('content')
        </div>
    </div>
</div>
@endsection
