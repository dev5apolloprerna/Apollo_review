@extends('layouts.public')
@section('title', 'Industries')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-16">
    <h1 class="text-4xl font-extrabold">Industries we serve</h1>
    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($industries as $i)
            <a href="{{ route('industries.show', $i->slug) }}" class="card hover:ring-brand-400"><div class="text-3xl">{{ $i->icon }}</div><h2 class="mt-2 font-semibold">{{ $i->name }}</h2><p class="muted mt-1">{{ $i->description }}</p></a>
        @endforeach
    </div>
</section>
@endsection
