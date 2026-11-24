@extends('layouts.public')
@section('title', $policy->seo_title ?: $policy->title)
@section('description', $policy->meta_description ?: $policy->title.' — Apollo Review')
@section('content')
<article class="mx-auto max-w-3xl px-4 py-16">
    <h1 class="text-4xl font-extrabold">{{ $policy->title }}</h1>
    <div class="mt-2 text-sm text-slate-500">Version {{ $policy->currentVersion->version }} · Effective {{ $policy->currentVersion->effective_date->format('d M Y') }} · Last updated {{ $policy->currentVersion->created_at->format('d M Y') }}</div>
    <div class="prose prose-slate mt-8 max-w-none">{!! $policy->currentVersion->content !!}</div>
</article>
@endsection
