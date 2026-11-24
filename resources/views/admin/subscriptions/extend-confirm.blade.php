@extends('layouts.admin')
@section('title', 'Confirm extension')
@section('content')
<div class="card mx-auto max-w-xl">
    <h1 class="h1">Confirm extension</h1>
    <p class="muted">{{ $sub->businessAccount->name }} · {{ $sub->campaign?->name }}</p>
    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
        <dt class="muted">Existing start</dt><dd>{{ $p['starts_at']?->format('d M Y') ?? '—' }}</dd>
        <dt class="muted">Existing expiry</dt><dd>{{ $p['current_expiry']?->format('d M Y') ?? '—' }}</dd>
        <dt class="muted">Extending from</dt><dd>{{ $p['base']->format('d M Y') }}</dd>
        <dt class="muted">Proposed new expiry</dt><dd class="font-bold text-emerald-700">{{ $p['new_expiry']->format('d M Y') }}</dd>
        <dt class="muted">AI allowance</dt><dd>{{ $p['current_ai'] }} (used {{ $p['ai_used'] }}) → <strong>{{ $p['new_ai'] }}</strong></dd>
        <dt class="muted">Type</dt><dd>Complimentary (no payment, invoice or revenue)</dd>
        <dt class="muted">Reason</dt><dd>{{ $input['reason'] }}</dd>
        @if ($p['mandate_conflict'])<dt class="muted">Auto-renew</dt><dd>{{ label($input['mandate_resolution'] ?? 'not resolved') }}</dd>@endif
    </dl>
    <form method="POST" action="{{ route('admin.subscriptions.extend', $sub) }}" class="mt-6">@csrf
        @foreach ($input as $k => $v)@if ($v !== null)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> I confirm this extension. It will be audit-logged and the customer notified.</label>
        <div class="mt-4 flex gap-2"><button class="btn-primary">Apply extension</button><a href="{{ route('admin.subscriptions.show', $sub) }}" class="btn-secondary">Cancel</a></div>
    </form>
</div>
@endsection
