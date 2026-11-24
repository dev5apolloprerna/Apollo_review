@extends('layouts.admin')
@section('title', 'Audit Logs')
@section('content')
<div class="mb-4 flex items-center justify-between"><h1 class="h1">Audit logs</h1>
    <form class="flex gap-2"><select name="actor_type" class="input w-auto"><option value="">Any actor</option>@foreach (['admin', 'reseller', 'customer', 'system'] as $a)<option @selected(request('actor_type') === $a)>{{ $a }}</option>@endforeach</select><input name="action" value="{{ request('action') }}" placeholder="Action prefix e.g. subscription." class="input"><button class="btn-secondary">Filter</button></form></div>
@include('shared.table', ['rows' => $logs, 'columns' => [
    'When' => fn ($l) => $l->created_at->format('d M Y H:i:s'), 'Actor' => fn ($l) => $l->actor_type.($l->actor_id ? ' #'.$l->actor_id : ''), 'Action' => fn ($l) => $l->action,
    'Subject' => fn ($l) => $l->subject_type ? $l->subject_type.' #'.$l->subject_id : '—', 'Change' => fn ($l) => \Illuminate\Support\Str::limit(json_encode($l->after), 90), 'Reason' => fn ($l) => $l->reason, 'IP' => fn ($l) => $l->ip,
]])
@endsection
