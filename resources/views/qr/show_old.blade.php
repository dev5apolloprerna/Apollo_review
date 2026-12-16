@extends('layouts.base', ['noindex' => true])
@section('title', $profile->name)

{{--
  Public, login-free, mobile-first review flow (opened from /<profile-slug>/reviews/<GUID>).
  1. Overall star rating (1–5★). 1–2★ = poor, 3★ = average, 4–5★ = good.
  2. Service / product the customer used (the business's Products & Services list; "Skip" allowed).
  3. The questions + answer options the business set up for that rating (Questions & Rating Flow),
     one at a time, in the published order.
  4. Choose your review — for EVERY rating:
        Option 1 — AI review, professional & concise
        Option 2 — AI review, professional & detailed
        Option 3 — Write my own review
     The chosen text is editable. AI off / failed → Options 1 and 2 are professional suggestions built from the answers.
  5. Finish:
        4–5★ → "Save & Submit Review on Google": review copied to the clipboard + saved, Google review page opens
               in a NEW TAB, so the customer just pastes and taps Post.
        1–3★ → "Submit Review": saved in the database only (no Google button).
  Note: Google's review policy treats showing the Google option only to happy customers ("review gating") as a
  violation. That is the business owner's decision; the "Write directly on Google" footer link stays available.
  No payment messaging is ever shown here.

  Rendering note: only the CURRENT follow-up question is rendered, keyed by its id, so its inputs are always
  bound to that question.
--}}
@push('head')
<style>
    .qr-bg { background: radial-gradient(1200px 500px at 50% -10%, color-mix(in srgb, var(--brand) 22%, white), #f1f5f9 60%); }
    .qr-hero { background: linear-gradient(140deg, var(--brand) 0%, color-mix(in srgb, var(--brand) 65%, #0f172a) 100%); }
    .qr-choice { border: 1.5px solid #e2e8f0; transition: border-color .15s, background-color .15s, transform .1s; }
    .qr-choice:hover { border-color: color-mix(in srgb, var(--brand) 45%, #e2e8f0); }
    .qr-choice:active { transform: scale(.99); }
    .qr-choice.is-on { border-color: var(--brand); background: color-mix(in srgb, var(--brand) 7%, white); }
    .qr-btn { background: var(--brand); box-shadow: 0 8px 20px -8px color-mix(in srgb, var(--brand) 70%, transparent); }
    .qr-btn:hover { filter: brightness(1.06); }
    .qr-google { background: #1a73e8; box-shadow: 0 8px 20px -8px rgba(26, 115, 232, .7); }
    .qr-google:hover { background: #1765cc; }
    .qr-star { transition: transform .12s ease; }
    .qr-star:hover { transform: scale(1.12); }
    .qr-page input[type=checkbox] { accent-color: var(--brand); }
    .qr-page textarea:focus, .qr-page input:focus, .qr-page select:focus { outline: none; border-color: var(--brand); box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 18%, transparent); }
</style>
@endpush
@section('body')
@php
    $config = [
        'startUrl' => route('qr.start', $campaign->public_id),
        'answersUrl' => route('qr.submit', [$campaign->public_id, '__S__']),
        'generateUrl' => route('qr.generate', [$campaign->public_id, '__S__']),
        'reviewUrl' => route('qr.review', [$campaign->public_id, '__S__']),
        'eventUrl' => route('qr.event', $campaign->public_id),
        'googleUrl' => $googleUrl,
        'aiAvailable' => $aiAvailable,
        'questions' => $questions,
        'items' => $items,
        'strings' => \App\View\QrStrings::all(),
        'languages' => $languages,
        'preview' => $preview ?? false,
        'defaultLang' => $profile->preferred_language ?: 'en',
        'thankYou' => $campaign->thank_you_message,
        'businessName' => $profile->name,
        'ownerName' => \App\Services\Ai\ReviewGenerator::ownerName($profile),
        'category' => $profile->category ?: ($profile->industry?->name ?? $profile->custom_industry),
        'city' => $profile->city,
        'previewReviewUrl' => $previewReviewUrl ?? null,
    ];
    $logo = $profile->logoUrl();
    $initial = mb_strtoupper(mb_substr(trim($profile->name), 0, 1)) ?: 'A';
    $btn = 'qr-btn w-full rounded-xl py-3.5 text-base font-semibold text-white transition disabled:opacity-50';
    $star = 'M12 2.5l2.9 6.06 6.6.8-4.88 4.53 1.27 6.53L12 17.2l-5.89 3.22 1.27-6.53L2.5 9.36l6.6-.8L12 2.5z';
@endphp
<div class="qr-page qr-bg min-h-full" style="--brand: {{ $campaign->brand_color ?: '#4f46e5' }}">
<div x-data="qrFlow(@js($config))" x-cloak class="mx-auto flex min-h-screen w-full max-w-md flex-col sm:py-8">
<div class="flex flex-1 flex-col overflow-hidden bg-white sm:rounded-3xl sm:shadow-2xl sm:ring-1 sm:ring-black/5">
    @if ($preview ?? false)<div class="bg-amber-100 px-4 py-2 text-center text-xs font-medium text-amber-800">Preview mode — responses are not saved.</div>@endif

    {{-- Business header --}}
    <header class="qr-hero relative px-6 pb-7 pt-8 text-center text-white">
        <div class="relative mx-auto grid h-20 w-20 place-items-center overflow-hidden rounded-full bg-white shadow-lg ring-4 ring-white/30">
            {{-- First letter of the name shows when there is no logo (or it fails to load) --}}
            <span class="text-3xl font-bold" style="color: var(--brand)">{{ $initial }}</span>
            @if ($logo)
                <img src="{{ $logo }}" alt="{{ $profile->name }} logo" class="absolute inset-0 h-full w-full bg-white object-contain p-1.5" onerror="this.remove()">
            @endif
        </div>
        <h1 class="mt-3 text-2xl font-bold tracking-tight">{{ $profile->name }}</h1>
        @if ($profile->city)<p class="mt-0.5 text-sm text-white/75">📍 {{ $profile->city }}</p>@endif
        <div class="mt-4 inline-flex gap-1 rounded-full bg-white/15 p-1" role="group" aria-label="Language" x-show="Object.keys(languages).length > 1">
            <template x-for="(name, code) in languages" :key="code">
                <button type="button" @click="lang = code" class="rounded-full px-3 py-1 text-xs font-medium transition" :class="lang === code ? 'bg-white shadow-sm' : 'text-white/90 hover:bg-white/10'" :style="lang === code ? 'color: var(--brand)' : ''" x-text="name"></button>
            </template>
        </div>
    </header>

    <main class="flex-1 px-5 pb-6 pt-5">
        {{-- Progress: 1 Rating → 2 Service → 3 Questions → 4 Your review --}}
        @if ($collecting)
        <ol class="mb-6 flex items-start" x-show="stepNo() > 0" aria-label="Progress">
            <template x-for="(s, i) in stepList()" :key="s">
                <li class="relative flex flex-1 flex-col items-center gap-1.5">
                    <div class="absolute left-1/2 top-3.5 h-0.5 w-full" x-show="i < stepList().length - 1" :style="'background:' + (i + 1 < stepNo() ? 'var(--brand)' : '#e2e8f0')"></div>
                    <span class="relative z-10 flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold ring-4 ring-white"
                        :class="i + 1 <= stepNo() ? 'text-white' : 'bg-slate-100 text-slate-400'" :style="i + 1 <= stepNo() ? 'background: var(--brand)' : ''" x-text="i + 1 < stepNo() ? '✓' : i + 1"></span>
                    <span class="text-[11px] font-medium" :class="i + 1 === stepNo() ? 'text-slate-900' : 'text-slate-400'" x-text="t('step_' + s)"></span>
                </li>
            </template>
        </ol>
        @endif

        @unless ($collecting)
            @if ($expired ?? false)
                {{-- Subscription expired: renewal notice instead of the questions --}}
                <div class="rounded-2xl bg-amber-50 p-6 text-center ring-1 ring-amber-200">
                    <div class="text-5xl">⏳</div>
                    <h2 class="mt-3 text-xl font-semibold text-amber-900" x-text="t('expired_title')"></h2>
                    <p class="mt-2 text-sm text-amber-800" x-text="t('expired_help')"></p>
                    <p class="mt-4 text-xs text-amber-700" x-text="t('expired_owner')"></p>
                </div>
            @else
                <div class="rounded-2xl bg-slate-50 p-6 text-center ring-1 ring-slate-200">
                    <div class="text-4xl">🔒</div>
                    <p class="mt-3 text-slate-600" x-text="t('closed')"></p>
                </div>
            @endif
        @else

        {{-- 1a. Overall rating (shown first when the questionnaire has a star / emoji question) --}}
        <section x-show="step === 'rating'">
            @if ($campaign->welcome_message)<p class="mb-5 rounded-2xl bg-slate-50 px-4 py-3 text-center text-sm text-slate-600">{{ $campaign->welcome_message }}</p>@endif
            <template x-if="driver">
                <div class="text-center">
                    <h2 class="text-xl font-bold text-slate-900" x-text="driver.title"></h2>
                    <p class="mt-1 text-sm text-slate-500" x-text="driver.help_text || t('tap_star')"></p>
                    <div class="mt-7 flex justify-center gap-1.5" role="radiogroup" x-show="driver.type === 'star_rating'">
                        <template x-for="n in driver.options" :key="n">
                            <button type="button" @click="rate(n)" :aria-label="n + ' stars'" class="qr-star rounded-lg p-0.5">
                                <svg viewBox="0 0 24 24" class="h-11 w-11 sm:h-12 sm:w-12" :class="rating() >= n ? 'text-amber-400 drop-shadow' : 'text-slate-200'" fill="currentColor" aria-hidden="true"><path d="{{ $star }}"/></svg>
                            </button>
                        </template>
                    </div>
                    <p class="mt-3 h-5 text-sm font-semibold" style="color: var(--brand)" x-show="rating()" x-text="rating() + ' / ' + driver.options.length"></p>
                    <div class="mt-7 flex justify-between text-5xl" x-show="driver.type === 'emoji_rating'">
                        <template x-for="(e, i) in driver.options" :key="i"><button type="button" @click="rate(i + 1)" class="qr-star rounded-full p-1.5" :class="rating() === i + 1 ? 'bg-slate-100 ring-2 ring-offset-2' : 'opacity-70'" x-text="e"></button></template>
                    </div>
                    <p class="mt-4 text-sm text-rose-600" x-show="error" x-text="error"></p>
                </div>
            </template>
        </section>

        {{-- 1b. Welcome (questionnaires without a rating question) --}}
        <section x-show="step === 'welcome'" class="py-4 text-center">
            <div class="text-5xl">👋</div>
            @if ($campaign->welcome_message)<p class="mt-4 text-lg text-slate-700">{{ $campaign->welcome_message }}</p>@else<p class="mt-4 text-lg text-slate-700" x-text="t('welcome')"></p>@endif
            <button type="button" @click="begin()" class="{{ $btn }} mt-8" x-text="t('start')"></button>
        </section>

        {{-- 2. Service / product used (from the business's Products & Services) --}}
        <section x-show="step === 'item'">
            <h2 class="text-lg font-bold text-slate-900" x-text="t('choose_item')"></h2>
            <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <template x-for="item in items" :key="item.id">
                    <button type="button" @click="itemId = item.id; startSession()" :disabled="busy" class="qr-choice flex items-center gap-3 rounded-2xl px-4 py-3.5 text-left text-sm font-medium text-slate-700" :class="itemId === item.id && 'is-on'">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm" style="background: color-mix(in srgb, var(--brand) 12%, white); color: var(--brand)" x-text="item.type === 'product' ? '🛍️' : '✨'"></span>
                        <span x-text="item.name"></span>
                    </button>
                </template>
            </div>
            <p class="mt-3 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <div class="mt-6 flex gap-2">
                <button type="button" @click="error = ''; step = driver ? 'rating' : 'welcome'" class="flex-1 rounded-xl bg-slate-100 py-3 text-sm font-medium text-slate-700 hover:bg-slate-200" x-text="t('back')"></button>
                <button type="button" @click="itemId = null; startSession()" :disabled="busy" class="flex-1 rounded-xl bg-slate-100 py-3 text-sm font-medium text-slate-700 hover:bg-slate-200" x-text="t('skip')"></button>
            </div>
        </section>

        {{-- 3. Questions for this rating: only the current one is rendered (fresh inputs per question) --}}
        <section x-show="step === 'questions'">
            <div class="mb-5 flex items-center gap-3">
                <div class="h-1.5 flex-1 rounded-full bg-slate-100"><div class="h-1.5 rounded-full transition-all duration-300" style="background: var(--brand)" :style="`width: ${Math.round(100 * (qi + 1) / (flow.length + 1))}%`"></div></div>
                <span class="text-xs font-medium text-slate-400" x-text="(qi + 1) + ' / ' + flow.length"></span>
            </div>
            <template x-for="q in (step === 'questions' && current() ? [current()] : [])" :key="'q-' + q.id">
                <div>
                    <h2 class="text-lg font-bold leading-snug text-slate-900" x-text="q.title"></h2>
                    <p class="mt-1 text-sm text-slate-500" x-show="q.help_text" x-text="q.help_text"></p>
                    <div class="mt-4">
                        <template x-if="['single_select','like_dislike','yes_no'].includes(q.type)">
                            <div class="grid gap-2.5">
                                <template x-for="(o, oi) in q.options" :key="oi">
                                    <button type="button" @click="pick(q, o)" class="qr-choice flex items-center justify-between rounded-2xl px-4 py-3.5 text-left text-sm text-slate-700" :class="answers[q.id] === o && 'is-on font-semibold'">
                                        <span x-text="optLabel(q, o)"></span>
                                        <span class="grid h-5 w-5 place-items-center rounded-full border-2 text-[10px] text-white" :style="answers[q.id] === o ? 'background: var(--brand); border-color: var(--brand)' : 'border-color: #cbd5e1'" x-text="answers[q.id] === o ? '✓' : ''"></span>
                                    </button>
                                </template>
                                <template x-if="q.allow_other">
                                    <button type="button" @click="setAnswer(q, '__other')" class="qr-choice flex items-center justify-between rounded-2xl px-4 py-3.5 text-left text-sm text-slate-700" :class="answers[q.id] === '__other' && 'is-on font-semibold'">
                                        <span x-text="t('other')"></span>
                                        <span class="grid h-5 w-5 place-items-center rounded-full border-2 text-[10px] text-white" :style="answers[q.id] === '__other' ? 'background: var(--brand); border-color: var(--brand)' : 'border-color: #cbd5e1'" x-text="answers[q.id] === '__other' ? '✓' : ''"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'multi_select'">
                            <div class="grid gap-2.5">
                                <template x-for="(o, oi) in q.options" :key="oi">
                                    <label class="qr-choice flex cursor-pointer items-center gap-3 rounded-2xl px-4 py-3.5 text-sm text-slate-700" :class="isChecked(q, o) && 'is-on font-semibold'"><input type="checkbox" :checked="isChecked(q, o)" @change="toggle(q, o, $event.target.checked)" class="h-5 w-5 rounded"><span x-text="o"></span></label>
                                </template>
                                <template x-if="q.allow_other">
                                    <label class="qr-choice flex cursor-pointer items-center gap-3 rounded-2xl px-4 py-3.5 text-sm text-slate-700" :class="isChecked(q, '__other') && 'is-on font-semibold'"><input type="checkbox" :checked="isChecked(q, '__other')" @change="toggle(q, '__other', $event.target.checked)" class="h-5 w-5 rounded"><span x-text="t('other')"></span></label>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'dropdown'">
                            <select @change="setAnswer(q, $event.target.value)" class="input rounded-xl py-3">
                                <option value="" x-text="t('select')"></option>
                                <template x-for="(o, oi) in q.options" :key="oi"><option :value="o" :selected="answers[q.id] === o" x-text="o"></option></template>
                                <template x-if="q.allow_other"><option value="__other" :selected="answers[q.id] === '__other'" x-text="t('other')"></option></template>
                            </select>
                        </template>
                        <template x-if="q.type === 'star_rating'">
                            <div class="flex justify-center gap-1.5" role="radiogroup">
                                <template x-for="n in q.options" :key="n">
                                    <button type="button" @click="pick(q, n)" :aria-label="n" class="qr-star p-0.5">
                                        <svg viewBox="0 0 24 24" class="h-10 w-10" :class="(Number(answers[q.id]) || 0) >= n ? 'text-amber-400' : 'text-slate-200'" fill="currentColor" aria-hidden="true"><path d="{{ $star }}"/></svg>
                                    </button>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'emoji_rating'">
                            <div class="flex justify-between text-4xl">
                                <template x-for="(e, i) in q.options" :key="i"><button type="button" @click="pick(q, i + 1)" class="qr-star rounded-full p-1.5" :class="answers[q.id] === i + 1 ? 'bg-slate-100 ring-2 ring-offset-2' : 'opacity-70'" x-text="e"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'short_text'"><input :value="answers[q.id] || ''" @input="setAnswer(q, $event.target.value)" :maxlength="q.max_chars || 200" :placeholder="q.placeholder || ''" class="input rounded-xl py-3"></template>
                        <template x-if="q.type === 'long_text'"><textarea @input="setAnswer(q, $event.target.value)" x-init="$el.value = answers[q.id] || ''" rows="4" :maxlength="q.max_chars || 500" :placeholder="q.placeholder || ''" class="input rounded-xl"></textarea></template>
                        <template x-if="q.allow_other && (answers[q.id] === '__other' || isChecked(q, '__other'))">
                            <input :value="others[q.id] || ''" @input="others[q.id] = $event.target.value" :placeholder="t('other_ph')" maxlength="200" class="input mt-3 rounded-xl py-3">
                        </template>
                    </div>
                </div>
            </template>
            <p class="mt-3 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <div class="mt-6 flex gap-2">
                <button type="button" @click="prev()" class="w-1/3 rounded-xl bg-slate-100 py-3.5 text-sm font-medium text-slate-700 hover:bg-slate-200" x-text="t('back')"></button>
                <button type="button" @click="next()" :disabled="busy" class="qr-btn flex-1 rounded-xl py-3.5 text-sm font-semibold text-white disabled:opacity-50" x-text="busy ? t('generating') : (qi >= flow.length - 1 ? t('show_options') : t('next'))"></button>
            </div>
        </section>

        {{-- 4. Every rating → choose your review: Option 1 (AI), Option 2 (AI), Option 3 (write my own) --}}
        <section x-show="step === 'compose'">
            <h2 class="text-lg font-bold text-slate-900" x-text="t('choose_title')"></h2>
            <p class="mt-1 text-sm text-slate-500" x-text="t('choose_help')"></p>
            <p class="mt-2 text-xs text-slate-400" x-show="aiAvailable && !preview" x-text="t('privacy')"></p>
            <p class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700 ring-1 ring-amber-100" x-show="notice" x-text="notice"></p>

            <div class="mt-4 grid gap-3" role="radiogroup">
                {{-- Loading placeholders while the AI writes Options 1 and 2 --}}
                <template x-if="busy && mode === 'ai'">
                    <div class="grid gap-3">
                        <div class="h-28 animate-pulse rounded-2xl bg-slate-100"></div>
                        <div class="h-28 animate-pulse rounded-2xl bg-slate-100"></div>
                        <p class="text-center text-sm text-slate-500"><span class="mr-1 inline-block animate-spin">✨</span><span x-text="t('generating')"></span></p>
                    </div>
                </template>
                <template x-for="(text, i) in (busy && mode === 'ai' ? [] : options)" :key="'opt-' + i + '-' + optionsVersion">
                    <button type="button" role="radio" :aria-checked="choice === i" @click="choose(i)" class="qr-choice rounded-2xl p-4 text-left" :class="choice === i && 'is-on'">
                        <div class="mb-2 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            <span class="grid h-4 w-4 place-items-center rounded-full border-2" :style="choice === i ? 'border-color: var(--brand); background: var(--brand)' : 'border-color: #cbd5e1'"><span class="h-1.5 w-1.5 rounded-full bg-white" x-show="choice === i"></span></span>
                            <span x-text="optionLabel(i)"></span>
                            <span x-show="aiOptions" class="ml-auto rounded-full px-2 py-0.5 text-[10px] text-white" style="background: var(--brand)">✨ AI</span>
                        </div>
                        <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700" x-text="text"></p>
                    </button>
                </template>
                {{-- Option 3: write my own --}}
                <button type="button" role="radio" :aria-checked="choice === 'own'" @click="chooseOwn()" x-show="!(busy && mode === 'ai')" class="qr-choice rounded-2xl p-4 text-left" :class="choice === 'own' && 'is-on'">
                    <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <span class="grid h-4 w-4 place-items-center rounded-full border-2" :style="choice === 'own' ? 'border-color: var(--brand); background: var(--brand)' : 'border-color: #cbd5e1'"><span class="h-1.5 w-1.5 rounded-full bg-white" x-show="choice === 'own'"></span></span>
                        <span x-text="ownLabel()"></span>
                    </div>
                    <p class="mt-1.5 text-sm text-slate-500" x-text="t('own_help')"></p>
                </button>
            </div>

            {{-- The text that will be copied: the chosen option (editable) or the customer's own words --}}
            <div class="mt-5" x-show="choice !== null && !(busy && mode === 'ai')">
                <label for="review-text" class="text-sm font-semibold text-slate-800" x-text="t('your_review')"></label>
                <p class="text-xs text-slate-400" x-show="choice !== 'own'" x-text="t('preview_help')"></p>
                <textarea id="review-text" x-ref="reviewBox" :value="review" @input="onEdit($event.target.value)" rows="6" maxlength="5000" :placeholder="t('review_ph')" class="input mt-2 rounded-xl text-sm leading-relaxed"></textarea>
                <div class="mt-1 text-right text-[11px] text-slate-400" x-text="review.length + ' / 5000'"></div>
            </div>

            <p class="mt-3 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <p class="mt-3 text-sm font-medium text-emerald-600" x-show="flash" x-text="flash"></p>

            <div class="mt-5 grid gap-2.5">
                {{-- 4–5★ only: copy + save + open Google review page in a new tab --}}
                <template x-if="showGoogleButton()">
                    <div class="rounded-2xl bg-blue-50 p-4 ring-1 ring-blue-100">
                        <div class="flex items-start gap-3 text-sm text-blue-900">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white text-base shadow-sm">⭐</span>
                            <p x-text="t('google_steps')"></p>
                        </div>
                        <button type="button" @click="copyAndGo()" :disabled="busy || !review.trim()" class="qr-google mt-3 flex w-full items-center justify-center gap-2 rounded-xl py-3.5 text-base font-semibold text-white transition disabled:opacity-50">
                            <span x-text="t('save_google')"></span><span aria-hidden="true">↗</span>
                        </button>
                    </div>
                </template>
                {{-- 1–3★ (or no Google link set): save in the database only --}}
                <button type="button" x-show="!showGoogleButton()" @click="submitReview()" :disabled="busy || !review.trim()" class="{{ $btn }}" x-text="t('submit_review')"></button>
                <button type="button" @click="copyOnly()" :disabled="busy || !review.trim()" class="w-full rounded-xl border border-slate-200 bg-white py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50" x-text="'📋 ' + t('copy')"></button>
                <button type="button" x-show="canRegenerate()" @click="regenerate()" :disabled="busy" class="w-full py-2 text-sm font-medium text-slate-600 hover:text-slate-900" x-text="'🔄 ' + t('regenerate')"></button>
                <button type="button" x-show="showGoogleButton()" @click="submitReview(true)" :disabled="busy" class="w-full py-1 text-xs text-slate-400 underline" x-text="t('just_submit')"></button>
            </div>
        </section>

        {{-- 5. Thank you --}}
        <section x-show="step === 'thanks'" class="py-4 text-center">
            <div class="mx-auto grid h-20 w-20 place-items-center rounded-full text-4xl" style="background: color-mix(in srgb, var(--brand) 12%, white)" x-text="isGood() ? '🎉' : '🙏'"></div>
            <h2 class="mt-4 text-xl font-bold text-slate-900" x-text="thankYou || (isGood() ? t('thanks_good') : (isPoor() ? t('thanks_poor') : t('thanks')))"></h2>
            <template x-if="wentToGoogle">
                <div>
                    <p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-left text-sm text-emerald-800 ring-1 ring-emerald-100" x-show="copied" x-text="'✅ ' + t('google_opened')"></p>
                    <p class="mt-3 text-xs text-amber-600" x-show="!copied && review" x-text="t('manual_copy')"></p>
                    <p class="mt-2 select-all whitespace-pre-line rounded-xl bg-slate-50 p-3 text-left text-sm text-slate-700 ring-1 ring-slate-200" x-show="!copied && review" x-text="review"></p>
                    <p class="mt-3 text-xs text-slate-500" x-show="popupBlocked" x-text="t('popup_blocked')"></p>
                    {{-- In case the new tab was blocked or closed: open it again (also a new tab) --}}
                    <a :href="googleHref()" target="_blank" rel="noopener" class="qr-google mt-6 inline-flex items-center gap-2 rounded-xl px-6 py-3.5 font-semibold text-white"><span x-text="t('post_google')"></span><span aria-hidden="true">↗</span></a>
                </div>
            </template>
        </section>
        @endunless
    </main>

    <footer class="border-t border-slate-100 px-5 py-5 text-center">
        <a x-show="googleUrl && step !== 'thanks' && googleAllowed()" :href="googleHref()" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"><span aria-hidden="true">✍️</span><span x-text="t('direct')"></span></a>
        <div class="mt-3 text-[11px] text-slate-400">Powered by <span class="font-semibold text-slate-500">Apollo Review</span></div>
    </footer>
</div>
</div>
</div>

<script>
function qrFlow(cfg) {
    return {
        ...cfg, lang: cfg.defaultLang in cfg.languages ? cfg.defaultLang : Object.keys(cfg.languages)[0],
        step: 'welcome', qi: 0, itemId: null, popupBlocked: false, session: null, starting: null, answers: {}, multi: {}, others: {}, comments: '',
        flow: [], review: '', response: null, busy: false, error: '', copied: false,
        driver: null, submitted: false, wentToGoogle: false,
        // Choose-your-review screen: Option 1 + Option 2 (AI) and Option 3 (write my own)
        mode: null,            // 'ai' while AI options are being written
        options: [],           // two AI options, or two suggestions built from the answers when AI is off / failed
        optionsVersion: 0,     // bumps on regenerate so the option cards re-render
        aiOptions: false,      // true when `options` came from the AI
        choice: null,          // index into options, or 'own'
        ownText: '',           // what the customer typed under "Write my own" (kept when they switch back and forth)
        ownLogged: false,
        remaining: null,       // regenerations left (from the server)
        notice: '', flash: '',
        init() {
            this.questions.forEach(q => { if (q.type === 'multi_select') this.multi[q.id] = []; });
            // The first star / emoji question is the overall rating: asked first, and it decides the follow-up questions.
            this.driver = this.questions.find(q => ['star_rating', 'emoji_rating'].includes(q.type)) || null;
            // Always start with the star rating (step 1). The service step comes only after a rating.
            this.step = this.driver ? 'rating' : 'welcome';
        },
        t(k) { return (this.strings[this.lang] || this.strings.en)[k] || this.strings.en[k] || k; },
        optLabel(q, o) { const map = { Yes: 'yes', No: 'no', Partially: 'partially', Like: 'like', Dislike: 'dislike', Neutral: 'neutral' }; return ['yes_no','like_dislike'].includes(q.type) && map[o] ? this.t(map[o]) : o; },
        csrf() { return document.querySelector('meta[name=csrf-token]')?.content || ''; },
        url(u) { return u.replace('__S__', this.session); },
        googleHref() { return this.googleUrl + (this.session ? ('?s=' + this.session) : ''); },
        isDriver(q) { return !!(this.driver && q && q.id === this.driver.id); },
        async post(url, body, keepalive = false) {
            let r;
            try {
                r = await fetch(url, { method: 'POST', keepalive, credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() }, body: JSON.stringify(body) });
            } catch (e) { throw new Error('No internet connection. Please check your network and try again.'); }
            const data = await r.json().catch(() => ({}));
            if (r.status === 422) {
                const errors = data.errors || {};
                const field = Object.keys(errors)[0] || null;
                const err = new Error((field && errors[field][0]) || data.message || this.t('required'));
                err.field = field;
                throw err;
            }
            if (!r.ok) {
                const known = { 419: 'This page expired. Please reload the page and try again.', 429: 'Too many attempts from this network. Please wait a few minutes and try again.', 404: 'This review session has expired. Please scan the QR code again.' };
                throw new Error(data.error || known[r.status] || `Something went wrong (error ${r.status}). Please try again.`);
            }
            return data;
        },
        // One feedback session per visit, even if a star is tapped twice quickly.
        async ensureSession() {
            if (this.preview || this.session) return;
            if (!this.starting) {
                this.starting = this.post(this.startUrl, { language: this.lang, item_id: this.itemId })
                    .then(d => { if (!d.session) throw new Error(d.error || 'Could not start your feedback. Please try again.'); this.session = d.session; })
                    .finally(() => { this.starting = null; });
            }
            await this.starting;
        },

        /* ---- rating → poor / average / good ---- */
        rating() { const v = this.driver ? Number(this.answers[this.driver.id]) : 0; return Number.isInteger(v) && v > 0 ? v : 0; },
        bucket() {
            const d = this.driver, v = this.rating();
            if (!d || !v) return null;
            const max = d.type === 'emoji_rating' ? 5 : Math.max(3, d.scale || 5);
            const r = (v - 1) / Math.max(1, max - 1);
            return r < 0.4 ? 'poor' : (r <= 0.6 ? 'average' : 'good');
        },
        isPoor() { return this.bucket() === 'poor'; },
        // Only a good rating (or a questionnaire without a rating question) gets the review options + Google.
        isGood() { return !this.driver || this.bucket() === 'good'; },
        // Footer Google link: shown before rating and for good ratings; hidden once the rating is poor / average.
        googleAllowed() { return !this.driver || this.bucket() === null || this.bucket() === 'good'; },
        // Follow-up questions for the current rating (computed once per rating and stored in `flow`).
        computeFlow() {
            const b = this.bucket();
            return this.questions.filter(q => !this.isDriver(q) && (!(q.show_for || []).length || (b !== null && q.show_for.includes(b))));
        },
        current() { return this.flow[this.qi] || null; },
        rate(n) {
            if (this.submitted) return; // answers already saved: the rating can no longer change
            this.answers[this.driver.id] = Number(n); this.error = '';
            setTimeout(() => { if (this.step === 'rating') this.begin(); }, 250);
        },

        /* ---- answers (never written to the overall rating except by rate()) ---- */
        setAnswer(q, v) { if (this.isDriver(q)) return; this.answers[q.id] = v; this.error = ''; },
        isChecked(q, o) { return (this.multi[q.id] || []).includes(o); },
        toggle(q, o, on) {
            const list = (this.multi[q.id] || []).filter(x => x !== o);
            if (on) list.push(o);
            this.multi[q.id] = list; this.error = '';
        },

        /* ---- navigation ---- */
        // Star rating (or Start) → service / product (when the business has any) → questions for that rating.
        begin() { this.error = ''; this.items.length ? this.step = 'item' : this.startSession(); },
        async startSession() {
            if (this.busy) return;
            this.error = ''; this.busy = true;
            try { await this.ensureSession(); }
            catch (e) { this.error = e.message; this.busy = false; return; }
            this.busy = false;
            this.flow = this.computeFlow();
            this.qi = 0;
            this.flow.length ? this.step = 'questions' : this.finish();
        },
        stepList() { return this.items.length ? ['rating', 'service', 'questions', 'review'] : ['rating', 'questions', 'review']; },
        stepNo() {
            const key = { rating: 'rating', welcome: 'rating', item: 'service', questions: 'questions', compose: 'review' }[this.step];
            return key ? this.stepList().indexOf(key) + 1 : 0;
        },
        // After the last question: every rating gets the three review options.
        finish() { this.openCompose(); },
        // Google button only for 4–5★ (good) and only when the business has a Google review link.
        showGoogleButton() { return !!this.googleUrl && this.isGood(); },
        // NOTE: never name this "valueOf" — inside Alpine handlers that resolves to Object.prototype.valueOf and returns
        // the whole page state (that sent garbage as the rating and empty multi-select answers to the server).
        answerOf(q) { return q.type === 'multi_select' ? this.multi[q.id] : this.answers[q.id]; },
        valid(q) {
            const v = this.answerOf(q);
            const empty = v === undefined || v === null || (typeof v === 'string' && v.trim() === '') || (Array.isArray(v) && !v.length);
            if (q.required && empty) { this.error = this.t('required'); return false; }
            if (q.type === 'multi_select' && !empty && q.min_select && v.length < q.min_select) { this.error = `Select at least ${q.min_select}`; return false; }
            if (q.type === 'multi_select' && !empty && q.max_select && v.length > q.max_select) { this.error = `Select up to ${q.max_select}`; return false; }
            this.error = ''; return true;
        },
        pick(q, o) {
            this.setAnswer(q, o);
            // Auto-advance between questions only. The LAST question waits for "See my review options",
            // so the customer always finishes every question before the AI writes anything.
            if (q.allow_other || this.qi >= this.flow.length - 1) return;
            const at = this.qi;
            setTimeout(() => { if (this.step === 'questions' && this.qi === at) this.next(); }, 250);
        },
        next() {
            if (this.busy) return;
            const q = this.current();
            if (q && !this.valid(q)) return;
            this.qi < this.flow.length - 1 ? this.qi++ : this.finish();
        },
        prev() {
            this.error = '';
            if (this.step === 'final' && this.flow.length) { this.step = 'questions'; this.qi = this.flow.length - 1; return; }
            if (this.step === 'questions' && this.qi > 0) { this.qi--; return; }
            this.step = this.items.length ? 'item' : (this.driver ? 'rating' : 'welcome');
        },
        // Server rejected one answer (e.g. "answers.12"): open that question so the customer can see and fix it.
        showFieldError(e) {
            const m = /^answers\.(\d+)/.exec(e.field || '');
            if (!m) return false;
            const id = Number(m[1]);
            if (this.driver && this.driver.id === id) { this.step = 'rating'; this.error = e.message; return true; }
            const idx = this.flow.findIndex(q => q.id === id);
            if (idx < 0) return false;
            this.step = 'questions'; this.qi = idx; this.error = e.message; return true;
        },

        /* ---- saving ---- */
        payload() {
            const a = {};
            if (this.driver) a[this.driver.id] = { value: this.rating() || null, other: null };
            this.flow.forEach(q => {
                let v = this.answerOf(q);
                if (q.type === 'multi_select') v = Array.isArray(v) ? v.flat(Infinity).map(String) : [];
                else if (['star_rating', 'emoji_rating'].includes(q.type)) v = Number(v) || null;
                else v = (v === undefined || v === '') ? null : v;
                a[q.id] = { value: v, other: this.others[q.id] ? String(this.others[q.id]) : null };
            });
            return { answers: a, comments: this.comments, item_id: this.itemId };
        },
        async submitAnswers() {
            if (this.submitted || this.preview) { this.submitted = true; return; }
            await this.ensureSession();
            const d = await this.post(this.url(this.answersUrl), this.payload());
            this.aiAvailable = d.ai_available; this.submitted = true;
        },
        async saveReview(action, keepalive = false) {
            if (this.preview) return;
            try { await this.post(this.url(this.reviewUrl), { review: this.review, action }, keepalive); } catch (e) { /* the answers are already saved */ }
        },
        async run(fn) {
            if (this.busy) return;
            this.busy = true; this.error = '';
            try { await this.submitAnswers(); await fn(); }
            catch (e) { if (!this.showFieldError(e)) this.error = e.message; }
            this.busy = false; this.mode = null;
        },
        // 1–3★ "Submit Review" (and the small "just submit" link for 4–5★): saved in the database, no Google.
        submitReview(allowEmpty = false) {
            if (!allowEmpty && !this.review.trim()) { this.error = this.t('empty_review'); return; }
            if (allowEmpty) this.review = this.review.trim();
            this.run(async () => { await this.saveReview('submit'); this.step = 'thanks'; });
        },
        finishPrivately() { this.submitReview(true); },

        /* ---- professional suggestions built from the answers (used when AI is off / fails / preview) ---- */
        picksAndNotes() {
            const picks = [], notes = [];
            const add = (list, v) => { v = String(v ?? '').trim(); if (v && !list.includes(v)) list.push(v); };
            this.flow.forEach(q => {
                const v = this.answerOf(q);
                const other = (this.others[q.id] || '').trim();
                if (q.type === 'multi_select') (v || []).forEach(o => add(picks, o === '__other' ? other : o));
                else if (['single_select', 'dropdown'].includes(q.type)) add(picks, v === '__other' ? other : v);
                else if (['short_text', 'long_text'].includes(q.type)) add(notes, v);
            });
            return { picks, notes };
        },
        // Mirrors PublicReviewService::fallbackOptions(): complete sentences (not question order), a few random variants,
        // the business name, its category and the owner / main person. Meaningless answers ("nothing", "no") are skipped.
        meaningful(t) {
            const v = String(t || '').toLowerCase().replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim();
            return v.length >= 3 && !['nothing', 'no', 'none', 'na', 'n a', 'nil', 'not', 'ok', 'okay', 'nope', 'no comment', 'no comments', 'nothing much',
                'nothing else', 'all good', 'good', 'fine', 'nothing to say', 'no issues', 'no issue', 'not applicable', 'yes', 'test'].includes(v);
        },
        buildReviews() {
            const item = (this.items.find(i => i.id === this.itemId) || {}).name || '';
            const { picks, notes } = this.picksAndNotes();
            const phrase = p => p.trim().split(/\s+/).every(w => /^\p{Lu}?[\p{Ll}\p{M}\/&-]*$/u.test(w)) ? p.toLowerCase() : p;
            const optionPhrase = v => {
                const p = phrase(String(v)), l = p.toLowerCase();
                if (!l.includes(' ')) {
                    if (['helpful', 'friendly', 'polite', 'rude', 'caring', 'kind', 'knowledgeable', 'professional', 'supportive', 'courteous', 'attentive', 'experienced', 'skilled', 'unhelpful', 'patient'].includes(l)) return `the ${l} staff`;
                    if (/(ful|ive|ous|able|ible|ent|ant|ic|y)$/.test(l) && !/(ity|ty|ency|ancy|ery|ory|ary)$/.test(l)) return `the ${l} service`;
                }
                return /^(the|a|an|my|our|their|no|not|very|more|less|better|faster|shorter|cleaner|quicker)\b/i.test(p) ? p : 'the ' + p;
            };
            const join = a => a.length <= 1 ? (a[0] || '') : a.slice(0, -1).join(', ') + ' and ' + a[a.length - 1];
            const pick = a => a[Math.floor(Math.random() * a.length)];
            const list = join(picks.filter(p => p !== item).map(optionPhrase));
            const good = notes.filter(n => this.meaningful(n));
            const notesText = good.length ? ' ' + good.map(n => { n = n.charAt(0).toUpperCase() + n.slice(1); return /[.!?]$/.test(n) ? n : n + '.'; }).join(' ') : '';
            const b = this.businessName, f = item ? ` for ${phrase(item)}` : '';
            const owner = (this.ownerName || '').trim(), team = owner ? `${owner} and the team` : 'the team';
            const cat = (this.category || '').trim() ? phrase(this.category.trim()) : '', city = (this.city || '').trim();
            const bucket = this.bucket() || 'good';
            let short, long;
            if (bucket === 'poor') {
                short = pick([`Went to ${b}${f} and sadly it didn't go well.`, `Not a good experience at ${b}${f} this time.`, `I expected more from ${b}${f}.`])
                    + (list ? ' ' + pick([`The main problems were ${list}.`, `I was unhappy with ${list}.`, `My concerns were ${list}.`]) : '') + notesText;
                long = pick([`I was disappointed with my visit to ${b}${f}.`, `My visit to ${b}${f} did not meet my expectations.`])
                    + (list ? ' ' + pick([`The issues I ran into were ${list}.`, `In particular, there were problems with ${list}.`]) : '') + notesText
                    + '\n\n' + pick([`I hope ${team} look into this so the next visit is better.`, `Sharing this so ${team} can fix it for future customers.`]);
            } else if (bucket === 'average') {
                short = pick([`${b}${f} was okay, but there is room to improve.`, `Decent experience at ${b}${f}, though not perfect.`, `My visit to ${b}${f} was fine overall.`])
                    + (list ? ' ' + pick([`It would have been better with ${list}.`, `I would like to see ${list}.`]) : '') + notesText;
                long = pick([`I had an average experience at ${b}${f}.`, `Mixed feelings about my visit to ${b}${f}.`]) + ' '
                    + pick(['Some things were fine, but a few could be better.', 'It was alright, though a few things could be improved.'])
                    + (list ? ` Mainly, I would like to see ${list}.` : '') + notesText
                    + '\n\n' + pick([`I hope ${team} take this on board — I would be happy to come back and see the improvements.`, `With these changes, ${b} could easily be much better.`]);
            } else {
                short = pick([`Had a really good experience at ${b}${f}.`, `Really happy with my visit to ${b}${f}.`, `${b} did a great job${f}.`])
                    + (list ? ' ' + pick([`I especially liked ${list}.`, `What stood out for me was ${list}.`, `I really appreciated ${list}.`]) : '') + notesText
                    + (owner ? ' ' + pick([`Thank you, ${owner}!`, `Thanks to ${owner} and the team.`]) : '');
                long = pick([`I went to ${b}${f} and came away really happy.`, `Glad I chose ${b}${f}.`, `My visit to ${b}${f} went really well.`])
                    + (list ? ' ' + pick([`I especially appreciated ${list}.`, `What made the difference was ${list}.`]) : '') + notesText
                    + '\n\n' + pick([`Thanks to ${team} for taking such good care of me.`, `Many thanks to ${team} — I would happily go back.`])
                    + (cat ? ' ' + pick([`If you are looking for a good ${cat}` + (city ? ` in ${city}` : '') + ', I can recommend it.', `A ${cat} I would happily visit again.`]) : '');
            }
            return [short, long];
        },

        /* ---- choose your review: Option 1 + 2 (AI) or Option 3 (write my own) ---- */
        openCompose() {
            this.mode = 'ai'; this.notice = ''; this.flash = ''; this.options = []; this.choice = null;
            this.step = 'compose';
            this.run(async () => {
                await this.loadOptions();
                this.choose(0);
            }).then(() => {
                // Saving the answers failed in a way that kept us here: still offer suggestions + write my own.
                if (this.step === 'compose' && !this.options.length) this.setFallbackOptions('');
            });
        },
        setFallbackOptions(notice, list = null) {
            this.options = (list && list.length) ? list : this.buildReviews(); this.aiOptions = false; this.optionsVersion++;
            this.notice = notice;
        },
        // The server replies { ok, reviews: [option1, option2], fallback_reviews: [...], remaining_regenerations, ... }.
        async loadOptions() {
            if (this.preview) {
                // Owner's preview: the server writes the drafts with AI when it is set up (otherwise suggestions from the answers).
                if (this.previewReviewUrl) {
                    try {
                        const d = await this.post(this.previewReviewUrl, { ...this.payload(), language: this.lang });
                        if (d.reviews && d.reviews.length) { this.options = d.reviews; this.aiOptions = !!d.ai; this.optionsVersion++; this.notice = d.ai ? '' : this.t('no_ai'); return; }
                    } catch (e) { /* fall back below */ }
                }
                this.options = this.buildReviews(); this.aiOptions = false; this.optionsVersion++; return;
            }
            if (!this.aiAvailable) { this.setFallbackOptions(this.t('no_ai')); return; }
            try {
                const d = await this.post(this.url(this.generateUrl), { request_id: crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random() });
                this.response = d;
                const list = (d.reviews && d.reviews.length) ? d.reviews : (d.review ? [d.review] : []);
                if (d.ok && list.length) {
                    this.options = list; this.aiOptions = true; this.optionsVersion++; this.notice = '';
                    this.remaining = typeof d.remaining_regenerations === 'number' ? d.remaining_regenerations : this.remaining;
                } else {
                    if (d.code === 'regen_limit' || d.code === 'unavailable') this.remaining = 0;
                    this.setFallbackOptions(d.error || this.t('no_ai'), d.fallback_reviews);
                }
            } catch (e) {
                this.setFallbackOptions(e.message || this.t('no_ai'));
            }
        },
        optionLabel(i) {
            const style = this.aiOptions ? (i === 0 ? this.t('option_short') : this.t('option_detailed')) : this.t('suggestion');
            return `${this.t('option')} ${i + 1} · ${style}`;
        },
        ownLabel() { return `${this.t('option')} ${this.options.length + 1} · ✍️ ${this.t('own_option')}`; },
        choose(i) {
            if (this.choice === 'own') this.ownText = this.review;
            this.choice = this.options[i] !== undefined ? i : null;
            this.review = this.choice === null ? '' : this.options[i];
            this.error = ''; this.flash = '';
        },
        chooseOwn() {
            this.choice = 'own'; this.review = this.ownText; this.error = ''; this.flash = '';
            this.$nextTick(() => this.$refs.reviewBox && this.$refs.reviewBox.focus());
            if (!this.ownLogged && !this.preview && this.session) { this.ownLogged = true; this.post(this.eventUrl, { type: 'write_own', session: this.session }).catch(() => {}); }
        },
        onEdit(v) { this.review = v; if (this.choice === 'own') this.ownText = v; this.flash = ''; },
        canRegenerate() { return this.aiAvailable && this.aiOptions && !this.preview && (this.remaining === null || this.remaining > 0); },
        regenerate() {
            if (this.busy) return;
            this.mode = 'ai';
            this.run(async () => {
                const keepOwn = this.choice === 'own';
                await this.loadOptions();
                keepOwn ? this.chooseOwn() : this.choose(0);
            });
        },

        /* ---- clipboard ---- */
        // Must be called directly from the tap (before any await) — browsers only allow copying during a user gesture.
        async copyText(text) {
            try { await navigator.clipboard.writeText(text); return true; } catch (e) {
                try {
                    const ta = document.createElement('textarea');
                    ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
                    document.body.appendChild(ta); ta.select(); const ok = document.execCommand('copy'); ta.remove(); return ok;
                } catch (e2) { return false; }
            }
        },
        // "Copy Review": copy only, stay on the page.
        async copyOnly() {
            const text = this.review.trim();
            if (!text) { this.error = this.t('empty_review'); return; }
            this.error = '';
            const ok = await this.copyText(text); // first statement: still inside the tap
            this.copied = ok;
            this.flash = ok ? '✅ ' + this.t('copied') : '';
            if (!ok) { this.error = this.t('copy_failed'); this.$refs.reviewBox && this.$refs.reviewBox.select(); }
            if (ok && !this.preview) this.post(this.eventUrl, { type: 'copied', session: this.session }).catch(() => {});
        },
        // Synchronous copy (works inside the tap, before the new Google tab takes focus).
        copySync(text) {
            try {
                const ta = document.createElement('textarea');
                ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta); ta.select(); ta.setSelectionRange(0, text.length);
                const ok = document.execCommand('copy'); ta.remove(); return ok;
            } catch (e) { return false; }
        },
        // 4–5★ "Save & Submit Review on Google":
        //   1. copy the review to the clipboard, 2. open the Google review page in a NEW TAB,
        //   3. save the review text (keepalive, so it is stored even if the customer leaves), 4. show thanks.
        // Steps 1 and 2 run synchronously in the tap — browsers block pop-ups / clipboard after an await.
        copyAndGo() {
            if (this.busy) return;
            const text = this.review.trim();
            if (!text) { this.error = this.t('empty_review'); return; }
            this.review = text; this.error = '';
            this.copied = this.copySync(text);
            const clip = (navigator.clipboard && window.isSecureContext)
                ? navigator.clipboard.writeText(text).then(() => true, () => false) : Promise.resolve(false);
            let win = null;
            if (!this.preview) {
                win = window.open(this.googleHref(), '_blank');
                if (win) { try { win.opener = null; } catch (e) {} }
            }
            this.popupBlocked = !this.preview && !win;
            this.wentToGoogle = true; this.step = 'thanks';
            clip.then(ok => {
                if (ok) this.copied = true;
                if (this.copied && !this.preview) this.post(this.eventUrl, { type: 'copied', session: this.session }).catch(() => {});
            });
            this.saveReview('google', true);
        },
    };
}
</script>
@endsection
