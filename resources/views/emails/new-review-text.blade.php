You received a new review for {!! $business !!}

Rating: {!! $rating ? $rating.' out of '.$ratingMax : 'No star rating given' !!}
Date: {!! $receivedAt->format('d M Y, h:i A') !!}
@if ($item)Product / service: {!! $item !!}
@endif

Customer's review:
{!! $reviewText ?: '(The customer answered the questions but did not write a review.)' !!}
@if ($comments)

Additional comments:
{!! $comments !!}
@endif
@if ($answers)

Answers:
@foreach ($answers as $a)
- {!! $a['question'] !!}: {!! $a['answer'] !== '' ? $a['answer'] : '—' !!}
@endforeach
@endif

View full feedback: {!! $url !!}

— {!! \App\Support\Brand::NAME !!}
