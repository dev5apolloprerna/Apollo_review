@extends('emails.layout')

@section('preheader', ($rating ? $rating.'/'.$ratingMax.' stars' : 'New feedback').' from a customer of '.$business)

@section('content')
@php
    $b = \App\Support\Brand::class;
    $badge = ['good' => ['#E7F6EC', '#166534', 'Good'], 'average' => ['#FEF3C7', '#92400E', 'Average'], 'poor' => ['#FDE2E4', '#9F1239', 'Poor']][$bucket] ?? null;
@endphp
<h1 style="margin:0 0 6px;font-size:21px;line-height:1.3;color:{{ $b::PLUM_DEEP }};">You received a new review</h1>
<p style="margin:0 0 20px;color:#80666F;font-size:14px;">Hello {{ $ownerName ?: 'there' }}, a customer of <strong style="color:{{ $b::PLUM_DEEP }};">{{ $business }}</strong> just shared their feedback.</p>

{{-- Rating card --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF5F1;border:1px solid #EAD9D3;border-radius:12px;margin:0 0 18px;">
<tr><td style="padding:18px 20px;">
    <div style="font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#80666F;">Rating</div>
    @if ($rating)
        <div style="margin:6px 0 4px;font-size:28px;letter-spacing:3px;line-height:1.2;">
            <span style="color:#F5A524;">{{ str_repeat('★', $stars) }}</span><span style="color:#D9C9C4;">{{ str_repeat('★', max(0, 5 - $stars)) }}</span>
        </div>
        <div style="font-size:15px;font-weight:bold;color:{{ $b::PLUM_DEEP }};">
            {{ $rating }} out of {{ $ratingMax }}
            @if ($badge)
                &nbsp;<span style="display:inline-block;padding:2px 10px;border-radius:20px;font-size:12px;background:{{ $badge[0] }};color:{{ $badge[1] }};">{{ $badge[2] }}</span>
            @endif
        </div>
    @else
        <div style="margin-top:6px;font-size:15px;">No star rating given</div>
    @endif
    <div style="margin-top:10px;font-size:13px;color:#80666F;">
        {{ $receivedAt->format('d M Y, h:i A') }}
        @if ($item) &middot; {{ $item }} @endif
        @if ($campaign) &middot; {{ $campaign }} @endif
    </div>
</td></tr>
</table>

{{-- Review text --}}
<div style="font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#80666F;margin:0 0 6px;">Customer's review</div>
@if ($reviewText)
    <div style="border-left:4px solid {{ $b::PLUM }};background:#FFFFFF;padding:12px 16px;margin:0 0 6px;font-size:15px;line-height:1.6;white-space:pre-line;">{{ $reviewText }}</div>
    @if ($toGoogle)<p style="margin:0 0 18px;font-size:12px;color:#166534;">✓ The customer continued to your Google review page.</p>@else<div style="height:12px;"></div>@endif
@else
    <p style="margin:0 0 18px;font-size:14px;color:#80666F;font-style:italic;">The customer answered the questions but did not write a review.</p>
@endif

@if ($comments)
    <div style="font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#80666F;margin:0 0 6px;">Additional comments</div>
    <div style="background:#FFFFFF;border:1px solid #EAD9D3;border-radius:8px;padding:10px 14px;margin:0 0 18px;font-size:14px;white-space:pre-line;">{{ $comments }}</div>
@endif

@if ($answers)
    <div style="font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#80666F;margin:0 0 6px;">Answers</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;font-size:14px;">
        @foreach ($answers as $a)
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #F0E4DF;color:#80666F;vertical-align:top;width:48%;">{{ $a['question'] }}</td>
                <td style="padding:8px 0 8px 12px;border-bottom:1px solid #F0E4DF;font-weight:bold;vertical-align:top;">{{ $a['answer'] !== '' ? $a['answer'] : '—' }}</td>
            </tr>
        @endforeach
    </table>
@endif

<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:24px auto 8px;">
    <tr><td align="center" bgcolor="{{ $b::PLUM }}" style="border-radius:10px;">
        <a href="{{ $url }}" target="_blank" rel="noopener"
           style="display:inline-block;padding:13px 28px;font-size:15px;font-weight:bold;color:#FFFFFF;text-decoration:none;border-radius:10px;background:{{ $b::PLUM }};">
            View full feedback
        </a>
    </td></tr>
</table>

@if ($bucket === 'poor')
    <p style="margin:16px 0 0;font-size:13px;color:#9F1239;text-align:center;">Tip: reaching out quickly to an unhappy customer often turns the experience around.</p>
@endif
@endsection
