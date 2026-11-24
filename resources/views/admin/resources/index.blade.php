@extends('layouts.admin')
@section('title', $r['label'])
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">{{ $r['label'] }}</h1>
    <div class="flex gap-2"><form class="flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Search" class="input"><button class="btn-secondary">Search</button></form><a href="{{ route('admin.resources.create', $r['key']) }}" class="btn-primary">+ New</a></div></div>
@php
    $fmt = function ($row, $col) use ($r) {
        $v = $row->{$col};
        $type = $r['fields'][$col][0] ?? null;
        return match (true) {
            $type === 'money' => $v === null ? '—' : inr((int) $v),
            $type === 'bool' || is_bool($v) => $v ? 'Yes' : 'No',
            $v instanceof \DateTimeInterface => $v->format('d M Y'),
            is_array($v) => \Illuminate\Support\Str::limit(implode(', ', array_map(fn ($x) => is_array($x) ? json_encode($x) : $x, $v)), 60),
            $type === 'select' && is_callable($r['fields'][$col][3] ?? null) => (($r['fields'][$col][3])()[$v] ?? $v) ?? '—',
            $type === 'select' && is_array($r['fields'][$col][3] ?? null) => $r['fields'][$col][3][$v] ?? $v,
            default => \Illuminate\Support\Str::limit((string) $v, 60),
        };
    };
    $columns = collect($r['columns'])->mapWithKeys(fn ($c) => [label(str_replace('_id', '', $c)) => fn ($row) => $fmt($row, $c)])->all();
@endphp
@include('shared.table', ['rows' => $rows, 'columns' => $columns, 'link' => fn ($row) => route('admin.resources.edit', [$r['key'], $row->id])])
@endsection
