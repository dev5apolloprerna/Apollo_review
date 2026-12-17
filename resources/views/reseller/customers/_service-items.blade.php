{{-- Products & services rows, same design as the business owner's "Products & services" step. A comma starts a new row. --}}
@once
    @push('head')
    <style>
        .mr-item { display: grid; grid-template-columns: minmax(0,1fr) 122px 42px 42px; gap: 8px; align-items: center; padding: 8px; margin-bottom: 8px; border: 1px solid #EADDD7; border-radius: 12px; background: #FAF5F0; }
        .mr-item .input { min-height: 44px; }
        .mr-item .btn-secondary { width: 42px; height: 44px; padding: 0 !important; font-size: 18px; }
        .mr-item .mr-item-remove:hover { color: #9E2444 !important; background: #F8E4E6 !important; }
        .mr-item-add { border-style: dashed !important; background: #FAF5F0 !important; }
        @media (max-width: 600px) {
            .mr-item { grid-template-columns: minmax(0,1fr) 42px 42px; }
            .mr-item input.input { grid-column: 1 / -1; }
        }
    </style>
    @endpush
@endonce
<div x-data="{
    items: @js(array_values($items)),
    focus(i) { this.$nextTick(() => this.$refs.rows.querySelectorAll('input[data-name]')[i]?.focus()) },
    add(i, type = 'service') { this.items.splice(i, 0, { id: null, name: '', type }); this.focus(i) },
    {{-- 'Haircut, Facial' in one row becomes one row per name; the first keeps the row's saved id. --}}
    split(i, text) {
        if (! /[,\r\n]/.test(text)) { this.items[i].name = text.trimStart(); return; }
        const row = this.items[i], typing = /[,\r\n]\s*$/.test(text);
        const names = text.split(/[,\r\n]+/).map(n => n.trim()).filter(Boolean);
        if (! names.length) { row.name = ''; return; }
        row.name = names[0];
        const more = names.slice(1).map(name => ({ id: null, name, type: row.type }));
        if (typing) more.push({ id: null, name: '', type: row.type });
        this.items.splice(i + 1, 0, ...more);
        this.focus(i + more.length);
    },
    paste(i, e) {
        const text = e.clipboardData.getData('text');
        if (! /[,\r\n]/.test(text)) return;
        e.preventDefault();
        const el = e.target;
        this.split(i, el.value.slice(0, el.selectionStart) + text.trim() + el.value.slice(el.selectionEnd));
    },
}">
    <div x-ref="rows">
        <template x-for="(it, i) in items" :key="i">
            <div class="mr-item">
                <input type="hidden" :name="`items[${i}][id]`" :value="it.id">
                <input :name="`items[${i}][name]`" x-model="it.name" data-name class="input" placeholder="Name" aria-label="Name" autocomplete="off"
                       @input="split(i, $event.target.value)" @paste="paste(i, $event)" @keydown.enter.prevent="add(i + 1, it.type)">
                <select :name="`items[${i}][type]`" x-model="it.type" class="input" aria-label="Type"><option value="service">Service</option><option value="product">Product</option></select>
                <button type="button" @click="i > 0 && ([items[i-1], items[i]] = [items[i], items[i-1]])" class="btn-secondary btn-sm" aria-label="Move up">&#8593;</button>
                <button type="button" @click="items.splice(i, 1)" class="btn-secondary btn-sm mr-item-remove" aria-label="Remove">&#10005;</button>
            </div>
        </template>
    </div>
    <button type="button" @click="add(items.length)" class="btn-secondary btn-sm mr-item-add mt-2">+ Add product or service</button>
</div>
