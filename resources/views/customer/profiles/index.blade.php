@extends('layouts.app')
@section('title', 'Business Profiles')
@section('content')
<div class="mb-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="h1">Business profiles</h1>
    @if ($profiles->count() < $max)<a href="{{ route('business.setup.create') }}" class="btn-primary">+ Add another business</a>@endif
</div>
<p class="muted mb-6">Each business profile has its own QR code and its own plan. Your first QR gets a free {{ setting('trial.days', 7) }}-day trial; every other profile needs a paid plan to use AI review drafting. Customers can always reach your Google review page.</p>
@error('profile')<div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</div>@enderror
@error('confirm_name')<div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</div>@enderror

@unless ($credits['can_send'])@include('shared.whatsapp-empty')@endunless

<div class="space-y-4">
@forelse ($profiles as $p)
    @php $paidRunning = $p->campaigns->filter(fn ($c) => $c->plan_running && ! $c->subscription?->is_trial)->count(); @endphp
    <div class="card" x-data="{ confirmDelete: false, typed: '' }">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                @php $logo = $p->logoUrl(); @endphp
                <span class="relative grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-full bg-slate-100 text-lg font-semibold text-slate-500 ring-1 ring-slate-200">
                    {{ mb_strtoupper(mb_substr(trim($p->name), 0, 1)) }}
                    @if ($logo)<img src="{{ $logo }}" alt="{{ $p->name }} logo" class="absolute inset-0 h-full w-full bg-white object-contain p-0.5" onerror="this.remove()">@endif
                </span>
                <div class="min-w-0">
                    <h2 class="h2 truncate" title="{{ $p->name }}">{{ $p->name }} @unless ($p->is_active)<span class="badge-gray">Inactive</span>@endunless</h2>
                    <p class="muted">{{ collect([$p->city, $p->state])->filter()->implode(', ') ?: 'No address' }} · {{ $p->products_services_count }} products/services · Google link {{ $p->google_review_url ? 'added' : 'missing' }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @php $setupStep = \App\Http\Controllers\Customer\OnboardingController::profileNextStep($p); @endphp
                @if ($setupStep < 6)
                    <a href="{{ route('business.setup.show', [$p, $setupStep]) }}" class="btn-primary btn-sm">Continue setup (step {{ $setupStep }} of 6)</a>
                @endif
                @if ($credits['can_send'])
                    <button type="button" @click="$refs.share.showModal()" class="btn btn-sm bg-emerald-700 text-white">Share review link</button>
                @else
                    <button type="button" disabled class="btn btn-sm bg-emerald-700 text-white" title="{{ \App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE }}">Share review link</button>
                @endif
                <a href="{{ route('profiles.edit', $p) }}" class="btn-secondary btn-sm">Edit profile</a>
                <button type="button" @click="confirmDelete = !confirmDelete" class="btn-secondary btn-sm text-rose-600">Delete</button>
            </div>
        </div>

        @include('customer.profiles._share', ['p' => $p, 'share' => $share[$p->id], 'credits' => $credits])

        <form x-show="confirmDelete" x-cloak method="POST" action="{{ route('profiles.destroy', $p) }}" class="mt-4 space-y-2 rounded-lg bg-rose-50 p-4 text-sm text-rose-800">
            @csrf @method('DELETE')
            <p class="font-semibold">Delete “{{ $p->name }}”?</p>
            <ul class="list-disc pl-5">
                <li><strong>Everything of this business is deleted permanently</strong>: its QR code(s), questions &amp; answers, products &amp; services, all ratings, reviews and feedback ({{ $p->campaigns->sum(fn ($c) => $c->feedback_sessions_count ?? 0) }} feedback response(s)) and its logo. This cannot be undone.</li>
                <li>Printed QR codes will show a “QR code no longer active” page.</li>
                <li>Invoices and payments are kept for your tax records.</li>
                @if ($paidRunning)<li><strong>This profile has {{ $paidRunning }} active QR plan(s) still running. Plans are not refunded automatically.</strong></li>@endif
            </ul>
            <label class="label text-rose-800">Type <strong>{{ $p->name }}</strong> to confirm</label>
            <input name="confirm_name" x-model="typed" autocomplete="off" class="input" required>
            <div class="flex gap-2">
                <button class="btn-sm rounded-lg bg-rose-600 px-3 py-1.5 text-white disabled:opacity-50" :disabled="typed.trim().toLowerCase() !== @js(mb_strtolower(trim($p->name)))">Delete permanently</button>
                <button type="button" @click="confirmDelete = false; typed = ''" class="btn-secondary btn-sm">Cancel</button>
            </div>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="table">
                <thead><tr><th>QR campaign</th><th>Status</th><th>Plan</th><th>Valid till</th><th class="text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($p->campaigns as $c)
                    @php $s = $c->subscription; $usable = $c->plan_running; @endphp
                    <tr>
                        <td>{{ $c->name }}<div class="mt-0.5 max-w-xs break-all font-mono text-[11px] text-slate-400" style="white-space: normal">{{ $c->publicUrl() }}</div></td>
                        <td>{{ badge($c->status) }}</td>
                        <td>@if ($s){{ $s->is_trial ? 'Free trial' : $s->snapshot('name') }} {!! $usable ? '' : '<span class="badge-red">Expired</span>' !!}@elseif ($c->plan_managed)Managed by partner {!! $usable ? '' : '<span class="badge-red">Expired</span>' !!}@else<span class="text-slate-400">No plan</span>@endif</td>
                        <td>{{ $s?->expires_at?->format('d M Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('questionnaire.edit', $c) }}" class="text-sm text-brand-700 hover:underline">Questions</a>
                            <a href="{{ route('campaigns.show', $c) }}" class="ml-3 text-sm text-brand-700 hover:underline">QR code</a>
                            @if (! $usable || $s?->is_trial)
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
