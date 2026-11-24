@extends('layouts.reseller')
@section('title', 'Notifications')
@section('content')
<h1 class="h1 mb-4">Notifications</h1>
<div class="card divide-y p-0">
    @forelse ($notifications as $n)
        <div class="p-4"><div class="font-medium">{{ $n->data['subject'] ?? '' }}</div><div class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $n->data['body'] ?? '' }}</div><div class="mt-1 text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</div></div>
    @empty
        <div class="p-8 text-center text-slate-400">No notifications.</div>
    @endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
