@extends('layouts.app')
@section('title', $profile->exists ? 'Edit billing profile' : 'New billing profile')
@section('content')
<div class="card max-w-2xl">
    <h1 class="h1">{{ $profile->exists ? 'Edit billing profile' : 'New billing profile' }}</h1>
    @unless ($profile->exists)<p class="muted mt-1">We filled in the details from your account. Check them and add what is missing.</p>@endunless
    @include('customer.billing.profile-fields', ['action' => $profile->exists ? route('billing-profiles.update', $profile->id) : route('billing-profiles.store'), 'method' => $profile->exists ? 'PUT' : 'POST', 'returnTo' => $returnTo ?? null])
    @if ($profile->exists)
        <form method="POST" action="{{ route('billing-profiles.destroy', $profile->id) }}" class="mt-4" data-confirm="Remove this billing profile?">@csrf @method('DELETE')<button class="text-sm text-rose-600">Remove</button></form>
    @endif
</div>
@endsection
