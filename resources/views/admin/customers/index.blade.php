@extends('layouts.admin')
@section('title', 'Customers')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Customers</h1>
    <form class="flex flex-wrap gap-2"><input name="q" value="{{ request('q') }}" placeholder="Name, email or mobile" class="input w-56">
        <select name="status" class="input w-auto"><option value="">Any status</option>@foreach (['active', 'suspended', 'deletion_requested', 'deleted'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
        <select name="reseller" class="input w-auto"><option value="">Any reseller</option>@foreach ($resellers as $r)<option value="{{ $r->id }}" @selected(request('reseller') == $r->id)>{{ $r->company_name }}</option>@endforeach</select>
        <button class="btn-secondary">Filter</button></form></div>
@include('shared.table', ['rows' => $accounts, 'columns' => [
    'Business' => fn ($a) => $a->name, 'Owner' => fn ($a) => $a->owner?->email, 'Mobile' => fn ($a) => $a->owner?->displayMobile(), 'Business profiles' => fn ($a) => new \Illuminate\Support\HtmlString($a->profiles->isEmpty() ? '<span class="text-slate-400">None</span>'
        : '<a href="'.e(route('admin.profiles.index', ['account' => $a->id])).'" class="text-brand-700 hover:underline" title="Manage this customer\'s business profiles">'
            .e($a->profiles->take(2)->pluck('name')->implode(', ')).($a->profiles->count() > 2 ? ' +'.($a->profiles->count() - 2).' more' : '').' →</a>'),
    'QR codes' => fn ($a) => $a->campaigns_count,
    'Feedback' => fn ($a) => new \Illuminate\Support\HtmlString('<a href="'.route('admin.feedback.index', ['account' => $a->id]).'" class="text-brand-700 hover:underline">View</a>'),
    'Reseller' => fn ($a) => $a->resellerAssignment?->reseller?->company_name ?? 'Direct', 'Status' => fn ($a) => badge($a->status), 'Joined' => fn ($a) => $a->created_at->format('d M Y'),
], 'link' => fn ($a) => route('admin.customers.show', $a)])
@endsection
