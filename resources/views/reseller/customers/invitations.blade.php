@extends('layouts.reseller')
@section('title', 'Customer Invitations')
@section('content')
<h1 class="h1 mb-4">Pending invitations</h1>
@include('shared.table', ['rows' => $users, 'columns' => [
    'Business' => fn ($u) => $u->businessAccount->name, 'Owner' => fn ($u) => $u->name, 'Email' => fn ($u) => $u->email,
    'Expires' => fn ($u) => $u->activation_expires_at?->format('d M Y'),
    'Action' => fn ($u) => new \Illuminate\Support\HtmlString('<form method="POST" action="'.route('reseller.customers.invitations.resend', $u->id).'">'.csrf_field().'<button class="text-emerald-700">Resend</button></form>'),
], 'empty' => 'No pending invitations.'])
@endsection
