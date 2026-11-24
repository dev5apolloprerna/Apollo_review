@extends('layouts.admin')
@section('title', $label)
@section('content')
<form method="POST" action="{{ route('admin.pages.update', $key) }}" class="card max-w-4xl space-y-3">@csrf @method('PUT')
    <h1 class="h1">{{ $label }}</h1>
    <div class="grid gap-3 md:grid-cols-3"><input name="title" value="{{ $page->title }}" placeholder="Page title" class="input"><input name="seo_title" value="{{ $page->seo_title }}" placeholder="SEO title" class="input"><input name="meta_description" value="{{ $page->meta_description }}" placeholder="Meta description" class="input"></div>
    <label class="label">Structured content (JSON)</label>
    <textarea name="content" rows="24" class="input font-mono text-xs">{{ json_encode($page->content ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</textarea>
    <p class="help">Keys ending in <code>_html</code> accept sanitised HTML; all other text is stored as plain text. Do not add fabricated customer counts, testimonials or achievements.</p>
    <button class="btn-primary">Save</button>
</form>
@endsection
