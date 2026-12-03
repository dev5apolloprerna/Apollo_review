@extends('layouts.reseller')
@section('title', 'Feedback — '.$account->name)
@section('content')
<a href="{{ route('reseller.customers.feedback', $account->id) }}" class="text-sm text-emerald-700">← All reviews & answers</a>
<div class="mt-2">{{ \App\View\Cells::business($session->campaign?->profile, $account->name, 40, $session->campaign?->name) }}</div>
<div class="mt-3">@include('shared.feedback-detail', ['session' => $session])</div>
@endsection
