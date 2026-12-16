@extends('layouts.admin')
@section('title', 'WhatsApp Templates')
@section('content')
@php $canApprove = auth('admin')->user()->hasPermission('settings.manage'); @endphp
<h1 class="h1">WhatsApp templates</h1>
<p class="muted mt-1 max-w-3xl">Messages businesses send to their clients with the review link. Only approved messages can be sent, and editing the text removes the approval.</p>
<div class="mt-6 space-y-6">
    @forelse ($templates as $t)
        <section class="card">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><h2 class="h2">{{ $t->name }} · {{ $languages[$t->language] ?? $t->language }}</h2>
                    <p class="text-xs text-slate-500">@if ($t->isApproved())Approved {{ $t->approved_at->format('d M Y, h:i A') }}@if ($t->approver) by {{ $t->approver->name }}@endif @else Waiting for approval @endif</p></div>
                <div class="flex items-center gap-2">{{ badge($t->status) }}
                    @if ($canApprove)
                        @if ($t->isApproved())
                            <form method="POST" action="{{ route('admin.whatsapp.withdraw', $t) }}">@csrf<button class="btn-secondary btn-sm">Withdraw approval</button></form>
                        @else
                            <form method="POST" action="{{ route('admin.whatsapp.approve', $t) }}">@csrf<input type="hidden" name="body_hash" value="{{ sha1($t->body) }}"><button class="btn btn-sm bg-emerald-700 text-white">Approve</button></form>
                        @endif
                    @endif
                </div>
            </div>
            <div class="mt-4 grid gap-6 lg:grid-cols-2">
                <div><div class="label">What the client receives</div>
                    <div class="whitespace-pre-line break-words rounded-xl bg-emerald-50 p-4 text-sm text-slate-800 ring-1 ring-emerald-200">{{ $t->sample }}</div></div>
                <div>
                    <form method="POST" action="{{ route('admin.whatsapp.update', $t) }}" class="space-y-3">@csrf @method('PUT')
                        @include('admin.whatsapp._fields', ['t' => $t])
                        <button class="btn-secondary btn-sm">Save changes</button>
                    </form>
                    <form method="POST" action="{{ route('admin.whatsapp.destroy', $t) }}" class="mt-3" data-confirm="Delete this template?">@csrf @method('DELETE')<button class="text-sm text-rose-700 hover:underline">Delete template</button></form>
                </div>
            </div>
        </section>
    @empty
        <p class="muted">No templates yet. Add one below.</p>
    @endforelse

    <form method="POST" action="{{ route('admin.whatsapp.store') }}" class="card max-w-2xl space-y-3">@csrf
        <h2 class="h2">New template</h2>
        @include('admin.whatsapp._fields', ['t' => null])
        <button class="btn-primary">Save template</button>
    </form>
</div>
@endsection
