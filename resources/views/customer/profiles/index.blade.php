@extends('layouts.app')
@section('title', 'Business Profiles')
@section('content')
<div class="mb-4 flex justify-between"><h1 class="h1">Business profiles</h1><a href="{{ route('profiles.create') }}" class="btn-primary">+ New profile</a></div>
@include('shared.table', ['rows' => $profiles, 'columns' => [
    'Name' => fn ($p) => $p->name, 'City' => fn ($p) => $p->city, 'Products/services' => fn ($p) => $p->products_services_count,
    'QR campaigns' => fn ($p) => $p->campaigns_count, 'Status' => fn ($p) => badge($p->is_active ? 'active' : 'inactive'),
], 'link' => fn ($p) => route('profiles.edit', $p)])
@endsection
