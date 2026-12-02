{{-- One-time display of an auto-generated customer password (session flash; never stored in plain text). --}}
@if ($login = session('new_login'))
@php
    $msg = "Hello {$login['name']},\nYour Apollo Review account for {$login['business']} is ready.\n\nLogin: {$login['login_url']}\nEmail: {$login['email']}\nTemporary password: {$login['password']}\n\nYou will be asked to set your own password the first time you sign in.";
    $wa = 'https://wa.me/91'.preg_replace('/\D/', '', (string) $login['mobile']).'?text='.rawurlencode($msg);
@endphp
<div class="mt-4 rounded-xl bg-emerald-50 p-4 ring-1 ring-emerald-200" x-data="{ copied: false }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-semibold text-emerald-900">🔑 Customer login — {{ $login['business'] }}</h2>
            <p class="text-xs text-emerald-800">Shown only once. {{ $login['emailed'] ? 'It was also emailed to the customer.' : 'The email could not be sent — share it now.' }} The customer must set their own password on first login.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn-secondary btn-sm" @click="navigator.clipboard.writeText($refs.msg.value).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" x-text="copied ? 'Copied ✓' : 'Copy login'"></button>
            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm bg-emerald-700 text-white">Share on WhatsApp</a>
        </div>
    </div>
    <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-3">
        <div><dt class="text-xs text-slate-500">Login page</dt><dd class="break-all">{{ $login['login_url'] }}</dd></div>
        <div><dt class="text-xs text-slate-500">Email</dt><dd class="break-all">{{ $login['email'] }}</dd></div>
        <div><dt class="text-xs text-slate-500">Temporary password</dt><dd class="select-all font-mono text-base font-semibold tracking-wide">{{ $login['password'] }}</dd></div>
    </dl>
    <textarea x-ref="msg" class="sr-only" readonly>{{ $msg }}</textarea>
</div>
@endif
