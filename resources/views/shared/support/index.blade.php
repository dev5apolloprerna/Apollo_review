@extends($layout === 'reseller' ? 'layouts.reseller' : 'layouts.app')
@section('title', 'Support')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <h1 class="h1 mb-4">Support tickets</h1>
        @include('shared.table', ['rows' => $tickets, 'columns' => ['Subject' => fn ($t) => $t->subject, 'Status' => fn ($t) => badge($t->status), 'Updated' => fn ($t) => $t->updated_at->diffForHumans()], 'link' => fn ($t) => route($route.'.show', $t->id)])
    </div>
    <form method="POST" action="{{ route($route.'.store') }}" class="card h-fit space-y-3">@csrf
        <h2 class="h2">New ticket</h2>
        <input name="subject" required maxlength="160" placeholder="Subject" class="input">
        <textarea name="body" required rows="5" placeholder="How can we help?" class="input"></textarea>
        <button class="btn-primary">Submit</button>
    </form>
</div>
@endsection
