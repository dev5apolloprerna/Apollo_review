@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="mb-4 flex justify-between"><h1 class="h1">Notifications</h1><form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn-secondary btn-sm">Mark all read</button></form></div>
<div class="card divide-y p-0">
    @forelse ($notifications as $n)
        <div class="p-4 {{ $n->read_at ? '' : 'bg-brand-50/50' }}"><div class="font-medium">{{ $n->data['subject'] ?? '' }}</div><div class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $n->data['body'] ?? '' }}</div><div class="mt-1 text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</div></div>
    @empty
        <div class="p-8 text-center text-slate-400">No notifications.</div>
    @endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
