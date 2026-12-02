@extends('layouts.base', ['noindex' => true])
@section('title', $profile->name)

{{--
  Public, login-free, mobile-first review flow (opened from /<profile-slug>/<GUID>).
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
    ];
    $btn = 'btn w-full py-3 text-base text-white';
@endphp
<div class="min-h-full bg-slate-100" style="--brand: {{ $campaign->brand_color ?: '#4f46e5' }}">
<div x-data="qrFlow(@js($config))" x-cloak class="mx-auto flex min-h-screen max-w-md flex-col bg-white shadow-sm">
    @if ($preview ?? false)<div class="bg-amber-100 px-4 py-2 text-center text-xs text-amber-800">Preview mode — responses are not saved.</div>@endif
    <header class="px-5 pb-4 pt-6 text-center" style="background: color-mix(in srgb, var(--brand) 10%, white)">
        @if ($profile->logo_path)<img src="{{ asset('storage/'.$profile->logo_path) }}" alt="" onerror="this.remove()" class="mx-auto mb-2 h-16 w-16 rounded-full object-cover ring-2 ring-white">@endif
        <h1 class="text-xl font-bold text-slate-900">{{ $profile->name }}</h1>
        <div class="mt-2 flex justify-center gap-1" role="group" aria-label="Language" x-show="Object.keys(languages).length > 1">
            <template x-for="(name, code) in languages" :key="code">
                <button @click="lang = code" class="rounded-full px-3 py-1 text-xs" :class="lang === code ? 'text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200'" :style="lang === code ? 'background: var(--brand)' : ''" x-text="name"></button>
            </template>
        </div>
    </header>

    <div class="flex-1 px-5 py-6">
        {{-- Fixed order, always visible: 1 Rating → 2 Service → 3 Questions → 4 Your review --}}
        @if ($collecting)
        <ol class="mb-5 flex items-center justify-between gap-1 text-[11px] font-medium" x-show="stepNo() > 0" aria-label="Progress">
            <template x-for="(s, i) in stepList()" :key="s">
                <li class="flex flex-1 flex-col items-center gap-1">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs"
                        :class="i + 1 <= stepNo() ? 'text-white' : 'bg-slate-100 text-slate-400'" :style="i + 1 <= stepNo() ? 'background: var(--brand)' : ''" x-text="i + 1"></span>
                    <span :class="i + 1 === stepNo() ? 'text-slate-800' : 'text-slate-400'" x-text="t('step_' + s)"></span>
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
                <p class="text-center text-slate-600" x-text="t('closed')"></p>
            @endif
        @else
        {{-- 1a. Overall rating (shown first when the questionnaire has a star / emoji question) --}}
        <section x-show="step === 'rating'">
            @if ($campaign->welcome_message)<p class="mb-4 text-center text-slate-600">{{ $campaign->welcome_message }}</p>@endif
            <template x-if="driver">
                <div class="text-center">
                    <h2 class="text-xl font-semibold" x-text="driver.title"></h2>
                    <p class="muted mt-1" x-text="driver.help_text || t('tap_star')"></p>
                    <div class="mt-6 flex justify-center gap-1 text-5xl" role="radiogroup" x-show="driver.type === 'star_rating'">
                        <template x-for="n in driver.options" :key="n"><button type="button" @click="rate(n)" :aria-label="n + ' stars'" class="transition hover:scale-110" :class="rating() >= n ? 'text-amber-400' : 'text-slate-300'">★</button></template>
                    </div>
                    <div class="mt-6 flex justify-between text-5xl" x-show="driver.type === 'emoji_rating'">
                        <template x-for="(e, i) in driver.options" :key="i"><button type="button" @click="rate(i + 1)" class="rounded-full p-1" :class="rating() === i + 1 ? 'ring-2 ring-offset-2' : 'opacity-70'" x-text="e"></button></template>
                    </div>
                    <p class="mt-4 text-sm text-rose-600" x-show="error" x-text="error"></p>
                </div>
            </template>
        </section>

        {{-- 1b. Welcome (questionnaires without a rating question) --}}
        <section x-show="step === 'welcome'">
            @if ($campaign->welcome_message)<p class="text-center text-lg text-slate-700">{{ $campaign->welcome_message }}</p>@else<p class="text-center text-lg text-slate-700" x-text="t('welcome')"></p>@endif
            <button type="button" @click="begin()" class="{{ $btn }} mt-8" style="background: var(--brand)" x-text="t('start')"></button>
        </section>


        {{-- 2. Service / product used (from the business's Products & Services) --}}
        <section x-show="step === 'item'">
            <div class="mb-4 h-1.5 w-full rounded-full bg-slate-100"><div class="h-1.5 rounded-full" style="background: var(--brand); width: 10%"></div></div>
            <h2 class="text-lg font-semibold" x-text="t('choose_item')"></h2>
            <div class="mt-4 grid gap-2">
                <template x-for="item in items" :key="item.id">
                    <button type="button" @click="itemId = item.id; startSession()" :disabled="busy" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200 hover:ring-2" :class="itemId === item.id && 'ring-2 font-semibold'" x-text="item.name"></button>
                </template>
            </div>
            <p class="mt-3 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <div class="mt-6 flex gap-2">
                <button type="button" @click="error = ''; step = driver ? 'rating' : 'welcome'" class="btn-secondary flex-1" x-text="t('back')"></button>
                <button type="button" @click="itemId = null; startSession()" :disabled="busy" class="btn-secondary flex-1" x-text="t('skip')"></button>
            </div>
        </section>

        {{-- 3. Questions for this rating: only the current one is rendered (fresh inputs per question) --}}
        <section x-show="step === 'questions'">
            <div class="mb-4 h-1.5 w-full rounded-full bg-slate-100"><div class="h-1.5 rounded-full transition-all" style="background: var(--brand)" :style="`width: ${Math.round(100 * (qi + 1) / (flow.length + 1))}%`"></div></div>
            <template x-for="q in (step === 'questions' && current() ? [current()] : [])" :key="'q-' + q.id">
                <div>
                    <h2 class="text-lg font-semibold" x-text="q.title"></h2>
                    <p class="muted mt-1" x-show="q.help_text" x-text="q.help_text"></p>
                    <div class="mt-4">
                        <template x-if="['single_select','like_dislike','yes_no'].includes(q.type)">
                            <div class="grid gap-2">
                                <template x-for="(o, oi) in q.options" :key="oi"><button type="button" @click="pick(q, o)" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200" :class="answers[q.id] === o && 'ring-2 font-semibold'" x-text="optLabel(q, o)"></button></template>
                                <template x-if="q.allow_other"><button type="button" @click="setAnswer(q, '__other')" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200" :class="answers[q.id] === '__other' && 'ring-2'" x-text="t('other')"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'multi_select'">
                            <div class="grid gap-2">
                                <template x-for="(o, oi) in q.options" :key="oi">
                                    <label class="flex items-center gap-3 rounded-xl px-4 py-3 ring-1 ring-slate-200"><input type="checkbox" :checked="isChecked(q, o)" @change="toggle(q, o, $event.target.checked)" class="rounded"><span x-text="o"></span></label>
                                </template>
                                <template x-if="q.allow_other">
                                    <label class="flex items-center gap-3 rounded-xl px-4 py-3 ring-1 ring-slate-200"><input type="checkbox" :checked="isChecked(q, '__other')" @change="toggle(q, '__other', $event.target.checked)" class="rounded"><span x-text="t('other')"></span></label>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'dropdown'">
                            <select @change="setAnswer(q, $event.target.value)" class="input">
                                <option value="" x-text="t('select')"></option>
                                <template x-for="(o, oi) in q.options" :key="oi"><option :value="o" :selected="answers[q.id] === o" x-text="o"></option></template>
                                <template x-if="q.allow_other"><option value="__other" :selected="answers[q.id] === '__other'" x-text="t('other')"></option></template>
                            </select>
                        </template>
                        <template x-if="q.type === 'star_rating'">
                            <div class="flex justify-center gap-1 text-4xl" role="radiogroup">
                                <template x-for="n in q.options" :key="n"><button type="button" @click="pick(q, n)" :aria-label="n" :class="(Number(answers[q.id]) || 0) >= n ? 'text-amber-400' : 'text-slate-300'">★</button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'emoji_rating'">
                            <div class="flex justify-between text-4xl">
                                <template x-for="(e, i) in q.options" :key="i"><button type="button" @click="pick(q, i + 1)" class="rounded-full p-1" :class="answers[q.id] === i + 1 ? 'ring-2 ring-offset-2' : 'opacity-70'" x-text="e"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'short_text'"><input :value="answers[q.id] || ''" @input="setAnswer(q, $event.target.value)" :maxlength="q.max_chars || 200" :placeholder="q.placeholder || ''" class="input"></template>
                        <template x-if="q.type === 'long_text'"><textarea @input="setAnswer(q, $event.target.value)" x-init="$el.value = answers[q.id] || ''" rows="4" :maxlength="q.max_chars || 500" :placeholder="q.placeholder || ''" class="input"></textarea></template>
                        <template x-if="q.allow_other && (answers[q.id] === '__other' || isChecked(q, '__other'))">
                            <input :value="others[q.id] || ''" @input="others[q.id] = $event.target.value" :placeholder="t('other_ph')" maxlength="200" class="input mt-3">
                        </template>
                    </div>
                </div>
            </template>
            <p class="mt-2 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <div class="mt-6 flex gap-2">
                <button type="button" @click="prev()" class="btn-secondary flex-1" x-text="t('back')"></button>
                <button type="button" @click="next()" :disabled="busy" class="btn flex-1 text-white" style="background: var(--brand)" x-text="busy ? t('generating') : (qi >= flow.length - 1 ? t('show_options') : t('next'))"></button>
            </div>
        </section>


        {{-- 4. Every rating → choose your review: Option 1 (AI), Option 2 (AI), Option 3 (write my own) --}}
        <section x-show="step === 'compose'">
            <h2 class="text-lg font-semibold" x-text="t('choose_title')"></h2>
            <p class="muted mt-1" x-text="t('choose_help')"></p>
            <p class="mt-2 text-xs text-slate-400" x-show="aiAvailable && !preview" x-text="t('privacy')"></p>
            <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700" x-show="notice" x-text="notice"></p>

            <div class="mt-4 grid gap-3" role="radiogroup">
                {{-- Loading placeholders while the AI writes Options 1 and 2 --}}
                <template x-if="busy && mode === 'ai'">
                    <div class="grid gap-3">
                        <div class="h-24 animate-pulse rounded-xl bg-slate-100"></div>
                        <div class="h-24 animate-pulse rounded-xl bg-slate-100"></div>
                        <p class="text-center text-sm text-slate-500" x-text="t('generating')"></p>
                    </div>
                </template>
                <template x-for="(text, i) in (busy && mode === 'ai' ? [] : options)" :key="'opt-' + i + '-' + optionsVersion">
                    <button type="button" role="radio" :aria-checked="choice === i" @click="choose(i)"
                        class="rounded-xl p-4 text-left ring-1 ring-slate-200 transition"
                        :class="choice === i ? 'ring-2 bg-slate-50' : 'hover:ring-slate-300'" :style="choice === i ? 'box-shadow: 0 0 0 2px var(--brand)' : ''">
                        <div class="mb-1 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full ring-1 ring-slate-300" :style="choice === i ? 'background: var(--brand)' : ''"><span class="h-1.5 w-1.5 rounded-full bg-white" x-show="choice === i"></span></span>
                            <span x-text="optionLabel(i)"></span>
                            <span x-show="aiOptions" class="rounded-full px-2 py-0.5 text-[10px] text-white" style="background: var(--brand)">AI</span>
                        </div>
                        <p class="text-sm leading-relaxed text-slate-700" x-text="text"></p>
                    </button>
                </template>
                {{-- Option 3: write my own --}}
                <button type="button" role="radio" :aria-checked="choice === 'own'" @click="chooseOwn()" x-show="!(busy && mode === 'ai')"
                    class="rounded-xl p-4 text-left ring-1 ring-slate-200 transition"
                    :class="choice === 'own' ? 'ring-2 bg-slate-50' : 'hover:ring-slate-300'" :style="choice === 'own' ? 'box-shadow: 0 0 0 2px var(--brand)' : ''">
                    <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <span class="flex h-4 w-4 items-center justify-center rounded-full ring-1 ring-slate-300" :style="choice === 'own' ? 'background: var(--brand)' : ''"><span class="h-1.5 w-1.5 rounded-full bg-white" x-show="choice === 'own'"></span></span>
                        <span x-text="ownLabel()"></span>
                    </div>
                    <p class="mt-1 text-sm text-slate-500" x-text="t('own_help')"></p>
                </button>
            </div>

            {{-- The text that will be copied: the chosen option (editable) or the customer's own words --}}
            <div class="mt-5" x-show="choice !== null && !(busy && mode === 'ai')">
                <label for="review-text" class="text-sm font-medium text-slate-700" x-text="t('your_review')"></label>
                <p class="text-xs text-slate-400" x-show="choice !== 'own'" x-text="t('preview_help')"></p>
                <textarea id="review-text" x-ref="reviewBox" :value="review" @input="onEdit($event.target.value)" rows="6" maxlength="5000" :placeholder="t('review_ph')" class="input mt-1"></textarea>
            </div>

            <p class="mt-3 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <p class="mt-3 text-sm font-medium text-emerald-600" x-show="flash" x-text="flash"></p>

            <div class="mt-5 grid gap-2">
                {{-- 4–5★ only: copy + save + open Google review page in a new tab --}}
                <button type="button" x-show="showGoogleButton()" @click="copyAndGo()" :disabled="busy || !review.trim()" class="{{ $btn }} disabled:opacity-50" style="background: var(--brand)" x-text="'⭐ ' + t('save_google')"></button>
                <p class="text-center text-xs text-slate-500" x-show="showGoogleButton()" x-text="t('google_steps')"></p>
                {{-- 1–3★ (or no Google link set): save in the database only --}}
                <button type="button" x-show="!showGoogleButton()" @click="submitReview()" :disabled="busy || !review.trim()" class="{{ $btn }} disabled:opacity-50" style="background: var(--brand)" x-text="t('submit_review')"></button>
                <button type="button" @click="copyOnly()" :disabled="busy || !review.trim()" class="btn-secondary w-full py-3 disabled:opacity-50" x-text="'📋 ' + t('copy')"></button>
                <button type="button" x-show="canRegenerate()" @click="regenerate()" :disabled="busy" class="w-full py-2 text-sm text-slate-600 underline" x-text="'🔄 ' + t('regenerate')"></button>
                <button type="button" x-show="showGoogleButton()" @click="submitReview(true)" :disabled="busy" class="w-full py-2 text-xs text-slate-400 underline" x-text="t('just_submit')"></button>
            </div>
        </section>

        {{-- 5. Thank you --}}
        <section x-show="step === 'thanks'" class="text-center">
            <div class="text-5xl" x-text="isGood() ? '🎉' : '🙏'"></div>
            <h2 class="mt-3 text-xl font-semibold" x-text="thankYou || (isGood() ? t('thanks_good') : (isPoor() ? t('thanks_poor') : t('thanks')))"></h2>
            <template x-if="wentToGoogle">
                <div>
                    <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700" x-show="copied" x-text="'✅ ' + t('google_opened')"></p>
                    <p class="mt-2 text-xs text-amber-600" x-show="!copied && review" x-text="t('manual_copy')"></p>
                    <p class="mt-2 select-all whitespace-pre-line rounded-lg bg-slate-50 p-3 text-left text-sm text-slate-700" x-show="!copied && review" x-text="review"></p>
                    <p class="mt-2 text-xs text-slate-500" x-show="popupBlocked" x-text="t('popup_blocked')"></p>
                    {{-- In case the new tab was blocked or closed: open it again (also a new tab) --}}
                    <a :href="googleHref()" target="_blank" rel="noopener" class="btn mt-6 inline-block px-6 py-3 text-white" style="background: var(--brand)" x-text="t('post_google')"></a>
                </div>
            </template>
        </section>
        @endunless
    </div>

    <footer class="border-t px-5 py-4 text-center">
        <a x-show="googleUrl && step !== 'thanks' && googleAllowed()" :href="googleHref()" target="_blank" rel="noopener" class="text-sm font-medium text-slate-600 underline" x-text="t('direct')"></a>
        <div class="mt-2 text-[11px] text-slate-400">Powered by Apollo Review</div>
    </footer>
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
        buildReviews() {
            const item = (this.items.find(i => i.id === this.itemId) || {}).name || '';
            const { picks, notes } = this.picksAndNotes();
            const phrase = p => p.trim().split(/\s+/).every(w => /^\p{Lu}?[\p{Ll}\p{M}\/&-]*$/u.test(w)) ? p.toLowerCase() : p;
            const join = a => a.length <= 1 ? (a[0] || '') : a.slice(0, -1).join(', ') + ' and ' + a[a.length - 1];
            const list = join(picks.filter(p => p !== item).map(phrase));
            const notesText = notes.length ? ' ' + notes.map(n => { n = n.charAt(0).toUpperCase() + n.slice(1); return /[.!?]$/.test(n) ? n : n + '.'; }).join(' ') : '';
            const b = this.businessName, it = item ? phrase(item) : '';
            const visit = `I recently visited ${b}` + (it ? ` for ${it}` : '');
            const bucket = this.bucket() || 'good';
            if (bucket === 'poor') return [
                `${visit}, and unfortunately the experience did not meet my expectations.` + (list ? ` My main concerns were ${list}.` : '') + notesText,
                `My recent experience with ${b}` + (it ? ` (${it})` : '') + ` was disappointing.` + (list ? ` The issues I faced were ${list}.` : '') + notesText
                    + ' I hope these points are addressed so that future visits are better.',
            ];
            if (bucket === 'average') return [
                `${visit}. The experience was satisfactory overall, though there is room for improvement.` + (list ? ` It would have been better with ${list}.` : '') + notesText,
                `My recent experience with ${b}` + (it ? ` (${it})` : '') + ` was average.` + (list ? ` A few things could be improved, particularly ${list}.` : '') + notesText
                    + ' With these improvements, the overall experience would be much better.',
            ];
            return [
                `${visit} and had a good experience.` + (list ? ` I particularly appreciated the ${list}.` : '') + notesText,
                `My recent experience with ${b} was a pleasant one.` + (it ? ` I visited for ${it}.` : '') + (list ? ` What stood out most was the ${list}.` : '') + notesText
                    + ' Overall, I was satisfied with how everything was handled.',
            ];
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
            if (this.preview) { this.options = this.buildReviews(); this.aiOptions = true; this.optionsVersion++; return; }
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
