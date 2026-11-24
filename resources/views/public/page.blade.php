@extends('layouts.public')
@php
    $titles = ['features' => 'Features', 'how' => 'How It Works', 'about' => 'About Us'];
    $home = \App\Models\Page::where('key', 'home')->first()?->content ?? [];
@endphp
@section('title', $titles[$view] ?? 'Apollo Review')

@section('content')
<section class="mx-auto max-w-4xl px-4 py-16">
    <h1 class="text-4xl font-extrabold">{{ $titles[$view] ?? '' }}</h1>

    @if ($view === 'how')
        <ol class="mt-10 space-y-4">
            @foreach ($home['how'] ?? [] as $i => $s)
                <li class="flex gap-4"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-600 font-bold text-white">{{ $i + 1 }}</span><span class="pt-1.5 text-lg">{{ $s }}</span></li>
            @endforeach
        </ol>
        <div class="mt-10 rounded-xl bg-amber-50 p-6 text-sm text-amber-900">
            <strong>Our promise:</strong> every customer can review you directly on Google at any point, whatever their feedback. Apollo Review never filters out unhappy customers,
            never publishes reviews for anyone, and never picks star ratings — customers stay in full control of what they post.
        </div>
    @elseif ($view === 'features')
        <div class="mt-10 grid gap-4 sm:grid-cols-2">
            @foreach ($home['features'] ?? [] as $f)<div class="card"><span class="text-brand-600">✓</span> {{ $f }}</div>@endforeach
        </div>
    @endif

    @if (! empty($content['body_html']))
        <div class="prose prose-slate mt-10 max-w-none">{!! $content['body_html'] !!}</div>
    @endif

    <div class="mt-12"><a href="{{ route('register') }}" class="btn-primary">Start Free Trial</a></div>
</section>
@endsection
