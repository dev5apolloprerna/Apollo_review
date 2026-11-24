@extends('layouts.app')
@section('title', 'Billing Profiles')
@section('content')
<div class="mb-4 flex justify-between"><h1 class="h1">Billing profiles</h1><a href="{{ route('billing-profiles.create') }}" class="btn-primary">+ Add</a></div>
@include('shared.table', ['rows' => $profiles, 'columns' => [
    'Legal name' => fn ($b) => $b->legal_name, 'GSTIN' => fn ($b) => $b->gstin ?: 'Unregistered', 'State' => fn ($b) => $b->state.' ('.$b->state_code.')',
    'Email' => fn ($b) => $b->email, 'Default' => fn ($b) => $b->is_default ? 'Yes' : '',
], 'link' => fn ($b) => route('billing-profiles.edit', $b->id)])
<p class="help mt-3">GSTIN format and checksum are validated; this does not confirm that the registration is active. Issued invoices keep the details used at the time.</p>
@endsection
