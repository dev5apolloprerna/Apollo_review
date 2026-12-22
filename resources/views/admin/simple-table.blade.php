@extends('layouts.admin')
@section('title', $title)
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">{{ $title }}</h1><form class="flex gap-2">@foreach (['account', 'profile'] as $keep)@if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach<input name="q" value="{{ request('q') }}" placeholder="{{ $searchPlaceholder ?? 'Search' }}" class="input"><button class="btn-secondary">Search</button></form>@if (! empty($action))<a href="{{ $action[1] }}" class="btn-primary">{{ $action[0] }}</a>@endif</div>
@if (! empty($intro))<p class="mb-4 text-sm text-slate-600">{{ $intro }}</p>@endif
@if (! empty($filter))
    <p class="mb-3 text-sm text-slate-600">Showing only {{ $filter }} · <a href="{{ url()->current() }}" class="text-brand-700 hover:underline">Show all</a></p>
@endif
@include('shared.table', ['rows' => $rows, 'columns' => $columns, 'link' => $link ?? null] + (isset($empty) ? ['empty' => $empty] : []))
@endsection
