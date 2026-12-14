@extends('layouts.base', ['noindex' => true])
@section('title', 'QR code not active')
@section('body')
<div class="grid min-h-screen place-items-center bg-slate-50 px-6">
    <div class="w-full max-w-md rounded-3xl bg-white p-8 text-center shadow-xl ring-1 ring-black/5">
        <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-slate-100 text-3xl" aria-hidden="true">🔒</div>
        <h1 class="mt-4 text-xl font-bold text-slate-900">This QR code is no longer active</h1>
        <p class="mt-2 text-sm text-slate-500">The business that used this QR code has removed it, so it is not collecting feedback any more. Thank you for wanting to share your experience.</p>
        <div class="mt-6 text-[11px] text-slate-400">Powered by <span class="font-semibold text-slate-500">Apollo Review</span></div>
    </div>
</div>
@endsection
