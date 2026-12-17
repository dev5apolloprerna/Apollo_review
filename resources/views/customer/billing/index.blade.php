@extends('layouts.app')
@section('title', 'Billing & Invoices')
@section('content')
<h1 class="h1 mb-4">Billing & invoices</h1>
<form class="mb-4 flex flex-wrap gap-2">
    <input type="date" name="from" value="{{ request('from') }}" class="input w-auto"><input type="date" name="to" value="{{ request('to') }}" class="input w-auto">
    <select name="fy" class="input w-auto"><option value="">All financial years</option>@foreach ($years as $y)<option value="{{ $y }}" @selected(request('fy') === $y)>FY 20{{ substr($y, 0, 2) }}-{{ substr($y, 2) }}</option>@endforeach</select>
    <select name="type" class="input w-auto"><option value="">All types</option>@foreach (['subscription_new' => 'Subscription', 'subscription_renewal' => 'Renewal', 'additional_qr' => 'Additional QR', 'ai_package' => 'AI package', 'whatsapp_package' => 'WhatsApp package', 'acrylic_stand' => 'Acrylic stand', 'extension' => 'Extension'] as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
    <select name="status" class="input w-auto"><option value="">Any status</option>@foreach (['issued', 'partially_credited', 'fully_credited'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select>
    <button class="btn-secondary">Filter</button>
</form>
@include('shared.table', ['rows' => $invoices, 'columns' => [
    'Invoice' => fn ($i) => $i->number, 'Date' => fn ($i) => $i->issued_at->format('d M Y'),
    'Product' => fn ($i) => \Illuminate\Support\Str::limit($i->order->items->first()?->description, 40),
    'QR campaign' => fn ($i) => $i->order->items->pluck('campaign.name')->filter()->unique()->implode(', '),
    'Taxable' => fn ($i) => inr($i->taxable_amount), 'GST' => fn ($i) => inr($i->totalTax()), 'Total' => fn ($i) => inr($i->total_amount),
    'Payment' => fn ($i) => ($i->payment_snapshot['method'] ?? '—').' · '.($i->payment_snapshot['status'] ?? ''),
    'Status' => fn ($i) => badge($i->status),
    'Documents' => fn ($i) => new \Illuminate\Support\HtmlString('<a class="text-brand-700" target="_blank" href="'.route('billing.invoice', $i).'">View/Print</a> · <a class="text-brand-700" href="'.route('billing.invoice.pdf', $i).'">PDF</a>'.$i->creditNotes->map(fn ($c) => ' · <a class="text-brand-700" href="'.route('billing.creditnote.pdf', $c).'">'.e($c->number).'</a>')->implode('')
        .($i->order->payments->first() ? ' · <a class="text-brand-700" target="_blank" href="'.route('billing.receipt', $i->order->payments->first()).'">Receipt</a>' : '')),
], 'empty' => 'No invoices yet.'])
@endsection
