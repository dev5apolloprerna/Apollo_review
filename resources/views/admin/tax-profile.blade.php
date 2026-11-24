@extends('layouts.admin')
@section('title', 'GST & Invoice Settings')
@section('content')
<form method="POST" action="{{ route('admin.tax.profile.update') }}" enctype="multipart/form-data" class="card max-w-4xl space-y-4">@csrf @method('PUT')
    <h1 class="h1">Company tax profile</h1>
    <p class="muted">Saving creates a new effective-dated profile; issued invoices keep the supplier snapshot they were issued with. Live invoices are blocked until the profile is marked production-ready with a valid GSTIN. Do not enter details you have not verified.</p>
    <div class="grid gap-4 md:grid-cols-2">
        <div><label class="label">Registered legal name</label><input name="legal_name" required value="{{ $profile->legal_name }}" class="input"></div>
        <div><label class="label">Trade name</label><input name="trade_name" value="{{ $profile->trade_name }}" class="input"></div>
        <div><label class="label">GSTIN</label><input name="gstin" value="{{ $profile->gstin }}" maxlength="15" class="input uppercase"></div>
        <div><label class="label">PAN</label><input name="pan" value="{{ $profile->pan }}" maxlength="10" class="input uppercase"></div>
        <div class="md:col-span-2"><label class="label">Registered address</label><textarea name="address" required rows="2" class="input">{{ $profile->address }}</textarea></div>
        <div><label class="label">State</label><select name="state_code" class="input">@foreach ($states as $c => $s)<option value="{{ $c }}" @selected($profile->state_code == $c)>{{ $c }} — {{ $s }}</option>@endforeach</select></div>
        <div><label class="label">Billing email</label><input name="billing_email" value="{{ $profile->billing_email }}" class="input"></div>
        <div><label class="label">Contact number</label><input name="contact_number" value="{{ $profile->contact_number }}" class="input"></div>
        <div><label class="label">Authorised signatory</label><input name="authorized_signatory" value="{{ $profile->authorized_signatory }}" class="input"></div>
        <div><label class="label">Invoice prefix</label><input name="invoice_prefix" required value="{{ $profile->invoice_prefix }}" maxlength="4" class="input uppercase"><p class="help">Numbers look like {{ $profile->invoice_prefix ?: 'AR' }}/{{ \App\Support\FinancialYear::code(now()) }}/000001</p></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">Credit note prefix</label><input name="credit_note_prefix" required value="{{ $profile->credit_note_prefix ?: 'CN' }}" maxlength="4" class="input uppercase"></div><div><label class="label">Receipt prefix</label><input name="receipt_prefix" required value="{{ $profile->receipt_prefix ?: 'RV' }}" maxlength="4" class="input uppercase"></div></div>
        <div><label class="label">Logo</label><input type="file" name="logo" accept="image/*" class="text-sm"></div>
        <div><label class="label">Effective from</label><input type="date" name="effective_from" required value="{{ now()->toDateString() }}" class="input"></div>
        <div class="md:col-span-2"><label class="label">Invoice footer / declaration</label><textarea name="invoice_footer" rows="2" class="input">{{ $profile->invoice_footer }}</textarea></div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="einvoicing_applicable" value="0"><input type="checkbox" name="einvoicing_applicable" value="1" @checked($profile->einvoicing_applicable)> E-invoicing applicable (requires an IRP/GSP integration and CA confirmation — B2B invoices then need an IRN)</label>
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_production_ready" value="0"><input type="checkbox" name="is_production_ready" value="1" @checked($profile->is_production_ready)> Details verified with our CA — enable live tax invoices</label>
    <button class="btn-primary">Save new profile version</button>
</form>
<h2 class="h2 mb-2 mt-8">History</h2>
@include('shared.table', ['rows' => $history, 'columns' => ['Effective' => fn ($h) => $h->effective_from->format('d M Y'), 'Legal name' => fn ($h) => $h->legal_name, 'GSTIN' => fn ($h) => $h->gstin ?? '—', 'State' => fn ($h) => $h->state_code, 'Prefix' => fn ($h) => $h->invoice_prefix, 'Live' => fn ($h) => $h->is_production_ready ? 'Yes' : 'No']])
@endsection
