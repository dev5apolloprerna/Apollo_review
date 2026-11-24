@extends('layouts.base', ['noindex' => true])
@section('title', $profile->name)

{{--
  Public, login-free, mobile-first review flow.
  - No review gating: Google is reachable from every step, regardless of answers.
  - AI draft is optional; the customer edits it and posts it themselves on Google, choosing their own stars.
  - No payment messaging is ever shown here.
--}}
@section('body')
@php
    $strings = \App\View\QrStrings::all();
    $config = [
        'startUrl' => route('qr.start', $campaign->public_id),
        'answersUrl' => route('qr.submit', [$campaign->public_id, '__S__']),
        'generateUrl' => route('qr.generate', [$campaign->public_id, '__S__']),
        'eventUrl' => route('qr.event', $campaign->public_id),
        'googleUrl' => $googleUrl,
        'aiAvailable' => $aiAvailable,
        'questions' => $questions,
        'items' => $items,
        'strings' => $strings,
        'languages' => $languages,
        'preview' => $preview ?? false,
        'defaultLang' => $profile->preferred_language ?: 'en',
    ];
@endphp
<div class="min-h-full bg-slate-100" style="--brand: {{ $campaign->brand_color }}">
<div x-data="qrFlow(@js($config))" x-cloak class="mx-auto flex min-h-screen max-w-md flex-col bg-white shadow-sm">
    @if ($preview ?? false)<div class="bg-amber-100 px-4 py-2 text-center text-xs text-amber-800">Preview mode — responses are not saved.</div>@endif
    <header class="px-5 pb-4 pt-6 text-center" style="background: color-mix(in srgb, var(--brand) 10%, white)">
        @if ($profile->logo_path)<img src="{{ asset('storage/'.$profile->logo_path) }}" alt="{{ $profile->name }} logo" class="mx-auto mb-2 h-16 w-16 rounded-full object-cover ring-2 ring-white">@endif
        <h1 class="text-xl font-bold text-slate-900">{{ $profile->name }}</h1>
        <div class="mt-2 flex justify-center gap-1" role="group" aria-label="Language">
            <template x-for="(name, code) in languages" :key="code">
                <button @click="lang = code" class="rounded-full px-3 py-1 text-xs" :class="lang === code ? 'text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200'" :style="lang === code ? 'background: var(--brand)' : ''" x-text="name"></button>
            </template>
        </div>
    </header>

    <div class="flex-1 px-5 py-6">
        @unless ($collecting)
            <p class="text-center text-slate-600" x-text="t('closed')"></p>
        @else
        {{-- 1. Welcome --}}
        <section x-show="step === 'welcome'">
            @if ($campaign->welcome_message)
                <p class="text-center text-lg text-slate-700">{{ $campaign->welcome_message }}</p>
            @else
                <p class="text-center text-lg text-slate-700" x-text="t('welcome')"></p>
            @endif
            <button @click="begin()" class="btn mt-8 w-full py-3 text-base text-white" style="background: var(--brand)" x-text="t('start')"></button>
        </section>

        {{-- 2. Product / service --}}
        <section x-show="step === 'item'">
            <h2 class="text-lg font-semibold" x-text="t('choose_item')"></h2>
            <div class="mt-4 grid gap-2">
                <template x-for="item in items" :key="item.id">
                    <button @click="itemId = item.id; startSession()" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200 hover:ring-2" :class="itemId === item.id && 'ring-2'" x-text="item.name"></button>
                </template>
            </div>
            <button @click="itemId = null; startSession()" class="mt-4 text-sm text-slate-500 underline" x-text="t('skip')"></button>
        </section>

        {{-- 3. Questions (one at a time) --}}
        <section x-show="step === 'questions'">
            <div class="mb-4 h-1.5 w-full rounded-full bg-slate-100"><div class="h-1.5 rounded-full transition-all" style="background: var(--brand)" :style="`width: ${Math.round(100 * (qi + 1) / (questions.length + 1))}%`"></div></div>
            <template x-for="(q, idx) in questions" :key="q.id">
                <div x-show="qi === idx">
                    <h2 class="text-lg font-semibold" x-text="q.title"></h2>
                    <p class="muted mt-1" x-show="q.help_text" x-text="q.help_text"></p>
                    <div class="mt-4">
                        <template x-if="['single_select','like_dislike','yes_no'].includes(q.type)">
                            <div class="grid gap-2">
                                <template x-for="o in q.options" :key="o"><button @click="answers[q.id] = o; autoNext(q)" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200" :class="answers[q.id] === o && 'ring-2 font-semibold'" x-text="optLabel(q, o)"></button></template>
                                <template x-if="q.allow_other"><button @click="answers[q.id] = '__other'" class="rounded-xl px-4 py-3 text-left ring-1 ring-slate-200" :class="answers[q.id] === '__other' && 'ring-2'" x-text="t('other')"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'multi_select'">
                            <div class="grid gap-2">
                                <template x-for="o in q.options.concat(q.allow_other ? ['__other'] : [])" :key="o">
                                    <label class="flex items-center gap-3 rounded-xl px-4 py-3 ring-1 ring-slate-200"><input type="checkbox" :value="o" x-model="multi[q.id]" class="rounded"><span x-text="o === '__other' ? t('other') : o"></span></label>
                                </template>
                            </div>
                        </template>
                        <template x-if="q.type === 'dropdown'">
                            <select x-model="answers[q.id]" class="input"><option value="" x-text="t('select')"></option><template x-for="o in q.options" :key="o"><option :value="o" x-text="o"></option></template><template x-if="q.allow_other"><option value="__other" x-text="t('other')"></option></template></select>
                        </template>
                        <template x-if="q.type === 'star_rating'">
                            <div class="flex justify-center gap-1 text-4xl" role="radiogroup">
                                <template x-for="n in q.options" :key="n"><button @click="answers[q.id] = n; autoNext(q)" :aria-label="n" :class="(answers[q.id] || 0) >= n ? 'text-amber-400' : 'text-slate-300'">★</button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'emoji_rating'">
                            <div class="flex justify-between text-4xl">
                                <template x-for="(e, i) in q.options" :key="i"><button @click="answers[q.id] = i + 1; autoNext(q)" class="rounded-full p-1" :class="answers[q.id] === i + 1 ? 'ring-2 ring-offset-2' : 'opacity-70'" x-text="e"></button></template>
                            </div>
                        </template>
                        <template x-if="q.type === 'short_text'"><input x-model="answers[q.id]" :maxlength="q.max_chars || 200" :placeholder="q.placeholder || ''" class="input"></template>
                        <template x-if="q.type === 'long_text'"><textarea x-model="answers[q.id]" rows="4" :maxlength="q.max_chars || 500" :placeholder="q.placeholder || ''" class="input"></textarea></template>
                        <template x-if="q.allow_other && (answers[q.id] === '__other' || (multi[q.id] || []).includes('__other'))">
                            <input x-model="others[q.id]" :placeholder="t('other_ph')" maxlength="200" class="input mt-3">
                        </template>
                        <p class="mt-2 text-sm text-rose-600" x-show="error" x-text="error"></p>
                    </div>
                </div>
            </template>
            <div x-show="qi === questions.length">
                <h2 class="text-lg font-semibold" x-text="t('comments')"></h2>
                <textarea x-model="comments" rows="4" maxlength="1000" :placeholder="t('comments_ph')" class="input mt-4"></textarea>
                <p class="mt-3 text-xs text-slate-400" x-show="aiAvailable" x-text="t('privacy')"></p>
            </div>
            <div class="mt-6 flex gap-2">
                <button @click="prev()" class="btn-secondary flex-1" x-text="t('back')"></button>
                <button x-show="qi < questions.length" @click="next()" class="btn flex-1 text-white" style="background: var(--brand)" x-text="t('next')"></button>
            </div>
            <div x-show="qi === questions.length" class="mt-4 grid gap-2">
                <button x-show="aiAvailable" @click="submit(true)" :disabled="busy" class="btn w-full py-3 text-white" style="background: var(--brand)" x-text="busy ? t('generating') : t('generate')"></button>
                <button @click="submit(false)" :disabled="busy" class="btn-secondary w-full py-3" x-text="t('write_own')"></button>
                <p class="text-center text-xs text-slate-500" x-show="!aiAvailable" x-text="t('no_ai')"></p>
            </div>
        </section>

        {{-- 4. Review preview / own review --}}
        <section x-show="step === 'review'">
            <h2 class="text-lg font-semibold" x-text="t('preview')"></h2>
            <p class="muted mt-1" x-text="t('preview_help')"></p>
            <textarea x-model="review" x-ref="review" rows="8" class="input mt-4 text-base"></textarea>
            <p class="mt-2 text-sm text-rose-600" x-show="error" x-text="error"></p>
            <div class="mt-4 grid gap-2">
                <button x-show="googleUrl" @click="copyAndGo()" class="btn w-full py-3 text-white" style="background: var(--brand)" x-text="t('copy_go')"></button>
                <div class="grid grid-cols-2 gap-2">
                    <button @click="copy()" class="btn-secondary" x-text="copied ? t('copied') : t('copy')"></button>
                    <button x-show="aiAvailable && canRegenerate" @click="generate()" :disabled="busy" class="btn-secondary" x-text="busy ? t('generating') : t('regenerate')"></button>
                </div>
                <p class="text-center text-xs text-slate-500" x-text="t('google_steps')"></p>
                <p class="text-center text-xs text-amber-600" x-show="copyFailed" x-text="t('manual_copy')"></p>
            </div>
        </section>
        @endunless
    </div>

    <footer class="border-t px-5 py-4 text-center">
        <a x-show="googleUrl" :href="googleUrl + (session ? ('?s=' + session) : '')" target="_blank" rel="noopener" class="text-sm font-medium text-slate-600 underline" x-text="t('direct')"></a>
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
        init() { this.questions.forEach(q => { if (q.type === 'multi_select') this.multi[q.id] = []; }); },
        t(k) { return (this.strings[this.lang] || this.strings.en)[k] || this.strings.en[k] || k; },
        optLabel(q, o) { const map = { Yes: 'yes', No: 'no', Partially: 'partially', Like: 'like', Dislike: 'dislike', Neutral: 'neutral' }; return ['yes_no','like_dislike'].includes(q.type) && map[o] ? this.t(map[o]) : o; },
        csrf() { return document.querySelector('meta[name=csrf-token]').content; },
        async post(url, body) {
            const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf() }, body: JSON.stringify(body) });
            const data = await r.json().catch(() => ({}));
            if (r.status === 422) { throw new Error(Object.values(data.errors || {})[0]?.[0] || this.t('required')); }
            if (!r.ok && !data.error) throw new Error('Something went wrong. Please try again.');
            return data;
        },
        begin() { this.items.length ? this.step = 'item' : this.startSession(); },
        async startSession() {
            if (this.preview) { this.step = 'questions'; return; }
            try { const d = await this.post(this.startUrl, { language: this.lang, item_id: this.itemId }); this.session = d.session; this.step = 'questions'; }
            catch (e) { this.error = e.message; this.step = 'questions'; }
        },
        valueOf(q) { return q.type === 'multi_select' ? this.multi[q.id] : this.answers[q.id]; },
        valid(q) {
            const v = this.valueOf(q);
            const empty = v === undefined || v === null || v === '' || (Array.isArray(v) && !v.length);
            if (q.required && empty) { this.error = this.t('required'); return false; }
            if (q.type === 'multi_select' && !empty && ((q.min_select && v.length < q.min_select) || (q.max_select && v.length > q.max_select))) { this.error = `Select ${q.min_select || 1}–${q.max_select || q.options.length}`; return false; }
            this.error = ''; return true;
        },
        autoNext(q) { if (!q.allow_other) setTimeout(() => this.next(), 250); },
        next() { const q = this.questions[this.qi]; if (q && !this.valid(q)) return; this.qi++; },
        prev() { this.error = ''; this.qi > 0 ? this.qi-- : (this.step = this.items.length ? 'item' : 'welcome'); },
        payload() {
            const a = {};
            this.questions.forEach(q => { const v = this.valueOf(q); a[q.id] = { value: v ?? null, other: this.others[q.id] || null }; });
            return { answers: a, comments: this.comments };
        },
        async submit(withAi) {
            if (this.preview) { this.step = 'review'; return; }
            this.busy = true; this.error = '';
            try {
                const d = await this.post(this.answersUrl.replace('__S__', this.session), this.payload());
                this.aiAvailable = d.ai_available;
                if (withAi && this.aiAvailable) { await this.generate(); } else { this.post(this.eventUrl, { type: 'write_own', session: this.session }); this.step = 'review'; }
            } catch (e) { this.error = e.message; }
            this.busy = false;
        },
        async generate() {
            this.busy = true; this.error = '';
            try {
                const d = await this.post(this.generateUrl.replace('__S__', this.session), { request_id: crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random() });
                if (d.ok) { this.review = d.review; this.canRegenerate = d.remaining_regenerations > 0; }
                else { this.error = d.error; if (d.code !== 'ai_failed') { this.aiAvailable = false; } }
            } catch (e) { this.error = e.message; }
            this.step = 'review'; this.busy = false;
        },
        async copy() {
            try { await navigator.clipboard.writeText(this.review); this.copied = true; this.copyFailed = false; if (!this.preview) this.post(this.eventUrl, { type: 'copied', session: this.session }); return true; }
            catch (e) { this.$refs.review.select(); this.copyFailed = true; return false; }
        },
        async copyAndGo() {
            if (this.review.trim()) await this.copy();
            window.open(this.googleUrl + (this.session ? ('?s=' + this.session) : ''), '_blank', 'noopener');
        },
    };
}
</script>
@endsection
