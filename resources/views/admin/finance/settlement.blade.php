@extends('layouts.admin')
@section('title', 'Settlement '.$s->settlement_id)
@section('content')
<h1 class="h1">Settlement {{ $s->settlement_id }}</h1>
<p class="muted">{{ $s->settlement_date?->format('d M Y') }} · UTR {{ $s->utr }} · {{ badge($s->status) }}</p>
@include('shared.table', ['rows' => $s->items, 'columns' => [
    'Type' => fn ($i) => label($i->entity_type), 'Entity' => fn ($i) => $i->entity_id, 'Order' => fn ($i) => $i->payment?->order?->number ?? '—', 'Amount' => fn ($i) => inr($i->amount),
    'Fee' => fn ($i) => inr($i->fee), 'Tax' => fn ($i) => inr($i->tax), 'Settled' => fn ($i) => inr($i->settled_amount), 'Matched' => fn ($i) => $i->matched ? '✓' : '⚠', 'Discrepancy' => fn ($i) => $i->discrepancy ?? '',
    'Resolve' => fn ($i) => ! $i->matched && auth('admin')->user()->hasPermission('finance.manage') ? new \Illuminate\Support\HtmlString('<form method="POST" class="flex gap-1" action="'.route('admin.settlements.resolve', $i).'">'.csrf_field().'<input name="note" required placeholder="Audit note" class="input w-40 py-1"><button class="btn-secondary btn-sm">Resolve</button></form>') : '',
]])
@endsection
