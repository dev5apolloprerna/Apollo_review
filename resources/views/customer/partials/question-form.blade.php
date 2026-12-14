@php
    // Several question forms can be on one page: only the form that was submitted gets its old input back.
    $formKey = $q->exists ? (string) $q->id : 'new';
    $useOld = (string) (old('_question') ?? 'new') === $formKey;
    $o = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
@endphp
<form method="POST" action="{{ $action }}" class="mt-3 space-y-3" x-data="{ type: @js($o('type', $q->type)) }">@csrf @if ($method === 'PUT') @method('PUT') @endif
    <input type="hidden" name="_question" value="{{ $formKey }}">
    <div><label class="label">Question</label><input name="title" required maxlength="300" class="input" value="{{ $o('title', $q->title) }}"></div>
    <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="label">Type</label>
            <select name="type" x-model="type" class="input">@foreach (config('apollo.question_types') as $t)<option value="{{ $t }}">{{ label($t) }}</option>@endforeach</select></div>
        <div x-show="type === 'star_rating'"><label class="label">Rating scale</label><input type="number" name="scale" min="3" max="10" value="{{ $q->scale ?: 5 }}" class="input"></div>
    </div>
    <div x-show="['single_select','multi_select','dropdown'].includes(type)">
        <label class="label">Answer options (one per line)</label>
        <textarea name="options_text" rows="4" class="input" placeholder="One answer option per line">{{ $o('options_text', implode("\n", (array) $q->options)) }}</textarea>
        <label class="mt-2 flex items-center gap-2 text-sm"><input type="hidden" name="allow_other" value="0"><input type="checkbox" name="allow_other" value="1" @checked($q->allow_other) class="rounded"> Allow “Other” with a text box</label>
    </div>
    <div x-show="type === 'multi_select'" class="grid grid-cols-2 gap-3">
        <div><label class="label">Min selections</label><input type="number" name="min_select" min="1" value="{{ $q->min_select }}" class="input"></div>
        <div><label class="label">Max selections</label><input type="number" name="max_select" min="1" value="{{ $q->max_select }}" class="input"></div>
    </div>
    <div x-show="['like_dislike','yes_no'].includes(type)"><label class="flex items-center gap-2 text-sm"><input type="hidden" name="allow_neutral" value="0"><input type="checkbox" name="allow_neutral" value="1" @checked($q->allow_neutral) class="rounded"> Include a neutral / “partially” option</label></div>
    <div x-show="['short_text','long_text'].includes(type)" class="grid grid-cols-2 gap-3">
        <div><label class="label">Placeholder</label><input name="placeholder" value="{{ $q->placeholder }}" class="input"></div>
        <div><label class="label">Character limit</label><input type="number" name="max_chars" value="{{ $q->max_chars }}" class="input"></div>
    </div>
    @php $showFor = (array) $o('show_for', $q->show_for ?? []); @endphp
    <fieldset class="rounded-lg border border-slate-200 p-3">
        <legend class="px-1 text-sm font-medium text-slate-700">Ask this question when the overall rating is</legend>
        <div class="mt-1 flex flex-wrap gap-2 text-sm">
            @foreach ([['poor', 'Poor', '1–2★', 'peer-checked:bg-rose-100 peer-checked:text-rose-800 peer-checked:ring-rose-300'], ['average', 'Average', '3★', 'peer-checked:bg-amber-100 peer-checked:text-amber-800 peer-checked:ring-amber-300'], ['good', 'Good', '4–5★', 'peer-checked:bg-emerald-100 peer-checked:text-emerald-800 peer-checked:ring-emerald-300']] as [$val, $name, $range, $cls])
                <label class="cursor-pointer"><input type="checkbox" name="show_for[]" value="{{ $val }}" @checked(in_array($val, $showFor, true)) class="peer sr-only">
                    <span class="inline-block rounded-full px-3 py-1 ring-1 ring-slate-200 {{ $cls }}">{{ $name }} <span class="opacity-60">{{ $range }}</span></span></label>
            @endforeach
        </div>
        <p class="help mt-2">Leave all unticked to ask <strong>everyone</strong>. Ticked = only customers whose answer to the <strong>first star / emoji rating question</strong> is in that range (ranges adjust for 10-star scales). Place these questions <em>after</em> the rating question.</p>
    </fieldset>
    <div><label class="label">Help text</label><input name="help_text" value="{{ $q->help_text }}" class="input"></div>
    <div class="flex gap-4 text-sm">
        <label class="flex items-center gap-2"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1" @checked($q->is_required) class="rounded"> Required</label>
        <label class="flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($q->is_active ?? true) class="rounded"> Active</label>
    </div>
    <p class="help">Keep options balanced (positive, neutral and negative) so every customer can answer honestly.</p>
    <button class="btn-primary btn-sm">{{ $method === 'PUT' ? 'Save question' : 'Add question' }}</button>
</form>
