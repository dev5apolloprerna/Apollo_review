@extends('layouts.auth', ['tone' => 'admin'])
@section('title', 'Two-factor authentication')
@section('content')
<h1 class="h1">Enter your authentication code</h1>
<form method="POST" action="{{ route('admin.2fa.verify') }}" class="mt-6 space-y-4">@csrf
    <input name="code" inputmode="numeric" maxlength="6" required autofocus class="input text-center text-xl tracking-[.5em]" autocomplete="one-time-code">
    <button class="btn w-full bg-slate-900 text-white">Verify</button>
</form>
<form method="POST" action="{{ route('admin.logout') }}" class="mt-4 text-center">@csrf<button class="text-sm text-slate-500 underline">Cancel and log out</button></form>
@endsection
