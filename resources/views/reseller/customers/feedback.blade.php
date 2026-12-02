@extends('layouts.reseller')
@section('title', 'Reviews — '.$account->name)
@section('content')
<a href="{{ route('reseller.customers.setup', $account->id) }}" class="text-sm text-emerald-700">← Set up {{ $account->name }}</a>
<div class="mt-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="h1">Reviews & answers — {{ $account->name }}</h1>
    <div class="flex gap-1 text-sm">
        <a href="{{ route('reseller.customers.feedback', $account->id) }}" class="rounded-full px-3 py-1 ring-1 {{ request('rating') ? 'ring-slate-200' : 'bg-emerald-700 text-white ring-emerald-700' }}">All</a>
        @foreach (['good' => 'Good 4–5★', 'average' => 'Average 3★', 'poor' => 'Poor 1–2★'] as $b => $n)
            <a href="{{ route('reseller.customers.feedback', [$account->id, 'rating' => $b]) }}" class="rounded-full px-3 py-1 ring-1 {{ request('rating') === $b ? 'bg-emerald-700 text-white ring-emerald-700' : 'ring-slate-200' }}">{{ $n }}</a>
        @endforeach
    </div>
</div>
<div class="card mt-4 overflow-x-auto">
    <table class="table w-full text-sm">
        <thead><tr><th>Date</th><th>Business / QR</th><th>Rating</th><th>Service</th><th>Review text</th><th>Google</th><th></th></tr></thead>
        <tbody>
        @forelse ($sessions as $s)
            <tr>
                <td class="whitespace-nowrap">{{ $s->completed_at?->format('d M Y H:i') }}</td>
                <td>{{ $s->campaign?->profile?->name }}</td>
                <td>@include('shared.rating', ['session' => $s])</td>
                <td>{{ $s->productService?->name ?? '—' }}</td>
                <td class="max-w-md">{{ $s->review_text ? \Illuminate\Support\Str::limit($s->review_text, 120) : '—' }}</td>
                <td>{{ $s->google_redirected_at ? 'Opened' : '—' }}</td>
                <td><a href="{{ route('reseller.customers.feedback.show', [$account->id, $s->id]) }}" class="text-emerald-700">View answers</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-slate-400">No feedback yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="mt-4">{{ $sessions->links() }}</div>
</div>
@endsection
