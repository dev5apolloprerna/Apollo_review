@extends('layouts.public')
@php
    /* Works with SiteController@post data; falls back to loading it here if the controller doesn't pass it. */
    if (! isset($post) || ! $post instanceof \App\Models\Blog) {
        $post = \App\Models\Blog::live()->where('slug', $slug ?? request()->route('slug'))
           ->with('category')->firstOrFail();
    }
    if (! isset($related)) {
        $related = \App\Models\Blog::live()->where('id', '!=', $post->id)
            ->when($post->blog_category_id, fn ($q) => $q->where('blog_category_id', $post->blog_category_id))
            ->latest('published_at')->latest('id')->take(3)->get();
    }
    $related = collect($related);
    $author = $post->author ?: 'Apollo Review';
    $shareImage = $post->og_image ?: $post->featured_image;
@endphp
@section('title', $post->seo_title ?: $post->title)
@section('description', $post->meta_description ?: $post->excerpt)
@section('canonical', $post->canonical_url ?: route('blog.show', $post->slug))
@if ($shareImage)
    @section('og_image', asset('storage/'.$shareImage))
@endif
@section('content')
<link rel="stylesheet" href="{{ asset('css/blog.css') }}">
<section class="bl-banner bl-banner--compact">
    <div class="bl-wrap">
        <nav class="bl-crumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ route('home') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/></svg><span>Home</span></a></li>
                <li class="bl-crumbs__sep" aria-hidden="true">&#10022;</li>
                <li><a href="{{ route('blog') }}"><span>Blog</span></a></li>
                @if ($post->category)
                    <li class="bl-crumbs__sep" aria-hidden="true">&#10022;</li>
                    <li><a href="{{ route('blog', ['category' => $post->category->slug]) }}"><span>{{ $post->category->name }}</span></a></li>
                @endif
                <li class="bl-crumbs__sep" aria-hidden="true">&#10022;</li>
                <li><span class="is-current" aria-current="page">{{ \Illuminate\Support\Str::limit($post->title, 48) }}</span></li>
            </ol>
        </nav>
    </div>
</section>
<section class="bl-detail">
    <div class="bl-wrap bl-detail__grid">
        <article class="bl-post">
            <h1 class="bl-post__title">{{ $post->title }}</h1>
            <div class="bl-post__meta">
                {{ $author }}
                @if ($post->published_at)
                    &middot; <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('d M Y') }}</time>
                @endif
            </div>
            @if ($post->featured_image)
                <figure class="bl-post__hero"><img src="{{ asset('storage/'.$post->featured_image) }}" alt="{{ $post->title }}"></figure>
            @endif
            <div class="bl-prose">
                {!! $post->content !!}
            </div>
            <div class="bl-post__foot">
                <div class="bl-tags">
                    @foreach ($post->tags ?? [] as $t)
                        <span><a href="{{ route('blog', ['tag' => $t]) }}" style="color:inherit;text-decoration:none">#{{ $t }}</a></span>
                    @endforeach
                </div>
                <div class="bl-share">
                    <span>Share:</span>
                    <a target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode($post->title.' '.url()->current()) }}">WhatsApp</a>
                    <a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}">LinkedIn</a>
                    <a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($post->title) }}">X</a>
                </div>
            </div>
            <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post->title, 'datePublished' => $post->published_at?->toIso8601String(), 'author' => ['@type' => 'Person', 'name' => $author]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        </article>
        <aside class="bl-side">
            <div class="bl-side__box">
                <h2 class="bl-side__title"><i>&#10022;</i>Related posts</h2>
                @if ($related->isNotEmpty())
                    <div class="bl-side__list">
                        @foreach ($related as $p)
                            @include('public.partials.post-card', ['post' => $p])
                        @endforeach
                    </div>
                @endif
                <a href="{{ route('blog') }}" class="bl-side__all">View all posts &rarr;</a>
            </div>
        </aside>
    </div>
</section>
@endsection
