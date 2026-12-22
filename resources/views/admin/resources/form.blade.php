@extends('layouts.admin')
@section('title', ($row->exists ? 'Edit ' : 'New ').$r['label'])
@section('content')
<a href="{{ route('admin.resources.index', $r['key']) }}" class="text-sm text-brand-700">← {{ $r['label'] }}</a>
<form method="POST" action="{{ $row->exists ? route('admin.resources.update', [$r['key'], $row->id]) : route('admin.resources.store', $r['key']) }}" enctype="multipart/form-data" class="card mt-2 max-w-4xl space-y-4">@csrf @if ($row->exists) @method('PUT') @endif
    <h1 class="h1">{{ $row->exists ? 'Edit' : 'New' }} — {{ $r['label'] }}</h1>
    <div class="grid gap-4 md:grid-cols-2">
    @foreach ($r['fields'] as $name => $f)
        @php
            [$type, $label] = $f;
            $locked = $row->exists && ($f[4] ?? null) === 'create_only';
            $value = old($name, $row->{$name});
            $wide = in_array($type, ['textarea', 'html', 'json', 'lines'], true);
            $options = isset($f[3]) ? (is_callable($f[3]) ? ($f[3])() : $f[3]) : [];
        @endphp
        <div class="{{ $wide ? 'md:col-span-2' : '' }}">
            <label class="label">{{ $label }} @if ($locked)<span class="badge-gray">locked after creation</span>@endif</label>
            @switch($type)
                @case('bool')<input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="1" @checked($value) class="rounded">@break
                @case('textarea')<textarea name="{{ $name }}" rows="4" @disabled($locked) class="input">{{ $value }}</textarea>@break
                @case('html')<textarea name="{{ $name }}" rows="12" @disabled($locked) class="input font-mono text-xs">{{ $value }}</textarea><p class="help">HTML is sanitised on save.</p>@break
                @case('json')<textarea name="{{ $name }}" rows="12" @disabled($locked) class="input font-mono text-xs">{{ is_array($value) ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $value }}</textarea>@break
                @case('lines')<textarea name="{{ $name }}" rows="5" @disabled($locked) class="input">{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>@break
                @case('tags')<input name="{{ $name }}" value="{{ is_array($value) ? implode(', ', $value) : $value }}" @disabled($locked) class="input">@break
                @case('money')<input name="{{ $name }}" value="{{ $value === null || $value === '' ? '' : (is_numeric($value) && ! old($name) ? rupees((int) $value) : $value) }}" @disabled($locked) class="input" placeholder="0.00">@break
                @case('select')<select name="{{ $name }}" @disabled($locked) class="input"><option value="">—</option>@foreach ($options as $k => $l)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $l }}</option>@endforeach</select>@break
                @case('date')<input type="date" name="{{ $name }}" value="{{ $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value }}" @disabled($locked) class="input">@break
                @case('datetime')<input type="datetime-local" name="{{ $name }}" value="{{ $value instanceof \DateTimeInterface ? $value->format('Y-m-d\TH:i') : $value }}" @disabled($locked) class="input">@break
                @case('image')@case('file')@if ($value)<div class="mb-1 text-xs text-slate-500">Current: {{ $value }}</div>@endif<input type="file" name="{{ $name }}" class="text-sm">@break
                @default<input name="{{ $name }}" value="{{ $value }}" @disabled($locked) class="input" @if ($type === 'int' || $type === 'decimal') inputmode="decimal" @endif>
            @endswitch
        </div>
    @endforeach
    </div>
    @php
        $canDelete = $row->exists && ($r['deletable'] ?? false);
        $deleteBlocked = $canDelete && isset($r['delete_blocked']) ? $r['delete_blocked']($row) : null;
    @endphp
    {{-- Save and Delete in one row at the bottom of the card. Delete posts the separate form below (forms cannot be nested). --}}
    <div class="mr-form-actions">
        <button class="btn-primary">Save</button>
        @if ($canDelete)
            <div class="mr-delete-wrap">
                @if ($deleteBlocked)
                    <span class="mr-delete-note">{{ $deleteBlocked }}</span>
                    <button type="button" class="mr-btn-delete" disabled title="{{ $deleteBlocked }}">🗑 Delete</button>
                @else
                    <button type="submit" form="delete-record" class="mr-btn-delete">🗑 Delete</button>
                @endif
            </div>
        @endif
    </div>
</form>
@if ($canDelete && ! $deleteBlocked)
    <form id="delete-record" method="POST" action="{{ route('admin.resources.destroy', [$r['key'], $row->id]) }}" data-confirm="Delete “{{ $row->name ?? $row->title ?? $row->code ?? 'this record' }}” permanently? This cannot be undone.">@csrf @method('DELETE')</form>
@endif
<style>
    .mr-form-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-top: 16px; border-top: 1px solid var(--mr-border, #EADDD7); }
    .mr-delete-wrap { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 10px; margin-left: auto; }
    .mr-delete-note { max-width: 28rem; font-size: 12px; line-height: 1.4; color: #64748b; text-align: right; }
    .mr-btn-delete { display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 10px; border: 1px solid #FCA5A5; background: #FFF5F5; color: #B91C1C; font-size: 14px; font-weight: 600; cursor: pointer; transition: background .15s, color .15s, border-color .15s; }
    .mr-btn-delete:hover:not(:disabled) { background: #B91C1C; border-color: #B91C1C; color: #fff; }
    .mr-btn-delete:focus-visible { outline: 3px solid #FECACA; outline-offset: 2px; }
    .mr-btn-delete:disabled { opacity: .55; cursor: not-allowed; }
</style>
@endsection
