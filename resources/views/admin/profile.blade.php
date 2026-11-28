@extends('layouts.admin')
@section('title', 'My Profile')
@section('content')
<h1 class="h1 mb-1">My profile</h1>
<p class="muted mb-6">Role: {{ $admin->role?->label ?? '—' }} · Two-factor: {{ $admin->two_factor_confirmed_at ? 'enabled' : 'not set up' }} · Last login: {{ $admin->last_login_at?->format('d M Y H:i') ?? '—' }}</p>

<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('admin.profile.update') }}" class="card space-y-4">@csrf @method('PUT')
        <h2 class="h2">Profile details</h2>
        <div><label class="label" for="name">Name</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $admin->name) }}" class="input"></div>
        <div><label class="label" for="email">Login email</label><input id="email" name="email" type="email" required value="{{ old('email', $admin->email) }}" class="input" autocomplete="username"></div>
        <div><label class="label" for="cp1">Current password <span class="text-xs font-normal text-slate-400">(only needed if you change your email)</span></label>
            <input id="cp1" name="current_password" type="password" class="input" autocomplete="current-password"></div>
        <button class="btn-primary">Save profile</button>
    </form>

    <form method="POST" action="{{ route('admin.profile.password') }}" class="card space-y-4" x-data="{ show: false }">@csrf @method('PUT')
        <h2 class="h2">Change password</h2>
        <div><label class="label" for="cp2">Current password</label><input id="cp2" name="current_password" :type="show ? 'text' : 'password'" required class="input" autocomplete="current-password"></div>
        <div><label class="label" for="np">New password</label><input id="np" name="password" :type="show ? 'text' : 'password'" required class="input" autocomplete="new-password">
            <p class="help">At least 12 characters with upper- and lower-case letters, a number and a symbol.</p></div>
        <div><label class="label" for="np2">Confirm new password</label><input id="np2" name="password_confirmation" :type="show ? 'text' : 'password'" required class="input" autocomplete="new-password"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="show" class="rounded"> Show passwords</label>
        <button class="btn-primary">Change password</button>
    </form>
</div>
@endsection
