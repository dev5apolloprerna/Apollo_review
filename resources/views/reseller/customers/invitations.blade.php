@extends('layouts.reseller')
@section('title', 'Customer Logins')
@section('content')
<h1 class="h1 mb-1">Customer logins not yet used</h1>
<p class="muted mb-4">These customers have not set their own password yet. “Reset & send new password” creates a new auto-generated password, emails it and shows it to you once.</p>
@include('reseller.customers._login-card')
<div class="mt-4">
@include('shared.table', ['rows' => $users, 'columns' => [
    'Business' => fn ($u) => $u->businessAccount->name, 'Owner' => fn ($u) => $u->name, 'Email' => fn ($u) => $u->email, 'Mobile' => fn ($u) => $u->displayMobile(),
    'Login sent' => fn ($u) => $u->credentials_sent_at?->format('d M Y H:i') ?? ($u->activation_token ? 'Old invitation link' : 'Not emailed'),
    'Action' => fn ($u) => new \Illuminate\Support\HtmlString('<form method="POST" action="'.route('reseller.customers.invitations.resend', $u->id).'" data-confirm="Generate a new password for this customer? The old one stops working.">'.csrf_field().'<button class="text-emerald-700 underline">Reset & send new password</button></form>'),
], 'empty' => 'Every customer has set their own password.'])
</div>
@endsection
