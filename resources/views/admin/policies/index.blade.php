@extends('layouts.admin')
@section('title', 'Website CMS & Policies')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card">
        <h2 class="h2">Website pages</h2>
        <ul class="mt-3 space-y-1 text-sm">@foreach ($pages as $k => $l)<li><a href="{{ route('admin.pages.edit', $k) }}" class="text-brand-700">{{ $l }}</a></li>@endforeach</ul>
        <p class="help mt-3">Industries, blog, FAQs and testimonials have their own pages under Catalogue/Content.</p>
    </div>
    <div class="lg:col-span-2">
        <div class="mb-3 flex justify-between"><h2 class="h2">Policies</h2><a href="{{ route('admin.resources.create', 'policy_pages') }}" class="btn-secondary btn-sm">+ New policy page</a></div>
        <p class="mb-3 rounded bg-amber-50 p-3 text-xs text-amber-900">Seeded policies are templates that require legal approval. They are not claimed to be compliant as-is.</p>
        @include('shared.table', ['rows' => $policies, 'columns' => [
            'Title' => fn ($p) => $p->title, 'Version' => fn ($p) => $p->currentVersion ? 'v'.$p->currentVersion->version : '—', 'Effective' => fn ($p) => $p->currentVersion?->effective_date?->format('d M Y'),
            'Published' => fn ($p) => $p->is_published ? 'Yes' : 'No', 'Acceptance' => fn ($p) => collect(['Signup' => $p->require_customer_signup, 'Reseller' => $p->require_reseller_signup, 'Checkout' => $p->require_checkout])->filter()->keys()->implode(', ') ?: '—',
        ], 'link' => fn ($p) => route('admin.policies.edit', $p)])
    </div>
</div>
@endsection
