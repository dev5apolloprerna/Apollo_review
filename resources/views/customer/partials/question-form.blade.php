<form method="POST" action="{{ $action }}" class="mt-3 space-y-3" x-data="{ type: @js(old('type', $q->type)) }">@csrf @if ($method === 'PUT') @method('PUT') @endif
    <div><label class="label">Question</label><input name="title" required maxlength="300" class="input" value="{{ old('title', $q->title) }}"></div>
    <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="label">Type</label>
            <select name="type" x-model="type" class="input">@foreach (config('apollo.question_types') as $t)<option value="{{ $t }}">{{ label($t) }}</option>@endforeach</select></div>
        <div x-show="type === 'star_rating'"><label class="label">Rating scale</label><input type="number" name="scale" min="3" max="10" value="{{ $q->scale ?: 5 }}" class="input"></div>
    </div>
    <div x-show="['single_select','multi_select','dropdown'].includes(type)">
        <label class="label">Answer options (one per line)</label>
        <textarea name="options_text" rows="4" class="input">{{ implode("\n", (array) $q->options) }}</textarea>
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
    <div><label class="label">Help text</label><input name="help_text" value="{{ $q->help_text }}" class="input"></div>
    <div class="flex gap-4 text-sm">
        <label class="flex items-center gap-2"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1" @checked($q->is_required) class="rounded"> Required</label>
        <label class="flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($q->is_active ?? true) class="rounded"> Active</label>
    </div>
    <p class="help">Keep options balanced (positive, neutral and negative) so every customer can answer honestly.</p>
    <button class="btn-primary btn-sm">{{ $method === 'PUT' ? 'Save question' : 'Add question' }}</button>
</form>
