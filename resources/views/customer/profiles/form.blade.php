@extends('layouts.app')
@section('title', $profile->exists ? 'Edit profile' : 'New profile')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
<form method="POST" action="{{ $profile->exists ? route('profiles.update', $profile) : route('profiles.store') }}" enctype="multipart/form-data" class="card space-y-4 lg:col-span-2">@csrf @if ($profile->exists) @method('PUT') @endif
    <h1 class="h1">{{ $profile->exists ? $profile->name : 'New business profile' }}</h1>
    <div><label class="label">Business name</label><input name="name" required class="input" value="{{ old('name', $profile->name) }}"></div>
    <div><label class="label">Owner / main person name</label><input name="owner_name" class="input" value="{{ old('owner_name', $profile->owner_name) }}" placeholder="e.g. Dr. Prerna Parekh"><p class="help">Used in AI reviews, e.g. “thanks to Dr. Prerna and the team”.</p></div>
    <div><label class="label">QR link name</label>
        <div class="flex items-center rounded-lg ring-1 ring-slate-300 focus-within:ring-2"><span class="whitespace-nowrap pl-3 text-sm text-slate-400">{{ rtrim(url('/'), '/') }}/</span><input name="slug" class="input border-0 pl-1 shadow-none ring-0 focus:ring-0" value="{{ old('slug', $profile->slug) }}" placeholder="auto from business name" pattern="[a-z0-9]+(-[a-z0-9]+)*"></div>
        <p class="help">Lowercase letters, numbers and dashes, e.g. <code>smile-dental-clinic</code>. Your QR link is {{ url('/') }}/<em>this-name</em>/reviews/<em>QR-code-ID</em>. Already-printed QR codes keep working if you change it.</p></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Industry</label><select name="industry_id" class="input"><option value="">Other / custom</option>@foreach ($industries as $i)<option value="{{ $i->id }}" @selected(old('industry_id', $profile->industry_id) == $i->id)>{{ $i->name }}</option>@endforeach</select></div>
        <div><label class="label">Custom industry</label><input name="custom_industry" class="input" value="{{ old('custom_industry', $profile->custom_industry) }}"></div>
        <div><label class="label">Category</label><input name="category" class="input" value="{{ old('category', $profile->category) }}"></div>
        <div><label class="label">Preferred language</label><select name="preferred_language" class="input">@foreach (config('apollo.supported_languages') as $c => $n)<option value="{{ $c }}" @selected(old('preferred_language', $profile->preferred_language) === $c)>{{ $n }}</option>@endforeach</select></div>
    </div>
    <div><label class="label">Description</label><textarea name="description" rows="3" class="input">{{ old('description', $profile->description) }}</textarea></div>
    <div><label class="label">Logo</label>
        <div class="flex items-center gap-3">
            @if ($logo = $profile->logoUrl())<img src="{{ $logo }}" alt="Logo" class="h-14 w-14 rounded-full bg-white object-contain ring-1 ring-slate-200">@endif
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="text-sm">
        </div>
        @if ($profile->logo_path)<label class="mt-2 flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remove_logo" value="1" class="rounded"> Remove the current logo</label>@endif
        <p class="help">PNG, JPG or WebP, up to 2 MB. A square logo looks best on the review page.</p></div>
    <div><label class="label">Address</label><input name="address" class="input" value="{{ old('address', $profile->address) }}"></div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">City</label><input name="city" class="input" value="{{ old('city', $profile->city) }}"></div>
        <div><label class="label">State</label><input name="state" class="input" value="{{ old('state', $profile->state) }}"></div>
        <div><label class="label">Country</label><input name="country" class="input" value="{{ old('country', $profile->country) }}"></div>
        <div><label class="label">Website</label><input name="website" type="url" class="input" value="{{ old('website', $profile->website) }}"></div>
        <div><label class="label">Contact number</label><input name="contact_number" class="input" value="{{ old('contact_number', $profile->contact_number) }}"></div>
    </div>
    <div><label class="label">Google review URL</label><input name="google_review_url" class="input" value="{{ old('google_review_url', $profile->google_review_url) }}" placeholder="https://g.page/r/…/review"><p class="help">Changing this never requires reprinting your QR.</p></div>
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $profile->is_active ?? true)) class="rounded"> Active</label>
    <button class="btn-primary">Save</button>
</form>

@if ($profile->exists)
<div class="card">
    <h2 class="h2">Products & services</h2>
    <ul class="mt-4 space-y-2" data-sortable="{{ route('profiles.items.reorder', $profile) }}">
        @foreach ($profile->productsServices->sortBy('sort_order') as $item)
            <li data-id="{{ $item->id }}" class="rounded-lg p-2 ring-1 ring-slate-200" x-data="{ edit: false }">
                <div class="flex items-center gap-2" x-show="!edit">
                    <span data-handle class="cursor-move text-slate-400" title="Drag to reorder">⋮⋮</span>
                    <span class="flex-1 text-sm {{ $item->is_active ? '' : 'text-slate-400 line-through' }}">{{ $item->name }} <span class="text-xs text-slate-400">{{ $item->type }}</span></span>
                    <button @click="edit = true" class="text-xs text-brand-700">Edit</button>
                    <form method="POST" action="{{ route('profiles.items.destroy', [$profile, $item]) }}" data-confirm="Remove this item?">@csrf @method('DELETE')<button class="text-xs text-rose-600">Remove</button></form>
                </div>
                <form x-show="edit" x-cloak method="POST" action="{{ route('profiles.items.update', [$profile, $item]) }}" class="space-y-2">@csrf @method('PUT')
                    <input name="name" value="{{ $item->name }}" class="input">
                    <select name="type" class="input"><option value="service" @selected($item->type === 'service')>Service</option><option value="product" @selected($item->type === 'product')>Product</option></select>
                    <label class="flex items-center gap-2 text-xs"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($item->is_active)> Active</label>
                    <button class="btn-primary btn-sm">Save</button>
                </form>
            </li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('profiles.items.store', $profile) }}" class="mt-4 space-y-2">@csrf
        <input name="name" required placeholder="New product or service" class="input">
        <select name="type" class="input"><option value="service">Service</option><option value="product">Product</option></select>
        <button class="btn-secondary btn-sm">+ Add</button>
    </form>
</div>
@endif
</div>
@endsection
