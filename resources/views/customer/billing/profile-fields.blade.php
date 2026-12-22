@php $states = $states ?? \App\Support\Gstin::STATES; @endphp
<form method="POST" action="{{ $action }}" class="mt-4 space-y-4" x-data="{ reg: {{ old('is_registered', $profile->is_registered) ? 'true' : 'false' }}, country: @js((string) old('country', $profile->country ?: 'India')), get india() { const c = (this.country || '').trim().toLowerCase(); return c === '' || ['india', 'bharat', 'in', 'ind'].includes(c); } }">@csrf @if ($method === 'PUT') @method('PUT') @endif
    @if ($returnTo)<input type="hidden" name="return_to" value="{{ $returnTo }}">@endif
    {{-- Outside India (21 Dec 2026): no GSTIN, typed state, any postal code; GST place of supply "96 – Other Country". --}}
    <label x-show="india" class="flex items-center gap-2 text-sm"><input type="hidden" name="is_registered" value="0"><input type="checkbox" name="is_registered" value="1" x-model="reg" class="rounded"> GST-registered business (B2B invoice)</label>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Customer / business name (on the invoice)</label><input name="legal_name" required class="input" value="{{ old('legal_name', $profile->legal_name) }}"></div>
        <div><label class="label">Contact person name</label><input name="contact_name" maxlength="120" class="input" value="{{ old('contact_name', $profile->contact_name) }}"></div>
    </div>
    <div x-show="reg && india" x-cloak><label class="label">GSTIN</label><input name="gstin" maxlength="15" class="input uppercase" value="{{ old('gstin', $profile->gstin) }}" :disabled="! india"></div>
    <div><label class="label">Billing address</label><input name="address" required class="input" value="{{ old('address', $profile->address) }}"></div>
    <div class="grid gap-4 sm:grid-cols-4">
        <div><label class="label">Country</label><input name="country" x-model="country" maxlength="80" class="input" placeholder="India"></div>
        <div><label class="label">City</label><input name="city" required class="input" value="{{ old('city', $profile->city) }}"></div>
        <div x-show="india"><label class="label">State</label><select name="state_code" class="input" :disabled="! india">@foreach ($states as $c => $s)<option value="{{ $c }}" @selected(old('state_code', $profile->state_code ?? '24') == $c)>{{ $s }}</option>@endforeach</select></div>
        <div x-show="! india" x-cloak><label class="label">State / region</label><input name="state" maxlength="100" class="input" value="{{ old('state', $profile->state_code === '96' ? $profile->state : '') }}" :disabled="india" disabled></div>
        <div><label class="label" x-text="india ? 'PIN code' : 'Postal code'">PIN code</label><input name="pin_code" required maxlength="10" class="input" value="{{ old('pin_code', $profile->pin_code) }}"></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Billing email</label><input name="email" type="email" required class="input" value="{{ old('email', $profile->email ?? auth('web')->user()?->email) }}"></div>
        <div><label class="label">Mobile</label><input name="mobile" class="input" value="{{ old('mobile', $profile->mobile ?? auth('web')->user()?->mobile) }}"></div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_default" value="0"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $profile->is_default)) class="rounded"> Use as default</label>
    <p class="help" x-show="! india" x-cloak>Outside India: GST is charged as IGST (place of supply "Other Country").</p>
    <button class="btn-primary">Save</button>
</form>
