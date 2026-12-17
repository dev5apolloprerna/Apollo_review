@extends('layouts.reseller')
@section('title', $title)
@section('content')
<h1 class="h1 mb-4">{{ $title }}</h1>
@include('shared.table', ['rows' => $subs, 'columns' => [
    'Customer' => fn ($s) => $s->businessAccount->name, 'Campaign' => fn ($s) => $s->campaign?->name, 'Plan' => fn ($s) => $s->snapshot('name'),
    'Last paid by' => fn ($s) => ($o = $s->purchases->last()?->order) ? ($o->purchaser_type === 'customer' ? 'Customer' : ($o->reseller_id === current_reseller()->id ? 'You' : 'Another partner')) : '—',
    'Type' => fn ($s) => $s->is_trial ? 'Trial' : label($s->source), 'Expires' => fn ($s) => $s->expires_at?->format('d M Y'),
    'Status' => fn ($s) => badge($s->isUsable() ? $s->status : 'expired'), 'Auto-renew' => fn ($s) => $s->auto_renew ? 'On' : 'Off',
], 'link' => fn ($s) => route('reseller.customers.show', $s->business_account_id)])
@endsection
