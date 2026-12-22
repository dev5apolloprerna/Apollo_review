@extends('layouts.admin')
@section('title', ($section ?? null) ? 'Subscription Management' : 'System Settings')
@section('content')
<h1 class="h1 mb-4">{{ ($section ?? null) ? $section['title'] : 'Commercial & system settings' }}</h1>
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">@csrf @method('PUT')
    @if ($section ?? null)
        {{-- Only these groups are saved, so settings that are not on this page keep their values. --}}
        @foreach (array_keys($groups) as $g)<input type="hidden" name="_groups[]" value="{{ $g }}">@endforeach
    @endif
    @foreach ($groups as $group => $items)
        <div class="card">
            <h2 class="h2">{{ $group }}</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($items as $key => $def)
                    @php [$label, $type] = $def; $restricted = $def[3] ?? false; $name = str_replace('.', '__', $key); $v = $values[$key]; $disabled = $restricted && ! $canRestricted; @endphp
                    <div class="{{ $type === 'json' ? 'md:col-span-2' : '' }}">
                        <label class="label">{{ $label }} @if ($restricted)<span class="badge-amber">Statutory</span>@endif</label>
                        @switch($type)
                            @case('bool')<input type="hidden" name="{{ $name }}" value="0" @disabled($disabled)><input type="checkbox" name="{{ $name }}" value="1" @checked($v) @disabled($disabled) class="rounded">@break
                            @case('money')<input name="{{ $name }}" value="{{ rupees((int) $v) }}" @disabled($disabled) class="input"><p class="help">Rupees</p>@break
                            @case('intlist')<input name="{{ $name }}" value="{{ implode(',', (array) $v) }}" @disabled($disabled) class="input">@break
                            @case('json')<textarea name="{{ $name }}" rows="6" @disabled($disabled) class="input font-mono text-xs">{{ json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</textarea>@break
                            @default<input name="{{ $name }}" value="{{ $v }}" @disabled($disabled) class="input">
                        @endswitch
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
    <button class="btn-primary">Save settings</button>
</form>
<p class="mt-4 text-sm text-slate-500">@if ($section ?? null)All other settings are in <a href="{{ route('admin.settings.index') }}" class="text-brand-700 hover:underline">System Settings</a>. @endif Plans, WhatsApp packages and coupons are managed in Subscription Management; GST categories in Finance & Tax; the acrylic stand in Catalogue. Changing a price never alters already-paid subscriptions (each purchase stores an immutable snapshot).</p>
@endsection
