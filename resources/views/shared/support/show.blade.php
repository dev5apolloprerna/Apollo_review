@extends($layout === 'reseller' ? 'layouts.reseller' : 'layouts.app')
@section('title', $ticket->subject)
@section('content')
<a href="{{ route($route.'.index') }}" class="text-sm text-brand-700">← All tickets</a>
<div class="mt-2 flex items-center gap-3"><h1 class="h1">{{ $ticket->subject }}</h1>{{ badge($ticket->status) }}</div>
<div class="mt-4 space-y-3">
    @foreach ($ticket->messages as $m)
        <div class="rounded-xl p-4 {{ $m->author_type === 'admin' ? 'bg-brand-50' : 'bg-white ring-1 ring-slate-200' }}"><div class="text-xs text-slate-500">{{ $m->author_type === 'admin' ? 'Apollo Support' : 'You' }} · {{ $m->created_at->format('d M Y H:i') }}</div><div class="mt-1 whitespace-pre-line text-sm">{{ $m->body }}</div></div>
    @endforeach
</div>
<form method="POST" action="{{ route($route.'.reply', $ticket->id) }}" class="card mt-4 space-y-3">@csrf<textarea name="body" rows="4" required class="input" placeholder="Reply"></textarea><button class="btn-primary">Send</button></form>
@endsection
