@extends('layouts.admin')
@section('title', 'Resellers')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Resellers</h1>
    <div class="flex flex-wrap gap-2">
        <form class="flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Company, code, email, mobile" class="input"><select name="status" class="input w-auto"><option value="">Any status</option>@foreach (\App\Models\Reseller::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select><button class="btn-secondary">Filter</button></form>
        @if (auth('admin')->user()->hasPermission('resellers.manage'))<a href="{{ route('admin.resellers.create') }}" class="btn-primary">+ Add reseller</a>@endif
    </div>
</div>
@include('shared.table', ['rows' => $resellers, 'columns' => [
    'Company' => fn ($r) => $r->company_name, 'Contact' => fn ($r) => $r->contact_name, 'Email' => fn ($r) => $r->email, 'Mobile' => fn ($r) => $r->mobile, 'State' => fn ($r) => $r->state,
    'Code' => fn ($r) => $r->code ?? '—', 'Customers' => fn ($r) => $r->assignments_count, 'Models' => fn ($r) => collect(['Commission' => $r->commission_enabled, 'Wallet' => $r->wallet_enabled])->filter()->keys()->implode(', '),
    'Status' => fn ($r) => badge($r->status), 'Created' => fn ($r) => $r->created_at->format('d M Y'),
], 'link' => fn ($r) => route('admin.resellers.show', $r), 'empty' => 'No resellers yet — use “Add reseller” to create one.'])
@endsection
