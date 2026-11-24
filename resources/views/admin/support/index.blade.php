@extends('layouts.admin')
@section('title', 'Support Tickets')
@section('content')
<div class="mb-4 flex items-center justify-between"><h1 class="h1">Support tickets</h1>
    <form><select name="status" onchange="this.form.submit()" class="input w-auto"><option value="">Any status</option>@foreach (['open', 'pending', 'resolved', 'closed'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></form></div>
@include('shared.table', ['rows' => $tickets, 'columns' => ['Subject' => fn ($t) => $t->subject, 'From' => fn ($t) => label($t->requester_type).' #'.$t->requester_id, 'Status' => fn ($t) => badge($t->status), 'Updated' => fn ($t) => $t->updated_at->diffForHumans()], 'link' => fn ($t) => route('admin.support.show', $t)])
@endsection
