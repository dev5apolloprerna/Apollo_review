@extends('layouts.app')
@section('title', 'Customer Feedback')
@section('content')
<a href="{{ route('feedback.index') }}" class="text-sm text-brand-700">← All feedback & reviews</a>
<div class="mt-3">@include('shared.feedback-detail', ['session' => $session])</div>
@endsection
