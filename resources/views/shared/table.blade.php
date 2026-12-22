{{-- Generic data table. $rows: iterable|paginator; $columns: [label => fn($row) => string|HtmlString]; $link: optional fn($row) => url --}}
<div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
    <table class="table">
        <thead><tr>@foreach ($columns as $label => $_)<th>{{ $label }}</th>@endforeach @isset($link)<th></th>@endisset</tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $row)
                <tr class="hover:bg-slate-50">
                    @foreach ($columns as $fn)<td>{{ $fn($row) }}</td>@endforeach
                    @isset($link)<td class="text-right">@if ($url = $link($row))<a href="{{ $url }}" class="text-brand-700 hover:underline">Open →</a>@endif</td>@endisset
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + (isset($link) ? 1 : 0) }}" class="py-10 text-center text-slate-400">{{ $empty ?? 'Nothing here yet.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if (is_object($rows) && method_exists($rows, 'links'))
    <div class="mt-4">{{ $rows->links() }}</div>
@endif
