@extends('layouts.admin')
@section('title', $policy->title)
@section('content')
<h1 class="h1">{{ $policy->title }}</h1>
<div class="mt-4 grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.policies.publish', $policy) }}" class="card space-y-3 lg:col-span-2">@csrf
        <h2 class="h2">Publish a new version</h2>
        @if ($draft)
            <p class="rounded bg-amber-50 p-3 text-xs text-amber-900">The ready draft is loaded below and is not live yet. Read it, change what you need, then publish. Words like <code>&#123;&#123;company&#125;&#125;</code> are filled in automatically on the website from <a class="underline" href="{{ route('admin.pages.edit', 'site') }}">Site identity &amp; footer</a> and System Settings, so the policy stays correct when those change.</p>
        @elseif ($hasDraft)
            <p><a href="{{ route('admin.policies.edit', ['policy' => $policy, 'draft' => 1]) }}" class="btn-secondary btn-sm">Load ready draft</a></p>
        @endif
        <textarea name="content" rows="20" class="input font-mono text-xs">{{ old('content', $draft ?? $policy->currentVersion?->content) }}</textarea>
        @if ($draft)
            <details class="rounded-lg ring-1 ring-slate-200"><summary class="cursor-pointer p-3 text-sm font-medium">Read it as it will look on the website</summary><div class="prose prose-slate max-w-none p-4">{!! \App\Support\PolicyContent::render(clean($draft)) !!}</div></details>
        @endif
        <p class="help">HTML is sanitised on save. Each save creates an immutable version; past acceptances keep pointing at the version the user accepted.</p>
        <div class="flex flex-wrap items-center gap-4"><div><label class="label">Effective date</label><input type="date" name="effective_date" required value="{{ now()->toDateString() }}" class="input"></div>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="requires_reacceptance" value="0"><input type="checkbox" name="requires_reacceptance" value="1"> Significant change — require renewed acceptance</label></div>
        <button class="btn-primary">Publish version</button>
    </form>
    <div class="space-y-6">
        <form method="POST" action="{{ route('admin.policies.update', $policy) }}" class="card space-y-2">@csrf @method('PUT')
            <h2 class="h2">Settings</h2>
            <input name="title" value="{{ $policy->title }}" class="input">
            @foreach (['is_published' => 'Published', 'show_in_footer' => 'Show in footer', 'require_customer_signup' => 'Require at customer signup', 'require_reseller_signup' => 'Require at reseller signup', 'require_checkout' => 'Require at checkout'] as $f => $l)
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="{{ $f }}" value="0"><input type="checkbox" name="{{ $f }}" value="1" @checked($policy->$f)> {{ $l }}</label>
            @endforeach
            <input name="seo_title" value="{{ $policy->seo_title }}" placeholder="SEO title" class="input"><input name="meta_description" value="{{ $policy->meta_description }}" placeholder="Meta description" class="input">
            <input type="number" name="sort_order" value="{{ $policy->sort_order }}" class="input">
            <button class="btn-secondary btn-sm">Save settings</button>
        </form>
        <div class="card"><h2 class="h2">Dynamic details</h2><p class="help">Use these in the text; the website shows the current value.</p>
            <dl class="mt-2 space-y-1 text-xs">@foreach (\App\Support\PolicyContent::HELP as $token => $meaning)<div><dt class="inline font-mono font-semibold">{{ $token }}</dt> <dd class="inline text-slate-500">{{ $meaning }}</dd></div>@endforeach</dl></div>
        <div class="card"><h2 class="h2">Version history</h2><ul class="mt-2 text-sm">@foreach ($policy->versions->sortByDesc('version') as $v)<li>v{{ $v->version }} · effective {{ $v->effective_date->format('d M Y') }} · {{ $v->created_at->format('d M Y') }}{{ $v->requires_reacceptance ? ' · re-acceptance' : '' }}</li>@endforeach</ul></div>
    </div>
</div>
@endsection
