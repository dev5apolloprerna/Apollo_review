@extends('layouts.auth', ['tone' => 'admin'])
@section('title', 'Set up two-factor authentication')
@section('content')
<h1 class="h1">Set up two-factor authentication</h1>
<p class="muted mt-2">Add this account to an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password…) using the key below, then enter the 6-digit code.</p>
<img src="{{ $qr }}" alt="Scan with your authenticator app" class="mx-auto mt-4 h-48 w-48">
<div class="mt-4 rounded-lg bg-slate-100 p-4">
    <div class="text-xs text-slate-500">Setup key</div>
    <div class="font-mono text-lg tracking-widest break-all">{{ trim(chunk_split($secret, 4, ' ')) }}</div>
    <div class="mt-2 text-xs text-slate-500 break-all">URI: {{ $uri }}</div>
</div>
<form method="POST" action="{{ route('admin.2fa.confirm') }}" class="mt-6 space-y-4">@csrf
    <div><label class="label">6-digit code</label><input name="code" inputmode="numeric" maxlength="6" required autofocus class="input text-center text-xl tracking-[.5em]" autocomplete="one-time-code"></div>
    <button class="btn w-full bg-slate-900 text-white">Confirm and continue</button>
</form>
@endsection
