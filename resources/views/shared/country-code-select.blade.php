{{--
    Country code dropdown shown next to a mobile number field. India (+91) is selected unless another code is given.
    Params: $name (default "country_code"), $selected, $id, $class, $xModel (Alpine x-model name, optional), $label (aria-label),
    $onchange (optional inline JS).
--}}
@php
    $ccName = $name ?? 'country_code';
    $ccSelected = \App\Support\Mobile::code($selected ?? null);
@endphp
<select name="{{ $ccName }}" @isset($id) id="{{ $id }}" @endisset class="{{ $class ?? 'input' }}" aria-label="{{ $label ?? 'Country code' }}" autocomplete="tel-country-code" @isset($xModel) x-model="{{ $xModel }}" @endisset @isset($onchange) onchange="{{ $onchange }}" @endisset>
    @foreach (\App\Support\Mobile::countries() as $code => $country)
        <option value="{{ $code }}" @selected($ccSelected === (string) $code)>+{{ $code }} {{ $country['name'] }}</option>
    @endforeach
</select>
