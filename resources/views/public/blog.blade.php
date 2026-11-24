@extends('layouts.public')
@section('title', 'Blog')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-16">
    <h1 class="text-4xl font-extrabold">Blog</h1>
    <div class="mt-6 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('blog') }}" class="badge-gray">All</a>
        @foreach ($categories as $c)<a href="{{ route('blog', ['category' => $c->slug]) }}" class="{{ request('category') === $c->slug ? 'badge-blue' : 'badge-gray' }}">{{ $c->name }}</a>@endforeach
    </div>
    <div class="mt-10 grid gap-6 md:grid-cols-3">
        @forelse ($posts as $p)@include('public.partials.post-card', ['post' => $p])@empty<p class="text-slate-500">No posts yet.</p>@endforelse
    </div>
    <div class="mt-10">{{ $posts->links() }}</div>
</section>
@endsection
