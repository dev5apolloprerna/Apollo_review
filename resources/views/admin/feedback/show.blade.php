@extends('layouts.admin')
@section('title', 'Feedback')
@section('content')
@php $account = $session->campaign->businessAccount; @endphp
<div class="flex flex-wrap items-center gap-3 text-sm">
    <a href="{{ route('admin.feedback.index') }}" class="text-brand-700">← All feedback</a>
    @if ($account)<a href="{{ route('admin.customers.show', $account) }}" class="text-brand-700">← {{ $account->name }}</a>@endif
</div>
<h1 class="h1 mt-2">{{ $account?->name }} — {{ $session->campaign->profile?->name }}</h1>
<div class="mt-2">{{ \App\View\Cells::business($session->campaign->profile, $account?->name, 40, $session->campaign->name) }}</div>
<div class="mt-4">@include('shared.feedback-detail', ['session' => $session])</div>
@endsection
