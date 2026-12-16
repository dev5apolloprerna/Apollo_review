@extends('layouts.app')
@section('title', 'Google Profiles')
@section('content')
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="h1">Google accounts &amp; Business Profiles</h1>
        <p class="muted">Connect every Google account that manages one of your businesses. Choose which profiles appear in your review list.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('google.reviews.index') }}" class="btn-secondary">View reviews</a>
        <a href="{{ route('google.connect') }}" class="btn-primary">+ Connect Google account</a>
    </div>
</div>

@forelse ($accounts as $ga)
    <section class="card mb-6 p-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                @if ($ga->avatar_url)<img src="{{ $ga->avatar_url }}" alt="" class="h-10 w-10 rounded-full" referrerpolicy="no-referrer">@endif
                <div>
                    <div class="font-semibold">{{ $ga->name ?: $ga->email }}</div>
                    <div class="text-xs text-slate-500">{{ $ga->email }} · connected {{ $ga->created_at->format('d M Y') }}</div>
                </div>
                @if ($ga->isActive())
                    <span class="badge-green">Connected</span>
                @else
                    <span class="badge-red">Reconnect needed</span>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                @if (! $ga->isActive() || ! $ga->hasBusinessScope())
                    <a href="{{ route('google.connect') }}" class="btn-primary">Reconnect</a>
                @endif
                <form method="POST" action="{{ route('google.accounts.sync', $ga) }}">@csrf
                    <button class="btn-secondary">Refresh profile list</button>
                </form>
                <form method="POST" action="{{ route('google.accounts.destroy', $ga) }}" data-confirm="Disconnect {{ $ga->email }}? Its profiles and synced reviews will be removed from this app (nothing is deleted on Google).">@csrf @method('DELETE')
                    <button class="btn-danger">Disconnect</button>
                </form>
            </div>
        </header>

        @if (! $ga->hasBusinessScope())
            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 ring-1 ring-amber-200">Business Profile permission was not given for this Google account. Click Reconnect and tick “See, edit, create and delete your Google business listings”.</p>
        @endif

        <div class="mt-4 overflow-x-auto">
            <table class="table">
                <thead><tr><th>Business profile</th><th>Rating</th><th>Reviews</th><th>Last synced</th><th>Show in reviews</th><th></th></tr></thead>
                <tbody>
                @forelse ($ga->locations as $loc)
                    <tr>
                        <td>
                            <div class="font-semibold">{{ $loc->title }}</div>
                            <div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($loc->address ?: $loc->category ?: '—', 70, '…') }}</div>
                            @if ($loc->sync_error)<div class="text-xs text-rose-700">{{ $loc->sync_error }}</div>@endif
                        </td>
                        <td>{{ $loc->average_rating ? $loc->average_rating.' ★' : '—' }}</td>
                        <td>{{ number_format($loc->total_review_count) }}</td>
                        <td class="text-xs">{{ $loc->last_synced_at?->diffForHumans() ?? 'Never' }}</td>
                        <td>
                            <form method="POST" action="{{ route('google.locations.toggle', $loc) }}">@csrf @method('PUT')
                                <button class="{{ $loc->is_enabled ? 'badge-green' : 'badge-gray' }}">{{ $loc->is_enabled ? 'Shown' : 'Hidden' }}</button>
                            </form>
                        </td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('google.locations.sync', $loc) }}" class="inline">@csrf
                                <button class="text-sm font-semibold text-brand-700 hover:underline">Sync reviews</button>
                            </form>
                            @if ($loc->maps_url)
                                · <a href="{{ $loc->maps_url }}" target="_blank" rel="noopener" class="text-sm text-slate-600 hover:underline">Open on Google ↗</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No Business Profiles found in this Google account. Click “Refresh profile list” after adding or verifying a profile on Google.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@empty
    <div class="card p-8 text-center">
        <h2 class="h2">No Google account connected</h2>
        <p class="muted mx-auto mt-2 max-w-xl">Connect the Google account that owns or manages your Business Profile to see and reply to your Google reviews.</p>
        <a href="{{ route('google.connect') }}" class="btn-primary mt-4">Connect Google account</a>
    </div>
@endforelse
@endsection
