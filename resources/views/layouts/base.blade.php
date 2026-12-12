<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="@yield('html_class', 'h-full bg-slate-50')">

<head>
    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Apollo Review') · Apollo Review</title>

    @yield('meta')

    @stack('meta')

    @if (!empty($noindex))
        <meta name="robots" content="noindex, nofollow">
    @endif

    <link rel="icon" href="{{ asset('assets/home/images/favicon.png') }}" type="image/svg+xml">

    @include('layouts.partials.assets')

    @yield('public_assets')

    @stack('head')

    @stack('styles')
</head>

<body class="@yield('body_class', 'h-full font-sans text-slate-800 antialiased')">

    @yield('body')

    @yield('public_scripts')

    @stack('scripts')

</body>

</html>
