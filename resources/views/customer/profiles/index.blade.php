@extends('layouts.app')
@section('title', 'Business Profiles')
@section('content')
<div class="mb-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="h1">Business profiles</h1>
    @if ($profiles->count() < $max)<a href="{{ route('profiles.create') }}" class="btn-primary">+ Add another business</a>@endif
</div>
<p class="muted mb-6">Each business profile has its own QR code and its own plan. Your first QR gets a free {{ setting('trial.days', 7) }}-day trial; every other profile needs a paid plan to use AI review drafting. Customers can always reach your Google review page.</p>
@error('profile')<div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</div>@enderror

<div class="space-y-4">
@forelse ($profiles as $p)
    <div class="card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="h2">{{ $p->name }} @unless ($p->is_active)<span class="badge-gray">Inactive</span>@endunless</h2>
                <p class="muted">{{ collect([$p->city, $p->state])->filter()->implode(', ') ?: 'No address' }} · {{ $p->products_services_count }} products/services · Google link {{ $p->google_review_url ? 'added' : 'missing' }}</p>
            </div>
            <a href="{{ route('profiles.edit', $p) }}" class="btn-secondary btn-sm">Edit profile</a>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="table">
                <thead><tr><th>QR campaign</th><th>Status</th><th>Plan</th><th>Valid till</th><th class="text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($p->campaigns as $c)
                    @php $s = $c->subscription; $usable = $s && $s->isUsable(); @endphp
                    <tr>
                        <td>{{ $c->name }}<div class="mt-0.5 max-w-xs break-all font-mono text-[11px] text-slate-400">{{ $c->publicUrl() }}</div></td>
                        <td>{{ badge($c->status) }}</td>
                        <td>@if ($s){{ $s->is_trial ? 'Free trial' : $s->snapshot('name') }} {!! $usable ? '' : '<span class="badge-red">Expired</span>' !!}@else<span class="text-slate-400">No plan</span>@endif</td>
                        <td>{{ $s?->expires_at?->format('d M Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('questionnaire.edit', $c) }}" class="text-sm text-brand-700 hover:underline">Questions</a>
                            <a href="{{ route('campaigns.show', $c) }}" class="ml-3 text-sm text-brand-700 hover:underline">QR code</a>
                            @if (! $usable || $s->is_trial)
                                <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $c->id]) }}" class="btn-primary btn-sm ml-3">{{ $s ? ($s->is_trial ? 'Upgrade' : 'Renew') : 'Choose plan' }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-center text-slate-400">No QR yet. <a href="{{ route('campaigns.create', ['profile' => $p->id]) }}" class="text-brand-700">Create one</a></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="card text-center text-slate-500">No business profile yet.</div>
@endforelse
</div>
@endsection
