@extends('layouts.admin')
@section('title', 'Reports & Exports')
@section('content')
<h1 class="h1 mb-4">Reports & exports</h1>
<div class="grid gap-6 lg:grid-cols-3">
    @if (auth('admin')->user()->hasPermission('reports.export'))
    <form method="POST" action="{{ route('admin.reports.export') }}" class="card space-y-3">@csrf
        <h2 class="h2">New export</h2>
        <select name="report" class="input">@foreach ($reports as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <div class="grid grid-cols-2 gap-2"><input type="date" name="from" class="input"><input type="date" name="to" class="input"></div>
        <input name="fy" placeholder="Financial year (e.g. 2627) — overrides dates" class="input">
        <select name="b2b" class="input"><option value="">B2B + B2C</option><option value="b2b">B2B only</option><option value="b2c">B2C only</option></select>
        <select name="state" class="input"><option value="">Any place of supply</option>@foreach ($states as $c => $s)<option value="{{ $c }}">{{ $s }}</option>@endforeach</select>
        <select name="reseller_id" class="input"><option value="">Any reseller</option>@foreach ($resellers as $r)<option value="{{ $r->id }}">{{ $r->company_name }}</option>@endforeach</select>
        <input name="gstin" placeholder="Customer GSTIN" class="input"><input name="customer_id" placeholder="Customer account ID" class="input">
        <select name="format" class="input"><option value="xlsx">Excel (XLSX)</option><option value="pdf">PDF summary</option></select>
        <button class="btn-primary w-full">Queue export</button>
        <p class="help">Exports run in the background; download links are signed and expire after 24 hours.</p>
    </form>
    @endif
    <div class="lg:col-span-2">
        <h2 class="h2 mb-3">Your recent exports <a href="{{ route('admin.reports.index') }}" class="ml-2 text-sm text-brand-700">Refresh</a></h2>
        @include('shared.table', ['rows' => $exports, 'columns' => [
            'Requested' => fn ($e) => $e->created_at->format('d M Y H:i'), 'Report' => fn ($e) => $reports[$e->report] ?? $e->report, 'Format' => fn ($e) => strtoupper($e->format),
            'Status' => fn ($e) => badge($e->status), 'Download' => fn ($e) => $e->url ? new \Illuminate\Support\HtmlString('<a class="text-brand-700" href="'.e($e->url).'">Download</a>') : ($e->error ? \Illuminate\Support\Str::limit($e->error, 40) : '—'),
        ]])
    </div>
</div>
@endsection
