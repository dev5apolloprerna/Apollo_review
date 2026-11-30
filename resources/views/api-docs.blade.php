@extends('layouts.base')
@section('title', 'Apollo Review API')
@section('body')
<div class="mx-auto max-w-4xl px-4 py-10">
    <a href="{{ url('/') }}" class="text-sm text-brand-700">← Apollo Review</a>
    <article class="prose prose-slate mt-4 max-w-none prose-pre:bg-slate-900 prose-pre:text-slate-100 prose-table:text-sm">{!! $html !!}</article>
</div>
@endsection
