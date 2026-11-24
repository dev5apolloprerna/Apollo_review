@extends('layouts.app')
@section('title', 'Profile Settings')
@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-4">@csrf @method('PUT')
        <h2 class="h2">Your details</h2>
        <div><label class="label">Name</label><input name="name" value="{{ $user->name }}" class="input" required></div>
        <div><label class="label">Business name</label><input name="business_name" value="{{ $account->name }}" class="input" required></div>
        <div><label class="label">Email</label><input value="{{ $user->email }}" disabled class="input bg-slate-50"></div>
        <div><label class="label">Mobile</label><input name="mobile" value="{{ $user->mobile }}" class="input" required></div>
        <button class="btn-primary">Save</button>
    </form>
    <form method="POST" action="{{ route('settings.password') }}" class="card space-y-4">@csrf @method('PUT')
        <h2 class="h2">Change password</h2>
        <div><label class="label">Current password</label><input type="password" name="current_password" class="input" required autocomplete="current-password"></div>
        <div><label class="label">New password</label><input type="password" name="password" class="input" required autocomplete="new-password"></div>
        <div><label class="label">Confirm new password</label><input type="password" name="password_confirmation" class="input" required autocomplete="new-password"></div>
        <button class="btn-primary">Update password</button>
    </form>
    @if ($account->currentReseller())
    <form method="POST" action="{{ route('settings.reseller-access') }}" class="card space-y-3">@csrf @method('PUT')
        <h2 class="h2">Partner access</h2>
        <p class="muted">Your partner {{ $account->currentReseller()->company_name }} can {{ $account->reseller_access_allowed ? 'currently' : 'not currently' }} view your setup to assist you. They can never see your password.</p>
        <input type="hidden" name="allowed" value="{{ $account->reseller_access_allowed ? 0 : 1 }}">
        <button class="btn-secondary">{{ $account->reseller_access_allowed ? 'Revoke partner access' : 'Allow partner access' }}</button>
    </form>
    @endif
    <form method="POST" action="{{ route('settings.delete') }}" class="card space-y-3 ring-rose-200" data-confirm="Request account deletion? This cannot be undone once processed.">@csrf
        <h2 class="h2 text-rose-700">Delete account</h2>
        <p class="muted">We will delete your business data after review. Tax invoices and financial records are retained as required by law. See our <a class="underline" href="{{ route('policy', 'account-deletion-policy') }}">Account Deletion Policy</a>.</p>
        <input type="password" name="current_password" placeholder="Current password" class="input" required>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> I understand</label>
        <button class="btn-danger">Request deletion</button>
    </form>
</div>
@endsection
