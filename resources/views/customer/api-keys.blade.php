@extends('layouts.app')
@section('title', 'API Access')
@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="h1">API access</h1>
        <p class="muted">Connect your own app, website or software to Apollo Review.</p>
    </div>
    <a href="{{ route('api.docs') }}" target="_blank" class="btn-secondary">Full API documentation ↗</a>
</div>

@if ($newKey)
    <div class="card mb-6 ring-2 ring-emerald-300" x-data="{ copied: false }">
        <h2 class="h2">Your new API key</h2>
        <p class="muted">Copy it now and keep it on your server only — for security it will <strong>not be shown again</strong>.</p>
        <div class="mt-3 flex gap-2"><input readonly value="{{ $newKey }}" class="input font-mono text-sm" x-ref="k" @focus="$el.select()">
            <button type="button" class="btn-primary" @click="navigator.clipboard.writeText($refs.k.value); copied = true" x-text="copied ? 'Copied' : 'Copy'"></button></div>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-2">
    <div class="card">
        <h2 class="h2">1. Review flow API <span class="badge-green">No key needed</span></h2>
        <p class="muted mt-1">Show your review questions inside your own mobile app, tablet/kiosk or website. It works exactly like your QR page — rating-based questions, AI review draft and the Google review button.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="table">
                <thead><tr><th>QR campaign</th><th>Review API URL</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($campaigns as $c)
                    <tr><td>{{ $c->name }}<div class="text-xs text-slate-400">{{ $c->profile?->name }}</div></td>
                        <td><code class="break-all text-xs">{{ url('/api/v1/review/'.$c->public_id) }}</code></td></tr>
                @empty
                    <tr><td colspan="2" class="text-slate-400">No QR campaign yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <pre class="mt-4 overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">GET  /review/{id}                      questions + rating rules
POST /review/{id}/sessions             start
POST /review/{id}/sessions/{s}/answers submit answers
POST /review/{id}/sessions/{s}/generate AI review draft
POST /review/{id}/sessions/{s}/google  open Google review</pre>
    </div>

    <div class="card">
        <h2 class="h2">2. Business API <span class="badge-amber">API key</span></h2>
        <p class="muted mt-1">Read your feedback &amp; reviews, ratings, QR campaigns and plans from your CRM, reports or WhatsApp bot. Read-only, only your account.</p>
        <pre class="mt-4 overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">curl "{{ url('/api/v1/business/feedback?rating=poor') }}" \
  -H "Authorization: Bearer ar_live_…"</pre>
        <form method="POST" action="{{ route('api-keys.store') }}" class="mt-4 flex gap-2">@csrf
            <input name="name" required maxlength="100" placeholder="Key name, e.g. My CRM" class="input" value="{{ old('name') }}">
            <button class="btn-primary whitespace-nowrap">Create API key</button>
        </form>
        @error('name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
        <p class="help mt-2">Keep keys on your server. Never put a key inside a mobile app or a web page.</p>
    </div>
</div>

<h2 class="h2 mb-3 mt-8">Your API keys</h2>
@include('shared.table', ['rows' => $keys, 'columns' => [
    'Name' => fn ($k) => $k->name,
    'Key' => fn ($k) => new \Illuminate\Support\HtmlString('<code class="text-xs">'.e($k->prefix).'…</code>'),
    'Created' => fn ($k) => $k->created_at->format('d M Y').($k->creator ? ' by '.$k->creator->name : ''),
    'Last used' => fn ($k) => $k->last_used_at ? $k->last_used_at->diffForHumans() : 'Never',
    'Status' => fn ($k) => $k->revoked_at ? new \Illuminate\Support\HtmlString('<span class="badge-red">Revoked</span>') : new \Illuminate\Support\HtmlString('<span class="badge-green">Active</span>'),
    '' => fn ($k) => $k->revoked_at ? '' : new \Illuminate\Support\HtmlString('<form method="POST" action="'.route('api-keys.destroy', $k).'" data-confirm="Revoke this key? Apps using it will stop working.">'.csrf_field().method_field('DELETE').'<button class="text-sm text-rose-600 hover:underline">Revoke</button></form>'),
], 'empty' => 'No API keys yet.'])
@endsection
