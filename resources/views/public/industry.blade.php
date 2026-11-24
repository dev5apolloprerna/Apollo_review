@extends('layouts.public')
@section('title', $industry->name)
@section('description', $industry->description)
@section('content')
<section class="mx-auto max-w-4xl px-4 py-16">
    <div class="text-5xl">{{ $industry->icon }}</div>
    <h1 class="mt-3 text-4xl font-extrabold">Apollo Review for {{ $industry->name }}</h1>
    <p class="mt-4 text-lg text-slate-600">{{ $industry->description }}</p>
    @if ($industry->default_services)
        <h2 class="mt-10 text-xl font-semibold">Ready-made for services like</h2>
        <div class="mt-3 flex flex-wrap gap-2">@foreach ($industry->default_services as $s)<span class="badge-blue">{{ $s }}</span>@endforeach</div>
    @endif
    @if ($industry->page_content)<div class="prose prose-slate mt-10 max-w-none">{!! $industry->page_content !!}</div>@endif
    <a href="{{ route('register') }}" class="btn-primary mt-10">Start Free Trial</a>
</section>
@endsection
