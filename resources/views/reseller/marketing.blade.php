@extends('layouts.reseller')
@section('title', 'Marketing Materials')
@section('content')
<h1 class="h1">Marketing materials</h1>
<p class="muted mb-4">Templates automatically include your referral link. Please do not make claims about Google rankings, guaranteed reviews or guaranteed income.</p>
<div class="grid gap-4 md:grid-cols-3">
    @forelse ($materials as $m)
        <div class="card"><span class="badge-gray">{{ label($m->type) }}</span>@if ($m->industry)<span class="badge-blue ml-1">{{ $m->industry->name }}</span>@endif
            <div class="mt-2 font-semibold">{{ $m->title }}</div><p class="muted mt-1">{{ $m->description }}</p>
            <a href="{{ route('reseller.marketing.download', $m) }}" class="mt-3 inline-block text-sm text-emerald-700">{{ $m->url && ! $m->file_path && ! $m->template_body ? 'Open ↗' : 'Download' }}</a></div>
    @empty
        <p class="text-slate-400">No materials published yet.</p>
    @endforelse
</div>
@endsection
