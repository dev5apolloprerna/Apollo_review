<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $title }}</title>@include('pdf.styles')<style>body{font-size:8px} th,td{padding:3px}</style></head>
<body>
<h1>{{ $title }}</h1>
<p class="muted">Apollo Review · generated {{ now()->format('d M Y H:i') }} · filters: {{ json_encode($filters) }}</p>
@foreach ($sheets as $name => $rows)
    <h3 class="mt">{{ $name }} ({{ count($rows) }} rows)</h3>
    @if ($rows)
        @php $cols = array_keys($rows[0]); $shown = array_slice($rows, 0, 500); @endphp
        <table class="grid"><thead><tr>@foreach ($cols as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
            @foreach ($shown as $r)<tr>@foreach ($cols as $c)<td class="{{ is_numeric($r[$c] ?? null) ? 'r' : '' }}">{{ is_float($r[$c] ?? null) ? number_format($r[$c], 2) : ($r[$c] ?? '') }}</td>@endforeach</tr>@endforeach
            <tr>@foreach ($cols as $i => $c)<td class="r b">{{ $i === 0 ? 'TOTAL' : (collect($rows)->every(fn ($r) => is_numeric($r[$c] ?? null) || ($r[$c] ?? null) === null) && ! str_contains(strtolower($c), 'rate') && ! str_contains(strtolower($c), 'id') ? number_format(collect($rows)->sum($c), 2) : '') }}</td>@endforeach</tr>
        </tbody></table>
        @if (count($rows) > 500)<p class="muted">Showing first 500 rows — use the XLSX export for the full data.</p>@endif
    @else<p class="muted">No data.</p>@endif
@endforeach
</body></html>
