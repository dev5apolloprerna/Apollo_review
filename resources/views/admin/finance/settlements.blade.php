@extends('layouts.admin')
@section('title', 'Settlements')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Gateway settlements</h1>
    @if (auth('admin')->user()->hasPermission('finance.manage'))
    <form method="POST" action="{{ route('admin.settlements.import') }}" enctype="multipart/form-data" class="flex items-center gap-2">@csrf<input type="file" name="file" accept=".csv" required class="text-sm"><button class="btn-secondary">Import Razorpay CSV</button></form>
    @endif</div>
<p class="muted mb-4">Settlements are also imported daily from the Razorpay API when keys are configured. Actual fees from settlements replace planning estimates.</p>
@include('shared.table', ['rows' => $settlements, 'columns' => [
    'Settlement ID' => fn ($s) => $s->settlement_id, 'Date' => fn ($s) => $s->settlement_date?->format('d M Y'), 'UTR' => fn ($s) => $s->utr, 'Items' => fn ($s) => $s->items_count,
    'Fees' => fn ($s) => inr($s->fees), 'GST on fees' => fn ($s) => inr($s->tax), 'Settled' => fn ($s) => inr($s->amount), 'Status' => fn ($s) => badge($s->status),
], 'link' => fn ($s) => route('admin.settlements.show', $s)])
@endsection
