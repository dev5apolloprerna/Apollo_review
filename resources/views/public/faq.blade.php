@extends('layouts.public')
@section('title', 'FAQ')
@section('content')
<section class="mx-auto max-w-3xl px-4 py-16">
    <h1 class="text-4xl font-extrabold">Frequently asked questions</h1>
    @foreach ($faqs as $audience => $list)
        <h2 class="mt-10 text-xl font-semibold">{{ label($audience) }}</h2>
        <div class="mt-4 divide-y rounded-xl ring-1 ring-slate-200">@foreach ($list as $f)<details class="p-5"><summary class="cursor-pointer font-medium">{{ $f->question }}</summary><p class="mt-2 text-slate-600">{{ $f->answer }}</p></details>@endforeach</div>
    @endforeach
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->flatten()->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->values()], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</section>
@endsection
