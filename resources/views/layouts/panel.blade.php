@extends('layouts.base', ['noindex' => true])

{{-- Shared shell for the customer, reseller and admin panels. $portal is set by layouts.app / layouts.reseller / layouts.admin. --}}
@php
    $nav = \App\View\Navigation::for($portal);
    $admin = $portal === 'admin' ? auth('admin')->user() : null;
    $user = match ($portal) { 'admin' => auth('admin')->user(), 'reseller' => auth('reseller')->user(), default => auth('web')->user() };
    $logout = match ($portal) { 'admin' => route('admin.logout'), 'reseller' => route('reseller.logout'), default => route('logout') };
    $brand = match ($portal) { 'admin' => 'Super Admin', 'reseller' => 'Partner Portal', default => current_business()?->name };
    $accent = match ($portal) { 'admin' => 'bg-slate-900', 'reseller' => 'bg-emerald-900', default => 'bg-brand-900' };
@endphp

@section('body')
<div x-data="{ open: false }" class="min-h-full">
    <aside :class="open ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-64 overflow-y-auto {{ $accent }} px-4 py-5 text-white transition lg:translate-x-0">
        <div class="mb-6 px-2">
            <div class="text-lg font-bold">Apollo Review</div>
            <div class="truncate text-xs text-white/60">{{ $brand }}</div>
        </div>
        <nav class="space-y-5 text-sm" aria-label="Main">
            @foreach ($nav as $group => $items)
                @php
                    $visible = collect($items)->filter(fn ($i) => ! isset($i[3]) || ($admin && $admin->hasPermission($i[3])));
                @endphp
                @if ($visible->isNotEmpty())
                    <div>
                        <div class="mb-1 px-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">{{ $group }}</div>
                        @foreach ($visible as $item)
                            @php $url = route($item[1], $item[2] ?? []); $active = url()->current() === strtok($url, '?'); @endphp
                            <a href="{{ $url }}" class="block rounded-md px-2 py-1.5 {{ $active ? 'bg-white/15 font-semibold' : 'text-white/80 hover:bg-white/10' }}">{{ $item[0] }}</a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
        <form method="POST" action="{{ $logout }}" class="mt-6 px-2">@csrf
            <button class="text-sm text-white/70 hover:text-white">Log out</button>
        </form>
    </aside>
    <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur">
            <button @click="open = true" class="lg:hidden" aria-label="Open menu">☰</button>
            <div class="text-sm font-semibold text-slate-700">@yield('title')</div>
            @php $profileUrl = match ($portal) { 'admin' => route('admin.profile'), 'reseller' => route('reseller.profile'), default => route('settings') }; @endphp
            <a href="{{ $profileUrl }}" class="text-right text-xs text-slate-500 hover:text-slate-800" title="My profile & password">{{ $user?->name }}<br><span class="text-slate-400">{{ $user?->email }}</span></a>
        </header>
        <main class="mx-auto max-w-7xl p-4 sm:p-6">
            @include('layouts.partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@endsection
