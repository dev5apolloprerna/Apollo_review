@extends('layouts.admin')
@section('title', $r->company_name)
@section('content')
@php $admin = auth('admin')->user(); @endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="h1">{{ $r->company_name }}</h1><p class="muted">{{ $r->contact_name }} · {{ $r->email }} · {{ $r->mobile }} · {{ badge($r->status) }} @if ($r->code)· code <strong>{{ $r->code }}</strong>@endif</p></div>
    @if ($admin->hasPermission('resellers.manage') && in_array($r->status, ['pending_verification', 'pending_approval', 'rejected']))
        <form method="POST" action="{{ route('admin.resellers.approve', $r) }}">@csrf<button class="btn-primary">Approve application</button></form>
    @endif
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card text-sm">
        <h2 class="h2">Application</h2>
        <dl class="mt-2 space-y-1"><div>Business type: {{ $r->business_type }}</div><div>Website: {{ $r->website }}</div><div>Address: {{ $r->address }}, {{ $r->city }}, {{ $r->state }} {{ $r->pin_code }}</div>
            <div>GST: {{ $r->gst_registered ? $r->gstin : 'Not registered' }}</div><div>PAN: {{ $r->pan ? '•••••'.substr($r->pan, -4) : '—' }}</div><div>Expected volume: {{ $r->expected_volume }}</div><div class="whitespace-pre-line">Reason: {{ $r->reason_for_joining }}</div></dl>
        <h2 class="h2 mt-4">Payout details</h2>
        @if ($r->payoutProfile)
            <p>{{ $r->payoutProfile->account_holder }} · {{ $r->payoutProfile->bank_name }} ••••{{ substr((string) $r->payoutProfile->account_number, -4) }} · IFSC {{ $r->payoutProfile->ifsc }} · {{ $r->payoutProfile->verified ? 'Verified' : 'Unverified' }}</p>
            @if (! $r->payoutProfile->verified && $admin->hasPermission('resellers.manage'))<form method="POST" action="{{ route('admin.resellers.verify-payout', $r) }}" class="mt-2">@csrf @method('PUT')<button class="btn-secondary btn-sm">Mark verified</button></form>@endif
        @else<p class="text-slate-400">Not provided</p>@endif
    </div>
    @if ($admin->hasPermission('resellers.manage'))
    <form method="POST" action="{{ route('admin.resellers.commercial', $r) }}" class="card space-y-3">@csrf @method('PUT')
        <h2 class="h2">Commercial model</h2>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="commission_enabled" value="0"><input type="checkbox" name="commission_enabled" value="1" @checked($r->commission_enabled)> Model A — commission</label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="renewal_commission_enabled" value="0"><input type="checkbox" name="renewal_commission_enabled" value="1" @checked($r->renewal_commission_enabled)> Renewal commission eligible</label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="wallet_enabled" value="0"><input type="checkbox" name="wallet_enabled" value="1" @checked($r->wallet_enabled)> Model B — prepaid wallet / wholesale</label>
        @unless ($r->wallet_enabled)<label class="flex items-start gap-2 text-xs text-amber-800"><input type="checkbox" name="wallet_legal_approval" value="1" class="mt-0.5"> Business, tax and legal approval for prepaid wallet has been obtained (required to enable Model B)</label>@endunless
        <div><label class="label">Pricing profile</label><select name="reseller_pricing_profile_id" class="input"><option value="">None</option>@foreach ($profiles as $p)<option value="{{ $p->id }}" @selected($r->reseller_pricing_profile_id === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <button class="btn-primary btn-sm">Save</button>
        <p class="help">Reseller-specific commission rules: <a class="underline" href="{{ route('admin.resources.index', 'commission_rules') }}">Commission Rules</a> ({{ $rules->count() }} custom)</p>
    </form>
    <form method="POST" action="{{ route('admin.resellers.status', $r) }}" class="card h-fit space-y-3">@csrf
        <h2 class="h2">Status</h2>
        <select name="status" class="input">@foreach (\App\Models\Reseller::STATUSES as $s)<option value="{{ $s }}" @selected($r->status === $s)>{{ label($s) }}</option>@endforeach</select>
        <input name="reason" required placeholder="Reason (audited; shared with reseller on rejection/suspension)" class="input">
        <button class="btn-secondary btn-sm">Update status</button>
        <p class="help">Suspending a reseller never removes their customers' accounts.</p>
    </form>
    @endif
</div>
<div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-7">
    @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'available' => 'Available', 'requested' => 'In payout', 'paid' => 'Paid', 'reversed' => 'Reversed'] as $k => $l)@include('shared.stat', ['label' => $l, 'value' => inr($summary[$k])])@endforeach
    @include('shared.stat', ['label' => 'Wallet', 'value' => inr($wallet)])
</div>
<h2 class="h2 mb-3 mt-8">Customers</h2>
@include('shared.table', ['rows' => $customers, 'columns' => ['Business' => fn ($a) => $a->name, 'Owner' => fn ($a) => $a->owner?->email, 'Status' => fn ($a) => badge($a->status)], 'link' => fn ($a) => route('admin.customers.show', $a)])
@endsection
