@extends('layouts.public')
@php
    /* Works with SiteController@blog data; falls back to loading it here if the controller doesn't pass it. */
    if (! isset($posts)) {
        $postsQuery = \App\Models\Blog::live()->with('category')->latest('published_at')->latest('id');
        if ($cat = request('category')) {
            $postsQuery->whereHas('category', fn ($c) => $c->where('slug', $cat));
        }
        if ($tag = request('tag')) {
            $postsQuery->whereJsonContains('tags', $tag);
        }
        $posts = $postsQuery->paginate(9)->withQueryString();
    }
    $categories = collect($categories ?? \App\Models\BlogCategory::orderBy('name')->get());
    $activeCategory = $categories->firstWhere('slug', request('category'));
    $activeTag = request('tag');
    $paged = $posts instanceof \Illuminate\Contracts\Pagination\Paginator;
@endphp
@section('title', $activeCategory ? $activeCategory->name.' · Blog' : 'Blog')
@section('description', 'Explore tips on genuine customer feedback, AI-assisted reviews and online reputation management.')
@if (($paged && $posts->currentPage() > 1) || $activeTag)
    @section('canonical', route('blog', array_filter(['category' => $activeCategory?->slug])))
@endif

@push('styles')
<style>
    .bl-cats { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:1.25rem; }
    .bl-cats a { display:inline-block; padding:.35rem .9rem; border-radius:999px; font-size:.85rem; line-height:1.4; border:1px solid rgba(104,45,67,.25); color:inherit; text-decoration:none; transition:background .2s, color .2s; }
    .bl-cats a:hover { border-color:#682D43; }
    .bl-cats a.is-on { background:#682D43; border-color:#682D43; color:#fff; }
    .bl-empty { text-align:center; padding:3rem 1rem; opacity:.7; }
    .bl-pager { margin-top:2.5rem; }
</style>
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('css/blog.css') }}">
<section class="bl-banner">
    <div class="bl-wrap">
        <nav class="bl-crumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ route('home') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/></svg><span>Home</span></a></li>
                <li class="bl-crumbs__sep" aria-hidden="true">&#10022;</li>
                @if ($activeCategory)
                    <li><a href="{{ route('blog') }}"><span>Blog</span></a></li>
                    <li class="bl-crumbs__sep" aria-hidden="true">&#10022;</li>
                    <li><span class="is-current" aria-current="page">{{ $activeCategory->name }}</span></li>
                @else
                    <li><span class="is-current" aria-current="page">Blog</span></li>
                @endif
            </ol>
        </nav>
        <h1 class="bl-hd">
            @if ($activeCategory)
                {{ $activeCategory->name }}
            @elseif ($activeTag)
                <span class="s">#{{ $activeTag }}</span>
            @else
                Our <span class="s">blog.</span>
            @endif
        </h1>
        @if ($categories->isNotEmpty())
            <nav class="bl-cats" aria-label="Blog categories">
                <a href="{{ route('blog') }}" class="{{ ! $activeCategory && ! $activeTag ? 'is-on' : '' }}">All</a>
                @foreach ($categories as $c)
                    <a href="{{ route('blog', ['category' => $c->slug]) }}" class="{{ $activeCategory?->is($c) ? 'is-on' : '' }}">{{ $c->name }}</a>
                @endforeach
            </nav>
        @endif
    </div>
</section>
<section class="bl-list">
    <div class="bl-wrap">
        @if ($posts->isNotEmpty())
            <div class="bl-grid">
                @foreach ($posts as $p)
                    @include('public.partials.post-card', ['post' => $p])
                @endforeach
            </div>
            @if ($paged && $posts->hasPages())
                <div class="bl-pager">{{ $posts->links() }}</div>
            @endif
        @else
            <p class="bl-empty">No posts yet.</p>
        @endif
    </div>
</section>
@endsection
