@extends('layouts.app')
@section('title', 'Profile Settings')
@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-4">@csrf @method('PUT')
        <h2 class="h2">Your details</h2>
        <div><label class="label">Name</label><input name="name" value="{{ $user->name }}" class="input" required></div>
        <div><label class="label">Business name</label><input name="business_name" value="{{ $account->name }}" class="input" required></div>
        <div><label class="label">Email</label><input value="{{ $user->email }}" disabled class="input bg-slate-50"></div>
        <div><label class="label" for="mobile">Mobile</label>
            <div class="flex gap-2">
                @include('shared.country-code-select', ['selected' => old('country_code', $user->country_code), 'class' => 'input w-36 shrink-0'])
                <input id="mobile" name="mobile" type="tel" value="{{ old('mobile', $user->mobile) }}" class="input min-w-0 flex-1" @required($user->mobile)>
            </div>
            @error('country_code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            @error('mobile')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <button class="btn-primary">Save</button>
    </form>
    <form method="POST" action="{{ route('settings.password') }}" class="card space-y-4">@csrf @method('PUT')
        <h2 class="h2">{{ $user->hasPassword() ? 'Change password' : (setting('google.customer_access', false) ? 'Set a password (optional)' : 'Set a password') }}</h2>
        @if ($user->hasPassword())
        <div><label class="label">Current password</label><input type="password" name="current_password" class="input" required autocomplete="current-password"></div>
        @else
        <p class="muted">{{ setting('google.customer_access', false) ? 'You sign in with Google. Set a password only if you also want to sign in with your email and password.' : 'Set a password so that you can sign in with your email and password.' }}</p>
        @endif
        <div><label class="label">New password</label><input type="password" name="password" class="input" required autocomplete="new-password"></div>
        <div><label class="label">Confirm new password</label><input type="password" name="password_confirmation" class="input" required autocomplete="new-password"></div>
        <button class="btn-primary">{{ $user->hasPassword() ? 'Update password' : 'Set password' }}</button>
    </form>
    @if (setting('google.customer_access', false))
    <div class="card space-y-3">
        <h2 class="h2">Google sign-in &amp; Business Profiles</h2>
        <p class="muted">{{ $user->google_id ? 'You can sign in with Google.' : 'Google sign-in is not linked to your login yet.' }}
            {{ $account->googleAccounts()->count() }} Google account(s) connected, {{ $account->googleLocations()->where('is_enabled', true)->count() }} Business Profile(s) shown in your reviews.</p>
        <a href="{{ route('google.locations.index') }}" class="btn-secondary">Manage Google accounts &amp; profiles</a>
    </div>
    @endif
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
        @if ($user->hasPassword())<input type="password" name="current_password" placeholder="Current password" class="input" required>@endif
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> I understand</label>
        <button class="btn-danger">Request deletion</button>
    </form>
</div>
@endsection
