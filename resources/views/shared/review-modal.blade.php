{{--
    "View full review" popup for the Feedback & Reviews lists (business and admin).
    A row button dispatches  open-review  with the review's page URL; the popup loads that page's detail part
    (same content as the full page: customer, rating, every answer, full review text, AI drafts, activity) without leaving the list.
    The full page itself still works for direct links and when JavaScript is off.
--}}
<div x-data="{
        html: '', url: '', loading: false, failed: false,
        async load(url) {
            this.url = url; this.html = ''; this.failed = false; this.loading = true;
            this.$refs.dialog.showModal();
            try {
                const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin', cache: 'no-store' });
                if (!r.ok) throw new Error(r.status);
                this.html = await r.text();
            } catch (e) { this.failed = true; } finally { this.loading = false; }
        },
    }" @open-review.window="load($event.detail.url)">
    <dialog x-ref="dialog" class="m-auto rounded-2xl bg-slate-50 p-0 shadow-xl backdrop:bg-black/50" style="width: calc(100% - 1.5rem); max-width: 72rem; max-height: calc(100vh - 1.5rem); overflow-y: auto" aria-labelledby="review-modal-title" @click.self="$el.close()" @close="html = ''">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
            <h2 id="review-modal-title" class="h2">Full review</h2>
            <div class="flex items-center gap-3">
                <a :href="url" class="hidden text-sm text-brand-700 hover:underline sm:inline">Open as page</a>
                <button type="button" class="px-2 text-2xl leading-none text-slate-500" aria-label="Close" @click="$refs.dialog.close()">&times;</button>
            </div>
        </div>
        <div class="p-4 text-left sm:p-6">
            <p x-show="loading" class="py-10 text-center text-sm text-slate-500">Loading…</p>
            <p x-show="failed" x-cloak class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">The review could not be loaded. <a :href="url" class="underline">Open it as a page</a>.</p>
            <div x-html="html"></div>
        </div>
    </dialog>
</div>
