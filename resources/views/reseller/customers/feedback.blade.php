@extends('layouts.reseller')
@section('title', 'Reviews — '.$account->name)
@section('content')
<a href="{{ route('reseller.customers.setup', $account->id) }}" class="text-sm text-emerald-700">← Set up {{ $account->name }}</a>
<div class="mt-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="h1">Reviews & answers — {{ $account->name }}</h1>
    <div class="flex flex-wrap gap-1 text-sm">
        <a href="{{ route('reseller.customers.feedback', $account->id) }}" class="rounded-full px-3 py-1 ring-1 {{ request('rating') ? 'ring-slate-200' : 'bg-emerald-700 text-white ring-emerald-700' }}">All</a>
        @foreach (['good' => 'Good 4–5★', 'average' => 'Average 3★', 'poor' => 'Poor 1–2★'] as $b => $n)
            <a href="{{ route('reseller.customers.feedback', [$account->id, 'rating' => $b]) }}" class="rounded-full px-3 py-1 ring-1 {{ request('rating') === $b ? 'bg-emerald-700 text-white ring-emerald-700' : 'ring-slate-200' }}">{{ $n }}</a>
        @endforeach
    </div>
</div>
<div class="mt-4 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
    <table class="table w-full text-sm">
        <thead><tr><th>Date</th><th>Business / QR</th><th>Rating</th><th>Service</th><th>Review text</th><th>Google</th><th class="text-right">Details</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($sessions as $s)
            <tr class="align-top hover:bg-slate-50">
                <td class="text-slate-500">{{ $s->completed_at?->format('d M Y') }}<div class="text-xs text-slate-400">{{ $s->completed_at?->format('h:i A') }}</div></td>
                <td>{{ \App\View\Cells::business($s->campaign?->profile, $s->campaign?->name, 26, $s->campaign?->name) }}</td>
                <td>@include('shared.rating', ['session' => $s])</td>
                <td title="{{ $s->productService?->name }}">{{ \Illuminate\Support\Str::limit($s->productService?->name ?? '—', 28, '...') }}</td>
                <td>{{ \App\View\Cells::text($s->review_text, 90) }}</td>
                <td>@if ($s->google_redirected_at)<span class="badge-green">Opened</span>@else<span class="text-slate-400">—</span>@endif</td>
                <td class="text-right"><a href="{{ route('reseller.customers.feedback.show', [$account->id, $s->uuid]) }}" class="whitespace-nowrap font-medium text-emerald-700 hover:underline">View answers →</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-10 text-center text-slate-400">No feedback yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $sessions->links() }}</div>
@endsection
