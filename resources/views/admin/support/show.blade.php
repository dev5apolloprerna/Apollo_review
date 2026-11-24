@extends('layouts.admin')
@section('title', $ticket->subject)
@section('content')
<h1 class="h1">{{ $ticket->subject }}</h1><p class="muted">{{ label($ticket->requester_type) }} #{{ $ticket->requester_id }} · {{ badge($ticket->status) }}</p>
<div class="mt-4 space-y-3">@foreach ($ticket->messages as $m)<div class="rounded-xl p-4 {{ $m->author_type === 'admin' ? 'bg-brand-50' : 'bg-white ring-1 ring-slate-200' }}"><div class="text-xs text-slate-500">{{ label($m->author_type) }} · {{ $m->created_at->format('d M Y H:i') }}</div><div class="mt-1 whitespace-pre-line text-sm">{{ $m->body }}</div></div>@endforeach</div>
<form method="POST" action="{{ route('admin.support.reply', $ticket) }}" class="card mt-4 space-y-3">@csrf<textarea name="body" rows="4" class="input" placeholder="Reply"></textarea>
    <div class="flex gap-2"><select name="status" class="input w-auto">@foreach (['open', 'pending', 'resolved', 'closed'] as $s)<option @selected($ticket->status === $s)>{{ $s }}</option>@endforeach</select><button class="btn-primary">Send / update</button></div></form>
@endsection
