<div class="grid gap-3 sm:grid-cols-2">
    <div><label class="label">Name</label><input name="name" required maxlength="120" class="input" value="{{ $t ? $t->name : old('name') }}"></div>
    <div><label class="label">Language</label><select name="language" class="input">@foreach ($languages as $code => $label)<option value="{{ $code }}" @selected(($t ? $t->language : old('language')) === $code)>{{ $label }}</option>@endforeach</select></div>
</div>
<div><label class="label">Message</label><textarea name="body" rows="9" required maxlength="1000" class="input text-sm">{{ $t ? $t->body : old('body') }}</textarea>
    <p class="help">Variables: @foreach (\App\Models\WhatsappTemplate::VARIABLES as $v)<code>{{ '{{'.$v.'}'.'}' }}</code> @endforeach. The review link is required.</p></div>
