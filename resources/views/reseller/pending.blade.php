@extends('layouts.auth', ['tone' => 'reseller'])
@section('title', 'Application status')
@section('content')
<h1 class="h1">Application {{ label($reseller->status) }}</h1>
<p class="muted mt-2">Thank you, {{ $reseller->contact_name }}. Our team is reviewing your application for <strong>{{ $reseller->company_name }}</strong>. You'll receive an email once it's approved — customer onboarding and financial features unlock after approval.</p>
@if ($reseller->status === 'suspended')<p class="mt-4 rounded bg-rose-50 p-3 text-sm text-rose-700">Your partner account is suspended. Please contact support.</p>@endif
<form method="POST" action="{{ route('reseller.logout') }}" class="mt-6">@csrf<button class="btn-secondary">Log out</button></form>
@endsection
