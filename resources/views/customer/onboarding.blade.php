@extends('layouts.app')
@section('title', ($mode ?? 'onboarding') === 'business' ? 'Add a business' : 'Set up your business')

@push('head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    .mr-onboard {
        --plum: #682D43;
        --plum-deep: #4A1D2F;
        --plum-soft: #7E3A55;
        --champ: #F3E8DC;
        --rose: #C58C91;
        color: var(--plum-deep);
        border-radius: 22px;
        font-family: 'Hanken Grotesk', sans-serif;
        background: radial-gradient(ellipse at 100% 0%, rgba(197,140,145,.22), transparent 40%), var(--champ);
    }
    .mr-onboard *, .mr-onboard *::before, .mr-onboard *::after { box-sizing: border-box; }
    .mr-ob-header { border-bottom: 1px solid rgba(104,45,67,.13); background: rgba(255,253,252,.48); }
    .mr-ob-header-inner { max-width: 1160px; margin: auto; padding: 14px 28px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .mr-ob-logo { display: block; width: 158px; height: auto; }
    .mr-ob-logout { display: inline-flex; align-items: center; gap: 8px; color: var(--plum) !important; font: inherit; font-size: 13px; font-weight: 700; background: transparent; border: 1px solid rgba(104,45,67,.2); border-radius: 9px; padding: 9px 14px; cursor: pointer; }
    .mr-ob-logout:hover { background: rgba(104,45,67,.07); }
    .mr-ob-shell { width: 100%; max-width: 980px; margin: auto; padding: 28px 24px 32px; }
    .mr-ob-intro { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
    .mr-ob-kicker { color: var(--plum-soft); font-size: 10px; font-weight: 800; letter-spacing: 1.8px; text-transform: uppercase; }
    .mr-ob-heading { font: 500 clamp(27px,3vw,36px)/1.2 'Fraunces', Georgia, serif; letter-spacing: -.8px; margin: 6px 0 0; color: var(--plum-deep); }
    .mr-ob-heading em { color: var(--plum-soft); font-weight: 400; }
    .mr-ob-count { white-space: nowrap; color: var(--plum); font-size: 12px; font-weight: 700; background: #FFFDFC; border: 1px solid rgba(104,45,67,.12); border-radius: 30px; padding: 7px 13px; }
    .mr-ob-steps { display: grid; grid-template-columns: repeat(6,minmax(0,1fr)); margin: 0 0 24px; padding: 18px 12px; list-style: none; background: rgba(255,253,252,.65); border: 1px solid rgba(104,45,67,.12); border-radius: 15px; }
    .mr-ob-step { position: relative; text-align: center; min-width: 0; }
    .mr-ob-step:not(:last-child)::after { content: ''; position: absolute; top: 18px; left: calc(50% + 23px); width: calc(100% - 46px); height: 2px; background: #E5D2CF; }
    .mr-ob-step.is-complete::after { background: var(--rose); }
    .mr-ob-step-number { position: relative; z-index: 1; width: 36px; height: 36px; display: grid; place-items: center; margin: 0 auto 8px; border: 1px solid #E5D2CF; border-radius: 50%; background: #F7EFE7; color: #78636B; font-size: 13px; font-weight: 700; }
    .mr-ob-step.is-complete .mr-ob-step-number { background: #EAD4D5; border-color: var(--rose); color: var(--plum); }
    .mr-ob-step.is-current .mr-ob-step-number { background: var(--plum); border-color: var(--plum); color: white; box-shadow: 0 0 0 4px rgba(104,45,67,.10); }
    .mr-ob-step-label { display: block; padding: 0 3px; font-size: 11px; line-height: 1.4; color: #78636B; }
    .mr-ob-step.is-current .mr-ob-step-label { color: var(--plum); font-weight: 800; }
    .mr-ob-card { background: #FFFDFC; border: 1px solid #E4D3CC; border-radius: 20px; padding: clamp(20px,3vw,32px); box-shadow: 0 12px 35px rgba(74,29,47,.06); }
    .mr-onboard .mr-ob-card .h1 { font: 500 clamp(25px,3vw,34px)/1.2 'Fraunces', Georgia, serif; letter-spacing: -.6px; color: var(--plum-deep); margin: 0 0 8px; }
    .mr-onboard .mr-ob-card .muted { color: #78636B; font-size: 14px; line-height: 1.6; }
    .mr-onboard .mr-ob-card .label { display: block; color: var(--plum-deep); font-weight: 700; font-size: 13px; margin-bottom: 7px; }
    .mr-onboard .mr-ob-card .input { width: 100%; min-width: 0; min-height: 44px; padding: 10px 13px !important; background-color: #FFFDFC !important; color: var(--plum-deep) !important; border: 1px solid #DCCAC5 !important; border-radius: 10px !important; font: 500 14px/1.5 'Hanken Grotesk', sans-serif !important; box-shadow: none !important; }
    .mr-onboard .mr-ob-card select.input { padding-right: 32px !important; }
    .mr-onboard .mr-ob-card .input:focus { border-color: var(--plum) !important; outline: none !important; box-shadow: 0 0 0 3px rgba(104,45,67,.1) !important; }
    .mr-onboard .mr-ob-card textarea.input { resize: vertical; }
    .mr-onboard .mr-ob-card input[type=file] { max-width: 100%; color: var(--plum-deep); }
    .mr-onboard .mr-ob-card input[type=file]::file-selector-button { background: var(--champ); border: 1px solid #DCCAC5; border-radius: 8px; padding: 8px 12px; color: var(--plum); margin-right: 10px; cursor: pointer; }
    .mr-onboard .btn-primary, .mr-onboard .btn-secondary { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 42px; padding: 9px 16px !important; border-radius: 10px !important; font: 700 13px/1.4 'Hanken Grotesk', sans-serif; text-decoration: none; white-space: normal; cursor: pointer; transition: background .2s, border-color .2s; }
    .mr-onboard .btn-primary { background: var(--plum) !important; border: 1px solid var(--plum) !important; color: white !important; }
    .mr-onboard .btn-primary:hover:not(:disabled) { background: var(--plum-deep) !important; }
    .mr-onboard .btn-primary:disabled { opacity: .45; cursor: not-allowed; }
    .mr-onboard .btn-secondary { background: #FFFDFC !important; border: 1px solid #DCCAC5 !important; color: var(--plum) !important; }
    .mr-onboard .btn-secondary:hover { background: var(--champ) !important; border-color: var(--rose) !important; }
    .mr-onboard .btn-sm { min-height: 40px; }
    .mr-onboard .text-brand-700 { color: var(--plum) !important; }
    .mr-onboard a:focus-visible, .mr-onboard button:focus-visible { outline: 2px solid var(--plum-soft); outline-offset: 3px; }
    .mr-ob-section { margin-top: 8px; padding: 18px; border: 1px solid #EADDD7; border-radius: 16px; background: #FFFDFC; }
    .mr-ob-section-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
    .mr-ob-section-title { margin: 0 0 2px; font-size: 16px; font-weight: 800; color: var(--plum-deep); }
    .mr-ob-section-count { flex-shrink: 0; padding: 4px 10px; border-radius: 999px; background: #F3E8DC; color: var(--plum); font-size: 12px; font-weight: 700; }
    .mr-ob-empty { margin: 4px 0 8px; padding: 12px; border-radius: 12px; background: #FFF7E8; color: #7A5212; font-size: 13px; }
    .mr-ob-item { display: grid; grid-template-columns: minmax(0,1fr) 122px 42px 42px; gap: 8px; align-items: center; padding: 8px; margin-bottom: 8px; border: 1px solid #EADDD7; border-radius: 12px; background: #FAF5F0; }
    .mr-onboard .mr-ob-item .btn-secondary { width: 42px; height: 44px; padding: 0 !important; font-size: 18px; }
    .mr-ob-item .mr-ob-remove:hover { color: #9E2444 !important; background: #F8E4E6 !important; }
    .mr-onboard .mr-ob-add { border-style: dashed !important; background: #FAF5F0 !important; }
    .mr-ob-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 10px; padding-top: 20px; margin-top: 20px; border-top: 1px solid #EADDD7; }
    .mr-ob-actions .btn-primary { margin-left: auto; }
    .mr-ob-note { background: #F7EFE7; border: 1px solid #E5D2CF; border-radius: 12px; padding: 16px; color: var(--plum-deep); font-size: 13px; line-height: 1.7; }
    .mr-ob-question { background: #FAF5F0; border: 1px solid #EADDD7; border-radius: 12px; padding: 14px; overflow-wrap: anywhere; }
    .mr-ob-question .font-medium { color: var(--plum-deep); }
    .mr-ob-footer { margin-top: 22px; text-align: center; color: #78636B; font-size: 11px; }
    @media(max-width: 600px) {
        .mr-ob-header-inner { padding: 12px 16px; }
        .mr-ob-logo { width: 125px; }
        .mr-ob-shell { padding: 20px 14px 24px; }
        .mr-ob-intro { align-items: center; }
        .mr-ob-heading { font-size: 25px; }
        .mr-ob-steps { padding: 14px 5px; }
        .mr-ob-step-number { width: 30px; height: 30px; }
        .mr-ob-step:not(:last-child)::after { top: 15px; left: calc(50% + 19px); width: calc(100% - 38px); }
        .mr-ob-step-label { font-size: 9px; overflow-wrap: anywhere; }
        .mr-ob-card { padding: 18px 14px; }
        .mr-ob-item { grid-template-columns: minmax(0,1fr) 42px 42px; }
        .mr-ob-item input.input { grid-column: 1 / -1; }
        .mr-onboard .mr-ob-card .input { font-size: 16px !important; }
        .mr-ob-actions .btn-primary { flex: 1; }
        .mr-onboard .mr-ob-template { flex-wrap: wrap; width: 100%; }
    }
    @media(prefers-reduced-motion: reduce) { .mr-onboard * { transition: none !important; } }
    /* ---- question steps & sign-up prefill ---- */
    .mr-ob-prefilled { display: flex; gap: 10px; align-items: flex-start; background: #F3F7F1; border: 1px solid #D6E4CF; color: #2F4A25; border-radius: 12px; padding: 12px 14px; font-size: 13px; line-height: 1.55; }
    .mr-ob-choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-top: 18px; }
    .mr-ob-choice { display: flex; flex-direction: column; gap: 10px; border: 1px solid #EADDD7; background: #FAF5F0; border-radius: 14px; padding: 16px; }
    .mr-ob-choice h3 { margin: 0; font-size: 15px; font-weight: 800; color: var(--plum-deep); }
    .mr-ob-choice p { margin: 0; font-size: 12.5px; line-height: 1.55; color: #78636B; }
    .mr-ob-choice form { margin-top: auto; display: grid; gap: 8px; }
    .mr-ob-template-note { display: flex; gap: 8px; align-items: flex-start; margin-top: 8px; padding: 10px 12px; border-radius: 10px; background: #FFF7E8; border: 1px solid #F1DDB4; color: #7A5212; font-size: 12.5px; line-height: 1.5; }
    .mr-ob-qlist { list-style: none; margin: 16px 0 0; padding: 0; display: grid; gap: 10px; }
    .mr-ob-qhead { display: flex; gap: 12px; align-items: flex-start; }
    .mr-ob-qnum { flex: 0 0 28px; height: 28px; display: grid; place-items: center; border-radius: 50%; background: #EAD4D5; color: var(--plum); font-size: 12px; font-weight: 800; }
    .mr-ob-qbody { min-width: 0; flex: 1; }
    .mr-ob-qtitle { font-weight: 700; color: var(--plum-deep); font-size: 14px; line-height: 1.45; }
    .mr-ob-qmeta { margin-top: 3px; font-size: 12px; color: #78636B; }
    .mr-ob-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .mr-ob-chip { font-size: 11.5px; padding: 3px 9px; border-radius: 30px; background: #fff; border: 1px solid #E5D2CF; color: var(--plum-deep); }
    .mr-ob-tag { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 30px; margin-left: 4px; }
    .mr-ob-tag.good { background: #E3F4E6; color: #1E6B33; } .mr-ob-tag.average { background: #FFF1D6; color: #8A5A00; } .mr-ob-tag.poor { background: #FBE3E6; color: #9E2444; } .mr-ob-tag.all { background: #ECE6F3; color: #4A2D6B; }
    .mr-ob-qactions { display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end; }
    .mr-ob-icon-btn { min-width: 36px; height: 34px; padding: 0 10px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; border: 1px solid #DCCAC5; background: #FFFDFC; color: var(--plum); font: 700 12px/1 'Hanken Grotesk', sans-serif; cursor: pointer; }
    .mr-ob-icon-btn:hover { background: var(--champ); }
    .mr-ob-icon-btn.danger { color: #9E2444; } .mr-ob-icon-btn.danger:hover { background: #F8E4E6; }
    .mr-ob-icon-btn:disabled { opacity: .35; cursor: not-allowed; }
    .mr-ob-edit { margin-top: 12px; padding-top: 12px; border-top: 1px dashed #E5D2CF; }
    .mr-ob-coverage { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-top: 16px; padding: 12px 14px; border-radius: 12px; border: 1px solid #EADDD7; background: #FFFDFC; font-size: 12.5px; }
    .mr-ob-coverage.warn { background: #FFF7E8; border-color: #F1DDB4; color: #7A5212; }
    .mr-ob-add-card { margin-top: 18px; border: 1px dashed #D8BFC0; border-radius: 14px; padding: 16px; background: #FFFDFC; }
    .mr-ob-add-card h3 { margin: 0; font-size: 15px; font-weight: 800; color: var(--plum-deep); }
    .mr-ob-card fieldset { border: 1px solid #EADDD7; border-radius: 10px; padding: 10px 12px; }
    .mr-ob-card .help { font-size: 12px; color: #78636B; line-height: 1.5; }
    @media(max-width: 600px) {
        .mr-ob-qhead { flex-wrap: wrap; }
        .mr-ob-qactions { width: 100%; justify-content: flex-start; padding-left: 40px; }
    }
</style>
@endpush

@section('content')
@php
    $isNew = $mode === 'business';
    $val = fn ($field, $default = null) => old($field, $profile?->{$field} ?? ($prefill[$field] ?? $default));
    $bucketTag = function ($q) {
        $for = (array) ($q->show_for ?? []);
        if (\App\Support\RatingFlow::isRatingType($q->type)) return '<span class="mr-ob-tag all">Overall rating</span>';
        if (! $for) return '<span class="mr-ob-tag all">Asked to everyone</span>';
        return collect($for)->map(fn ($b) => '<span class="mr-ob-tag '.e($b).'">'.e(\App\Support\RatingFlow::describe($b)).'</span>')->implode('');
    };
@endphp
{{-- Shown inside the normal business panel (same side menu as every other page), with the step-by-step progress on top. --}}
<div class="mr-onboard">
    <div class="mr-ob-shell">
        <div class="mr-ob-intro">
            <div>
                <div class="mr-ob-kicker">&#10022; {{ $isNew ? 'Add a business' : 'Your business journey' }}</div>
                @if ($isNew)
                    <h2 class="mr-ob-heading">{{ $profile ? $profile->name : 'Set up a' }} <em>{{ $profile ? '' : 'new business.' }}</em></h2>
                @else
                    <h2 class="mr-ob-heading">Let's get you <em>started.</em></h2>
                @endif
            </div>
            <span class="mr-ob-count">Step {{ $displayNumber($step) }} of {{ count($steps) }}</span>
        </div>
        <ol class="mr-ob-steps" aria-label="Business setup progress">
            @foreach ($steps as $n => [$label])
                <li class="mr-ob-step {{ $n < $step ? 'is-complete' : ($n === $step ? 'is-current' : '') }}" @if ($n === $step) aria-current="step" @endif>
                    @if ($n <= $maxStep && $n !== $step && ($profile || $n === 1))<a href="{{ $stepUrl($n) }}" style="text-decoration:none;color:inherit">@endif
                    <span class="mr-ob-step-number">
                        @if ($n < $step)
                            <span aria-label="Completed">&#10003;</span>
                        @else
                            {{ $displayNumber($n) }}
                        @endif
                    </span>
                    <span class="mr-ob-step-label">{{ $label }}</span>
                    @if ($n <= $maxStep && $n !== $step && ($profile || $n === 1))</a>@endif
                </li>
            @endforeach
        </ol>
        <div class="mr-ob-card">
    @if ($step === 1)
        <h1 class="h1">Tell us about your business</h1>
        @if (! $profile && ($prefill['name'] || $prefill['contact_number']))
            <div class="mr-ob-prefilled mt-3"><span aria-hidden="true">&#10003;</span><span>We have filled in the details you already gave us{{ $prefill['email'] ? ' ('.$prefill['email'].')' : '' }}. Check them and complete the rest.</span></div>
        @endif
        @php
            // Products & services are part of this step: the saved list, else the usual ones of the chosen industry.
            $industryDefaults = $industries->mapWithKeys(fn ($i) => [$i->id => collect((array) $i->default_services)->map(fn ($n) => ['id' => null, 'name' => $n, 'type' => 'service'])
                ->merge(collect((array) $i->default_products)->map(fn ($n) => ['id' => null, 'name' => $n, 'type' => 'product']))->values()]);
            $isCustom = ! $val('industry_id') && old('custom_industry', $profile?->custom_industry);
            $startIndustry = $val('industry_id') ?: ($isCustom ? null : $industries->first()?->id);
            $savedItems = $profile ? $profile->productsServices()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'type'])->toArray() : [];
            $startItems = old('items') ? array_values(old('items')) : ($savedItems ?: ($startIndustry ? ($industryDefaults[$startIndustry] ?? []) : []));
        @endphp
        <form method="POST" action="{{ $storeUrl(1) }}" enctype="multipart/form-data" class="mt-6 space-y-4"
              x-data="{ custom: {{ $isCustom ? 'true' : 'false' }}, items: @js($startItems), touched: {{ ($savedItems || old('items')) ? 'true' : 'false' }}, defaults: @js($industryDefaults),
                        pickIndustry(id) { this.custom = id === ''; if (! this.touched) this.items = JSON.parse(JSON.stringify(this.defaults[id] || [])); } }">@csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Business name</label><input name="name" required class="input" value="{{ $val('name') }}" placeholder="e.g. Smile Dental Clinic"></div>
                <div><label class="label">Owner / main person name</label><input name="owner_name" class="input" value="{{ $val('owner_name') }}" placeholder="e.g. Dr. Prerna Parekh"><p class="help mt-1">Customers' reviews can thank this person by name.</p></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Industry</label>
                    <select name="industry_id" class="input" @change="pickIndustry($event.target.value)">
                        @foreach ($industries as $i)<option value="{{ $i->id }}" @selected($val('industry_id') == $i->id)>{{ $i->icon }} {{ $i->name }}</option>@endforeach
                        <option value="" @selected(! $val('industry_id') && old('custom_industry', $profile?->custom_industry))>Other (type your own)</option>
                    </select></div>
                <div x-show="custom" x-cloak><label class="label">Your industry</label><input name="custom_industry" class="input" value="{{ old('custom_industry', $profile?->custom_industry) }}"></div>
                <div><label class="label">Business category</label><input name="category" class="input" value="{{ old('category', $profile?->category) }}" placeholder="e.g. Multi-speciality dental clinic"><p class="help mt-1">Used to suggest questions that fit your business.</p></div>
            </div>
            <div><label class="label">Logo</label>
                <div style="display:flex;align-items:center;gap:12px">
                    @if ($profile && ($logo = $profile->logoUrl()))<img src="{{ $logo }}" alt="Logo" style="width:52px;height:52px;border-radius:50%;object-fit:contain;background:#fff;border:1px solid #E5D2CF">@endif
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="text-sm">
                </div></div>
            {{-- Description, Address, City, State, Country, PIN code and Website are not asked here. City, State and Country come
                 from the signup page; values already saved are kept. Preferred language is English (read-only) for now. --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Contact number</label><input name="contact_number" class="input" value="{{ $val('contact_number') }}"></div>
                <div><label class="label">Preferred language</label><input type="hidden" name="preferred_language" value="en"><input class="input" value="English" readonly aria-readonly="true" tabindex="-1" style="background:#F4EEEB;color:#6B5560;cursor:not-allowed"><p class="help mt-1">Review pages are in English for now.</p></div>
            </div>

            {{-- Products & services (was step 2): customers pick the one they experienced. --}}
            <div class="mr-ob-section" @input="touched = true">
                <div class="mr-ob-section-head">
                    <div><h2 class="mr-ob-section-title">Products &amp; services</h2>
                        <p class="muted">Customers pick the one they experienced, so their review mentions what actually happened. We added the usual ones for your industry — edit, remove or add your own.</p></div>
                    <span class="mr-ob-section-count" x-text="items.length + (items.length === 1 ? ' item' : ' items')"></span>
                </div>
                @error('items')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                <template x-for="(it, i) in items" :key="i">
                    <div class="mr-ob-item">
                        <input type="hidden" :name="`items[${i}][id]`" :value="it.id">
                        <input :name="`items[${i}][name]`" x-model="it.name" required maxlength="120" class="input" placeholder="e.g. Teeth cleaning">
                        <select :name="`items[${i}][type]`" x-model="it.type" class="input"><option value="service">Service</option><option value="product">Product</option></select>
                        <button type="button" @click="touched = true; i > 0 && ([items[i-1], items[i]] = [items[i], items[i-1]])" class="btn-secondary btn-sm" aria-label="Move up">&#8593;</button>
                        <button type="button" @click="touched = true; items.splice(i, 1)" class="btn-secondary btn-sm mr-ob-remove" aria-label="Remove">&#10005;</button>
                    </div>
                </template>
                <p x-show="! items.length" x-cloak class="mr-ob-empty">No products or services yet. Add at least one.</p>
                <button type="button" @click="touched = true; items.push({ id: null, name: '', type: 'service' })" class="btn-secondary btn-sm mr-ob-add mt-2">+ Add product or service</button>
            </div>

            <div class="mr-ob-actions">
                @if ($isNew)<a href="{{ route('profiles.index') }}" class="btn-secondary">Cancel</a>@endif
                <button class="btn-primary">Save &amp; continue &#8594;</button>
            </div>
        </form>

    @elseif ($step === 2)
        <h1 class="h1">Products & services</h1>
        <p class="muted mt-1">Customers pick the one they experienced, so their review mentions what actually happened.</p>
        <form method="POST" action="{{ $storeUrl(2) }}" class="mt-6" x-data="{ items: @js($profile->productsServices()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'type'])) }">@csrf
            <template x-for="(it, i) in items" :key="i">
                <div class="mr-ob-item">
                    <input type="hidden" :name="`items[${i}][id]`" :value="it.id">
                    <input :name="`items[${i}][name]`" x-model="it.name" required class="input" placeholder="Name">
                    <select :name="`items[${i}][type]`" x-model="it.type" class="input"><option value="service">Service</option><option value="product">Product</option></select>
                    <button type="button" @click="i > 0 && ([items[i-1], items[i]] = [items[i], items[i-1]])" class="btn-secondary btn-sm" aria-label="Move up">&#8593;</button>
                    <button type="button" @click="items.splice(i, 1)" class="btn-secondary btn-sm mr-ob-remove" aria-label="Remove">&#10005;</button>
                </div>
            </template>
            <button type="button" @click="items.push({ id: null, name: '', type: 'service' })" class="btn-secondary btn-sm mr-ob-add mt-2">+ Add product or service</button>
            <div class="mr-ob-actions"><a href="{{ $stepUrl(1) }}" class="btn-secondary">Back</a><button class="btn-primary">Save &amp; continue &#8594;</button></div>
        </form>

    @elseif ($step === 3)
        <h1 class="h1">Your Google review link</h1>
        <p class="muted mt-1">Customers will be sent here to post their review. You can change it later — your printed QR never changes.</p>
        <details class="mt-4 mr-ob-note"><summary class="cursor-pointer font-medium">How do I find my Google review link?</summary>
            <ol class="mt-2 list-decimal space-y-1 pl-5"><li>Sign in to Google and open your Business Profile (search your business name on Google or open Google Maps).</li><li>Click “Ask for reviews” / “Get more reviews”.</li><li>Copy the link shown (it looks like https://g.page/r/…/review).</li></ol></details>
        <form method="POST" action="{{ $storeUrl(3) }}" class="mt-6 space-y-4" x-data="{ url: @js(old('google_review_url', $profile->google_review_url)) }">@csrf
            <div><label class="label">Google review URL</label><input name="google_review_url" x-model="url" required class="input" placeholder="https://g.page/r/XXXX/review"></div>
            <a :href="url" target="_blank" rel="noopener" class="text-sm text-brand-700 underline" x-show="url && url.startsWith('https://')">Test Google Review Link &#8599;</a>
            <div class="mr-ob-actions"><a href="{{ $stepUrl(1) }}" class="btn-secondary">Back</a><button class="btn-primary">Save &amp; continue &#8594;</button></div>
        </form>

    @elseif ($step === 4)
        <h1 class="h1">How do you want to create your questions?</h1>
        <p class="muted mt-1">Customers first give a star rating, then answer a few short questions for that rating. 3–5 short questions work best. Whatever you choose, you can edit, delete or add questions in the next step.</p>
        <div class="mr-ob-choices">
            @if ($templates->isNotEmpty())
                <div class="mr-ob-choice">
                    <h3>&#128203; Use a ready template</h3>
                    <p>Questions prepared for your category{{ $profile->category ? ' ('.$profile->category.')' : '' }}.</p>
                    <form method="POST" action="{{ $storeUrl(4) }}" @if ($questions->isNotEmpty()) data-confirm="Replace the current questions with this template?" @endif>@csrf<input type="hidden" name="action" value="template">
                        <select name="template_id" class="input">
                            @foreach ($templates as $t)
                                <option value="{{ $t->id }}" @selected((int) $t->id === (int) ($draft?->question_template_id ?? $suggested?->id))>{{ $t->name }}{{ $suggested && $suggested->id === $t->id ? ' — recommended' : '' }}</option>
                            @endforeach
                        </select>
                        <button class="btn-primary">Use this template &#8594;</button>
                    </form>
                    <div class="mr-ob-template-note"><span aria-hidden="true">&#9432;</span><span>These are template generated questions. You can manage the questions in the next section.</span></div>
                </div>
            @endif
            @if ($aiReady)
                <div class="mr-ob-choice">
                    <h3>&#10022; Generate with AI</h3>
                    <p>AI writes questions for {{ $profile->name }} based on your industry, category and products &amp; services.</p>
                    <form method="POST" action="{{ $storeUrl(4) }}" @if ($questions->isNotEmpty()) data-confirm="Replace the current questions with AI-generated ones?" @endif>@csrf<input type="hidden" name="action" value="ai"><button class="btn-primary">Generate questions &#8594;</button></form>
                </div>
            @endif
            <div class="mr-ob-choice">
                <h3>&#9998; Add questions manually</h3>
                <p>Write your own questions and answer options in the next step.</p>
                <form method="POST" action="{{ $storeUrl(4) }}">@csrf<input type="hidden" name="action" value="manual"><button class="btn-secondary">Add my own questions &#8594;</button></form>
            </div>
        </div>

        @if ($questions->isNotEmpty())
            <h2 class="label" style="margin-top:24px">Current questions @if ($draft->template)<span class="muted" style="font-weight:500">— from template “{{ $draft->template->name }}”</span>@endif</h2>
            <ol class="mr-ob-qlist">
                @foreach ($questions as $i => $q)
                    <li class="mr-ob-question"><div class="mr-ob-qhead"><span class="mr-ob-qnum">{{ $i + 1 }}</span><div class="mr-ob-qbody">
                        <div class="mr-ob-qtitle">{{ $q->title }}</div>
                        <div class="mr-ob-qmeta">{{ label($q->type) }}{{ $q->is_required ? ' · required' : '' }} {!! $bucketTag($q) !!}</div>
                    </div></div></li>
                @endforeach
            </ol>
            @if ($draft->template || $questions->contains(fn ($q) => $q->source === 'template'))
                <div class="mr-ob-template-note"><span aria-hidden="true">&#9432;</span><span>These are template generated questions. You can manage the questions in the next section.</span></div>
            @endif
        @endif
        <form method="POST" action="{{ $storeUrl(4) }}" class="mr-ob-actions">@csrf<input type="hidden" name="action" value="continue">
            <a href="{{ $stepUrl(3) }}" class="btn-secondary">Back</a><button class="btn-primary">Next: manage questions &#8594;</button></form>

    @elseif ($step === 5)
        <h1 class="h1">Manage your questions</h1>
        <p class="muted mt-1">Edit or delete any question, change the order, or add new questions and answer options. The first star rating decides which follow-up questions each customer sees.</p>

        @php $ok = $coverage['has_rating'] && ! $coverage['missing']; @endphp
        <div class="mr-ob-coverage {{ $ok ? '' : 'warn' }}">
            <span>
                @if ($ok)
                    &#10003; Every rating has questions — Good: {{ $coverage['good'] }}, Average: {{ $coverage['average'] }}, Poor: {{ $coverage['poor'] }}.
                @elseif (! $coverage['has_rating'])
                    Add the overall star rating question first.
                @else
                    No questions yet for: {{ implode(', ', array_map(fn ($b) => \App\Support\RatingFlow::describe($b), $coverage['missing'])) }}.
                @endif
            </span>
            <form method="POST" action="{{ route('questionnaire.rating-flow', $campaign) }}">@csrf<button class="btn-secondary btn-sm">+ Add recommended questions for my business</button></form>
        </div>

        @php $ids = $questions->pluck('id')->all(); @endphp
        <ol class="mr-ob-qlist">
            @forelse ($questions as $i => $q)
                <li class="mr-ob-question" x-data="{ edit: {{ $errors->any() && (int) old('_question') === $q->id ? 'true' : 'false' }} }">
                    <div class="mr-ob-qhead">
                        <span class="mr-ob-qnum">{{ $i + 1 }}</span>
                        <div class="mr-ob-qbody">
                            <div class="mr-ob-qtitle">{{ $q->title }}</div>
                            <div class="mr-ob-qmeta">{{ label($q->type) }}{{ $q->is_required ? ' · required' : '' }}{{ $q->is_active ? '' : ' · hidden' }} {!! $bucketTag($q) !!}</div>
                            @if ($q->options && ! \App\Support\RatingFlow::isRatingType($q->type))
                                <div class="mr-ob-chips">@foreach ((array) $q->options as $o)<span class="mr-ob-chip">{{ $o }}</span>@endforeach @if ($q->allow_other)<span class="mr-ob-chip">Other…</span>@endif</div>
                            @endif
                        </div>
                        <div class="mr-ob-qactions">
                            @foreach (['up' => [$i - 1, '&#8593;'], 'down' => [$i + 1, '&#8595;']] as $dir => [$j, $icon])
                                <form method="POST" action="{{ route('questions.reorder', $campaign) }}">@csrf
                                    @php $order = $ids; if (isset($order[$j])) { [$order[$i], $order[$j]] = [$order[$j], $order[$i]]; } @endphp
                                    @foreach ($order as $id)<input type="hidden" name="ids[]" value="{{ $id }}">@endforeach
                                    <button class="mr-ob-icon-btn" aria-label="Move {{ $dir }}" @disabled(! isset($ids[$j]))>{!! $icon !!}</button>
                                </form>
                            @endforeach
                            <button type="button" class="mr-ob-icon-btn" @click="edit = !edit" x-text="edit ? 'Close' : 'Edit'">Edit</button>
                            <form method="POST" action="{{ route('questions.destroy', [$campaign, $q]) }}" data-confirm="Delete this question?">@csrf @method('DELETE')<button class="mr-ob-icon-btn danger">Delete</button></form>
                        </div>
                    </div>
                    <div class="mr-ob-edit" x-show="edit" x-cloak>
                        @include('customer.partials.question-form', ['q' => $q, 'action' => route('questions.update', [$campaign, $q]), 'method' => 'PUT'])
                    </div>
                </li>
            @empty
                <li class="muted">No questions yet. Add your first question below, or click “Add recommended questions for my business”.</li>
            @endforelse
        </ol>

        <div class="mr-ob-add-card" x-data="{ open: {{ $questions->count() <= 1 || ($errors->any() && in_array(old('_question'), [null, 'new'], true)) ? 'true' : 'false' }} }">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                <h3>+ Add a new question</h3>
                <button type="button" class="btn-secondary btn-sm" @click="open = !open" x-text="open ? 'Hide' : 'Add question'">Add question</button>
            </div>
            <div x-show="open" x-cloak>
                @include('customer.partials.question-form', ['q' => $newQuestion, 'action' => route('questions.store', $campaign), 'method' => 'POST'])
            </div>
        </div>

        <form method="POST" action="{{ $storeUrl(5) }}" class="mr-ob-actions">@csrf
            <a href="{{ $stepUrl(4) }}" class="btn-secondary">Back</a>
            <button class="btn-primary" @disabled($questions->isEmpty())>Save questions &amp; continue &#8594;</button></form>

    @else
        <h1 class="h1">Preview & activate</h1>
        <p class="muted mt-1">This is what your customers will see after scanning the QR code of {{ $profile->name }}.</p>
        @if ($campaign)
            <iframe src="{{ route('questionnaire.preview', $campaign) }}" class="mt-6 w-full rounded-xl" style="height:560px;border:1px solid #E4D3CC" title="Preview"></iframe>
        @endif
        @if (! $account->trial_used)
            <div class="mt-6 mr-ob-note">
                &#10022; <strong>Free for {{ setting('trial.days', 7) }} days</strong> (or {{ setting('trial.ai_generations', 5) }} AI review drafts, whichever comes first). No card needed.
                After the trial, choose a paid plan to keep AI review drafting on. You can add more businesses later — each one gets its own QR and its own plan.
            </div>
        @elseif ($isNew)
            <div class="mt-6 mr-ob-note">Each business has its own QR code and its own plan. After you finish, choose a plan for this business under <strong>Business profiles</strong> to turn on AI review drafting.</div>
        @endif
        <form method="POST" action="{{ $storeUrl(6) }}" class="mr-ob-actions">@csrf
            <a href="{{ $stepUrl(5) }}" class="btn-secondary">Back</a>
            <button class="btn-primary">{{ $isNew ? 'Finish & activate QR' : 'Activate my QR' }}{{ ! $account->trial_used ? ' & start free trial' : '' }}</button>
        </form>
    @endif
        </div>
    </div>
</div>
@endsection
