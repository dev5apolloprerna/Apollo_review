@extends('layouts.base', ['noindex' => true])
@section('title', $profile->name)

{{--
  Public, login-free, mobile-first review flow (opened from /<profile-slug>/<GUID>).
  1. Overall rating first (stars / emoji).
  2. Follow-up questions chosen for that rating (poor / average / good).
  3. Poor rating  → "Submit Feedback" (private feedback to the owner).
     Good/average → "Save & Submit on Google Review" (AI draft or own text → copy → Google), "Write My Own Review", "Submit Review".
  - A Google link stays available to everyone (footer + thank-you page): hiding it for low ratings ("review gating") breaks Google's review policy.
  - No payment messaging is ever shown here.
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
        @unless ($collecting)
            <p class="text-center text-slate-600" x-text="t('closed')"></p>
        @else
        {{-- 1a. Overall rating (shown first when the questionnaire has a star / emoji question) --}}
        <section x-show="step === 'rating'">
            @if ($campaign->welcome_message)<p class="mb-4 text-center text-slate-600">{{ $campaign->welcome_message }}</p>@endif
            <template x-if="driver">
                <div class="text-center">
                    <h2 class="text-xl font-semibold" x-text="driver.title"></h2>
                    <p class="muted mt-1" x-text="driver.help_text || t('tap_star')"></p>
                    <div class="mt-6 flex justify-center gap-1 text-5xl" role="radiogroup" x-show="driver.type === 'star_rating'">
                        <template x-for="n in driver.options" :key="n"><button type="button" @click="rate(n)" :aria-label="n + ' stars'" class="transition hover:scale-110" :class="(answers[driver.id] || 0) >= n ? 'text-amber-400' : 'text-slate-300'">★</button></template>
                    </div>
                    <p class="mt-4 text-sm text-rose-600" x-show="error" x-text="error"></p>
                    <div class="mt-6 flex justify-between text-5xl" x-show="driver.type === 'emoji_rating'">
                        <template x-for="(e, i) in driver.options" :key="i"><button type="button" @click="rate(i + 1)" class="rounded-full p-1" :class="answers[driver.id] === i + 1 ? 'ring-2 ring-offset-2' : 'opacity-70'" x-text="e"></button></template>
                    </div>
                </div>
            </template>
        </section>

        {{-- 1b. Welcome (questionnaires without a rating question) --}}
        <section x-show="step === 'welcome'">
            @if ($campaign->welcome_message)<p class="text-center text-lg text-slate-700">{{ $campaign->welcome_message }}</p>@else<p class="text-center text-lg text-slate-700" x-text="t('welcome')"></p>@endif
            <button type="button" @click="begin()" class="{{ $btn }} mt-8" style="background: var(--brand)" x-text="t('start')"></button>
        </section>

        {{-- 2. Product / service --}}
        <section x-show="step === 'item'">
            <h2 class="text-lg font-semibold" x-text="t('choose_item')"></h2>
            <div class="mt-4 grid gap-2">
                <template x-for="item in items" :key="item.id">
                    <button type="button" @click="itemId = item.id; startSession()" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200 hover:ring-2" :class="itemId === item.id && 'ring-2'" x-text="item.name"></button>
                </template>
            </div>
            <p class="mt-3 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <div class="mt-4 flex justify-between text-sm">
                <button type="button" @click="step = driver ? 'rating' : 'welcome'" class="text-slate-500 underline" x-text="t('back')"></button>
                <button type="button" @click="itemId = null; startSession()" class="text-slate-500 underline" x-text="t('skip')"></button>
            </div>
        </section>

        {{-- 3. Follow-up questions for this rating (one at a time) --}}
        <section x-show="step === 'questions'">
            <div class="mb-4 h-1.5 w-full rounded-full bg-slate-100"><div class="h-1.5 rounded-full transition-all" style="background: var(--brand)" :style="`width: ${Math.round(100 * (qi + 1) / (followUps.length + 1))}%`"></div></div>
            <template x-for="(q, idx) in followUps" :key="q.id">
                <div x-show="qi === idx">
                    <h2 class="text-lg font-semibold" x-text="q.title"></h2>
                    <p class="muted mt-1" x-show="q.help_text" x-text="q.help_text"></p>
                    <div class="mt-4">
                        <template x-if="['single_select','like_dislike','yes_no'].includes(q.type)">
                            <div class="grid gap-2">
                                <template x-for="(o, oi) in q.options" :key="oi"><button type="button" @click="pick(q, o)" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200" :class="answers[q.id] === o && 'ring-2 font-semibold'" x-text="optLabel(q, o)"></button></template>
                                <template x-if="q.allow_other"><button type="button" @click="answers[q.id] = '__other'; error = ''" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200" :class="answers[q.id] === '__other' && 'ring-2'" x-text="t('other')"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'multi_select'">
                            <div class="grid gap-2">
                                <template x-for="(o, oi) in q.options.concat(q.allow_other ? ['__other'] : [])" :key="oi">
                                    <label class="flex items-center gap-3 rounded-xl px-4 py-3 ring-1 ring-slate-200"><input type="checkbox" :value="o" x-model="multi[q.id]" @change="error = ''" class="rounded"><span x-text="o === '__other' ? t('other') : o"></span></label>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'dropdown'">
                            <select x-model="answers[q.id]" @change="error = ''" class="input"><option value="" x-text="t('select')"></option><template x-for="(o, oi) in q.options" :key="oi"><option :value="o" x-text="o"></option></template><template x-if="q.allow_other"><option value="__other" x-text="t('other')"></option></template></select>
                        </template>
                        <template x-if="q.type === 'star_rating'">
                            <div class="flex justify-center gap-1 text-4xl" role="radiogroup">
                                <template x-for="n in q.options" :key="n"><button type="button" @click="pick(q, n)" :aria-label="n" :class="(answers[q.id] || 0) >= n ? 'text-amber-400' : 'text-slate-300'">★</button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'emoji_rating'">
                            <div class="flex justify-between text-4xl">
                                <template x-for="(e, i) in q.options" :key="i"><button type="button" @click="pick(q, i + 1)" class="rounded-full p-1" :class="answers[q.id] === i + 1 ? 'ring-2 ring-offset-2' : 'opacity-70'" x-text="e"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'short_text'"><input x-model="answers[q.id]" :maxlength="q.max_chars || 200" :placeholder="q.placeholder || ''" class="input"></template>
                        <template x-if="q.type === 'long_text'"><textarea x-model="answers[q.id]" rows="4" :maxlength="q.max_chars || 500" :placeholder="q.placeholder || ''" class="input"></textarea></template>
                        <template x-if="q.allow_other && (answers[q.id] === '__other' || (multi[q.id] || []).includes('__other'))">
                            <input x-model="others[q.id]" :placeholder="t('other_ph')" maxlength="200" class="input mt-3">
                        </template>
                    </div>
                </div>
            </template>
            <p class="mt-2 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <div class="mt-6 flex gap-2">
                <button type="button" @click="prev()" class="btn-secondary flex-1" x-text="t('back')"></button>
                <button type="button" @click="next()" class="btn flex-1 text-white" style="background: var(--brand)" x-text="t('next')"></button>
            </div>
        </section>

        {{-- 4. Finish: buttons depend on the rating --}}
        <section x-show="step === 'final'">
            {{-- Poor rating: private feedback to the owner --}}
            <template x-if="isPoor()">
                <div>
                    <h2 class="text-lg font-semibold" x-text="t('poor_title')"></h2>
                    <p class="muted mt-1" x-text="t('poor_help')"></p>
                    <label class="label mt-4" x-text="t('poor_comments')"></label>
                    <textarea x-model="comments" rows="4" maxlength="1000" :placeholder="t('comments_ph')" class="input"></textarea>
                    <button type="button" @click="finishPrivately()" :disabled="busy" class="{{ $btn }} mt-4" style="background: var(--brand)" x-text="t('submit_feedback')"></button>
                </div>
            </template>
            {{-- Good / average rating (or no rating question): Google review options --}}
            <template x-if="!isPoor()">
                <div>
                    <h2 class="text-lg font-semibold" x-text="t('good_title')"></h2>
                    <p class="muted mt-1" x-text="t('good_help')"></p>
                    <label class="label mt-4" x-text="t('comments')"></label>
                    <textarea x-model="comments" rows="3" maxlength="1000" :placeholder="t('comments_ph')" class="input"></textarea>
                    <p class="mt-2 text-xs text-slate-400" x-show="aiAvailable" x-text="t('privacy')"></p>
                    <div class="mt-4 grid gap-2">
                        <button type="button" x-show="googleUrl" @click="saveForGoogle()" :disabled="busy" class="{{ $btn }}" style="background: var(--brand)" x-text="busy ? t('generating') : '⭐ ' + t('save_google')"></button>
                        <button type="button" @click="writeOwn()" :disabled="busy" class="btn-secondary w-full py-3" x-text="'✍️ ' + t('write_own')"></button>
                        <button type="button" @click="finishPrivately()" :disabled="busy" class="btn-secondary w-full py-3" x-text="t('submit_review')"></button>
                    </div>
                </div>
            </template>
            <p class="mt-3 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <button type="button" x-show="!submitted" @click="prev()" class="mt-4 text-sm text-slate-500 underline" x-text="t('back')"></button>
        </section>

        {{-- 5. Review text (AI draft or own words) --}}
        <section x-show="step === 'review'">
            <h2 class="text-lg font-semibold" x-text="review ? t('preview') : t('write_own')"></h2>
            <p class="muted mt-1" x-text="t('preview_help')"></p>
            <textarea x-model="review" x-ref="review" rows="8" maxlength="5000" :placeholder="t('review_ph')" class="input mt-4 text-base"></textarea>
            <p class="mt-2 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <p class="mt-1 text-xs text-slate-500" x-show="!aiAvailable && !review" x-text="t('no_ai')"></p>
            <div class="mt-4 grid gap-2">
                <button type="button" x-show="googleUrl" @click="submitToGoogle()" class="{{ $btn }}" style="background: var(--brand)" x-text="'⭐ ' + t('save_google')"></button>
                <button type="button" @click="saveReview('submit').then(() => step = 'thanks')" class="btn-secondary w-full py-3" x-text="t('submit_review')"></button>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="copy()" class="btn-secondary" x-text="copied ? t('copied') : t('copy')"></button>
                    <button type="button" x-show="aiAvailable && canRegenerate" @click="generate()" :disabled="busy" class="btn-secondary" x-text="busy ? t('generating') : t('regenerate')"></button>
                </div>
                <p class="text-center text-xs text-slate-500" x-text="t('google_steps')"></p>
                <p class="text-center text-xs text-amber-600" x-show="copyFailed" x-text="t('manual_copy')"></p>
            </div>
        </section>

        {{-- 6. Thank you --}}
        <section x-show="step === 'thanks'" class="text-center">
            <div class="text-5xl" x-text="isPoor() ? '🙏' : '🎉'"></div>
            <h2 class="mt-3 text-xl font-semibold" x-text="thankYou || (isPoor() ? t('thanks_poor') : t('thanks_good'))"></h2>
            <p class="muted mt-2" x-show="wentToGoogle" x-text="t('opening_google')"></p>
            <template x-if="googleUrl && !wentToGoogle">
                <div class="mt-6">
                    <p class="text-sm text-slate-500" x-show="isPoor()" x-text="t('also_google')"></p>
                    <a :href="googleHref()" target="_blank" rel="noopener" class="mt-2 inline-block" :class="isPoor() ? 'text-sm font-medium text-slate-600 underline' : 'btn px-6 py-3 text-white'" :style="isPoor() ? '' : 'background: var(--brand)'" x-text="t('post_google')"></a>
                </div>
            </template>
        </section>
        @endunless
    </div>

    <footer class="border-t px-5 py-4 text-center">
        <a x-show="googleUrl && step !== 'thanks'" :href="googleHref()" target="_blank" rel="noopener" class="text-sm font-medium text-slate-600 underline" x-text="t('direct')"></a>
        <div class="mt-2 text-[11px] text-slate-400">Powered by Apollo Review</div>
    </footer>
</div>
</div>

<script>
function qrFlow(cfg) {
    return {
        ...cfg, lang: cfg.defaultLang in cfg.languages ? cfg.defaultLang : Object.keys(cfg.languages)[0],
        step: 'welcome', qi: 0, itemId: null, session: null, answers: {}, multi: {}, others: {}, comments: '',
        review: '', busy: false, error: '', copied: false, copyFailed: false, canRegenerate: true,
        driver: null, submitted: false, wentToGoogle: false,
        init() {
            this.questions.forEach(q => { if (q.type === 'multi_select') this.multi[q.id] = []; });
            // The first star / emoji question is the overall rating: asked first, and it decides the follow-up questions.
            this.driver = this.questions.find(q => ['star_rating', 'emoji_rating'].includes(q.type)) || null;
            this.step = this.driver ? 'rating' : 'welcome';
        },
        t(k) { return (this.strings[this.lang] || this.strings.en)[k] || this.strings.en[k] || k; },
        optLabel(q, o) { const map = { Yes: 'yes', No: 'no', Partially: 'partially', Like: 'like', Dislike: 'dislike', Neutral: 'neutral' }; return ['yes_no','like_dislike'].includes(q.type) && map[o] ? this.t(map[o]) : o; },
        csrf() { return document.querySelector('meta[name=csrf-token]')?.content || ''; },
        url(u) { return u.replace('__S__', this.session); },
        googleHref() { return this.googleUrl + (this.session ? ('?s=' + this.session) : ''); },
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
        // Make sure a feedback session exists before saving anything (start can fail on a bad network / rate limit).
        async ensureSession() {
            if (this.preview || this.session) return;
            const d = await this.post(this.startUrl, { language: this.lang, item_id: this.itemId });
            if (!d.session) throw new Error(d.error || 'Could not start your feedback. Please try again.');
            this.session = d.session;
        },

        /* ---- rating → poor / average / good ---- */
        bucket() {
            const d = this.driver, v = d ? Number(this.answers[d.id]) : 0;
            if (!d || !v) return null;
            const max = d.type === 'emoji_rating' ? 5 : Math.max(3, d.scale || 5);
            const r = (v - 1) / Math.max(1, max - 1);
            return r < 0.4 ? 'poor' : (r <= 0.6 ? 'average' : 'good');
        },
        isPoor() { return this.bucket() === 'poor'; },
        get followUps() {
            const b = this.bucket();
            return this.questions.filter(q => (!this.driver || q.id !== this.driver.id) && (!(q.show_for || []).length || (b !== null && q.show_for.includes(b))));
        },
        rate(n) { this.answers[this.driver.id] = n; this.error = ''; setTimeout(() => this.begin(), 250); },

        /* ---- navigation ---- */
        begin() { this.items.length ? this.step = 'item' : this.startSession(); },
        async startSession() {
            this.error = '';
            try { await this.ensureSession(); }
            catch (e) { this.error = e.message; return; }
            this.qi = 0; this.step = this.followUps.length ? 'questions' : 'final';
        },
        valueOf(q) { return q.type === 'multi_select' ? this.multi[q.id] : this.answers[q.id]; },
        valid(q) {
            const v = this.valueOf(q);
            const empty = v === undefined || v === null || v === '' || (Array.isArray(v) && !v.length);
            if (q.required && empty) { this.error = this.t('required'); return false; }
            if (q.type === 'multi_select' && !empty && q.min_select && v.length < q.min_select) { this.error = `Select at least ${q.min_select}`; return false; }
            if (q.type === 'multi_select' && !empty && q.max_select && v.length > q.max_select) { this.error = `Select up to ${q.max_select}`; return false; }
            this.error = ''; return true;
        },
        pick(q, o) { this.answers[q.id] = o; this.error = ''; if (!q.allow_other) setTimeout(() => this.next(), 250); },
        next() {
            const q = this.followUps[this.qi];
            if (q && !this.valid(q)) return;
            this.qi < this.followUps.length - 1 ? this.qi++ : (this.step = 'final');
        },
        prev() {
            this.error = '';
            if (this.step === 'final' && this.followUps.length) { this.step = 'questions'; this.qi = this.followUps.length - 1; return; }
            if (this.step === 'questions' && this.qi > 0) { this.qi--; return; }
            this.step = this.items.length ? 'item' : (this.driver ? 'rating' : 'welcome');
        },
        // Server rejected one answer (e.g. "answers.12"): open that question so the customer can see and fix it.
        showFieldError(e) {
            const m = /^answers\.(\d+)/.exec(e.field || '');
            if (!m) return false;
            const id = Number(m[1]);
            if (this.driver && this.driver.id === id) { this.step = 'rating'; this.error = e.message; return true; }
            const idx = this.followUps.findIndex(q => q.id === id);
            if (idx < 0) return false;
            this.step = 'questions'; this.qi = idx; this.error = e.message; return true;
        },

        /* ---- saving ---- */
        payload() {
            const a = {};
            const asked = (this.driver ? [this.driver] : []).concat(this.followUps);
            asked.forEach(q => {
                let v = this.valueOf(q);
                v = q.type === 'multi_select' ? (Array.isArray(v) ? v.flat(Infinity).map(String) : []) : (v ?? null);
                a[q.id] = { value: v, other: this.others[q.id] ? String(this.others[q.id]) : null };
            });
            return { answers: a, comments: this.comments };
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
            this.busy = true; this.error = '';
            try { await this.submitAnswers(); await fn(); }
            catch (e) { if (!this.showFieldError(e)) this.error = e.message; }
            this.busy = false;
        },
        // Poor rating "Submit Feedback" and good rating "Submit Review": private feedback only.
        finishPrivately() { this.run(async () => { await this.saveReview('submit'); this.step = 'thanks'; }); },
        // "Write My Own Review": empty editor.
        writeOwn() { this.run(async () => { if (!this.preview) this.post(this.eventUrl, { type: 'write_own', session: this.session }).catch(() => {}); this.review = ''; this.step = 'review'; }); },
        // "Save & Submit on Google Review": AI draft (when available) → editor → copy & open Google.
        saveForGoogle() { this.run(async () => { if (this.aiAvailable && !this.preview) { await this.generate(); } else { this.step = 'review'; } }); },
        async generate() {
            this.busy = true; this.error = '';
            try {
                const d = await this.post(this.url(this.generateUrl), { request_id: crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random() });
                if (d.ok) { this.review = d.review; this.canRegenerate = d.remaining_regenerations > 0; }
                else { this.error = d.error; if (d.code !== 'ai_failed') { this.aiAvailable = false; } }
            } catch (e) { this.error = e.message; }
            this.step = 'review'; this.busy = false;
        },
        async copy() {
            try { await navigator.clipboard.writeText(this.review); this.copied = true; this.copyFailed = false; if (!this.preview) this.post(this.eventUrl, { type: 'copied', session: this.session }).catch(() => {}); return true; }
            catch (e) { this.$refs.review.select(); this.copyFailed = true; return false; }
        },
        // Copy first (needs the tap), save in the background, then go to this business's Google review page.
        submitToGoogle() {
            if (this.review.trim()) this.copy();
            this.saveReview('google', true);
            this.wentToGoogle = true; this.step = 'thanks';
            if (this.preview) return;
            setTimeout(() => { window.location.href = this.googleHref(); }, 600);
        },
    };
}
</script>
@endsection
