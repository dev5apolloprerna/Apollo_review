@extends('layouts.public')
@section('title', $post->seo_title ?: $post->title)
@section('description', $post->meta_description ?: $post->excerpt)
@section('canonical', $post->canonical_url ?: route('blog.show', $post->slug))
@if ($post->og_image ?: $post->featured_image)@section('og_image', asset('storage/'.($post->og_image ?: $post->featured_image)))@endif
@section('content')
<article class="mx-auto max-w-3xl px-4 py-16">
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('blog') }}">Blog</a>@if ($post->category) / <a href="{{ route('blog', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>@endif</nav>
    <h1 class="mt-4 text-4xl font-extrabold">{{ $post->title }}</h1>
    <div class="mt-2 text-sm text-slate-500">{{ $post->author }} · {{ $post->published_at?->format('d M Y') }}</div>
    @if ($post->featured_image)<img src="{{ asset('storage/'.$post->featured_image) }}" alt="" class="mt-8 w-full rounded-xl">@endif
    <div class="prose prose-slate mt-8 max-w-none">{!! $post->content !!}</div>
    <div class="mt-8 flex flex-wrap gap-2">@foreach ($post->tags ?? [] as $t)<a href="{{ route('blog', ['tag' => $t]) }}" class="badge-gray">#{{ $t }}</a>@endforeach</div>
    <div class="mt-6 flex gap-3 text-sm">
        <span class="text-slate-500">Share:</span>
        <a target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($post->title.' '.url()->current()) }}">WhatsApp</a>
        <a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}">LinkedIn</a>
        <a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($post->title) }}">X</a>
    </div>
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post->title, 'datePublished' => $post->published_at?->toIso8601String(), 'author' => ['@type' => 'Person', 'name' => $post->author ?: 'Apollo Review']], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</article>
@if ($related->isNotEmpty())
<section class="mx-auto max-w-7xl px-4"><h2 class="text-2xl font-bold">Related posts</h2><div class="mt-6 grid gap-6 md:grid-cols-3">@foreach ($related as $p)@include('public.partials.post-card', ['post' => $p])@endforeach</div></section>
@endif
@endsection
