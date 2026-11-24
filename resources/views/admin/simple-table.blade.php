@extends('layouts.admin')
@section('title', $title)
@section('content')
<div class="mb-4 flex items-center justify-between"><h1 class="h1">{{ $title }}</h1><form class="flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Search" class="input"><button class="btn-secondary">Search</button></form></div>
@include('shared.table', ['rows' => $rows, 'columns' => $columns, 'link' => $link ?? null])
@endsection
