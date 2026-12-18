@extends('emails.layout')

@section('preheader', 'Your acceptance of the '.\App\Support\Brand::NAME.' Terms & Conditions has been recorded.')

@section('content')
@php($b = \App\Support\Brand::class)
<h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:{{ $b::PLUM_DEEP }};">Hello {{ $name ?: 'there' }}!</h1>

<p style="margin:0 0 16px;">Thank you for accepting the <strong>{{ $b::NAME }}</strong> Terms &amp; Conditions. This email is your confirmation and record of that acceptance.</p>

<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:18px 0;border:1px solid #EAD9D3;border-radius:10px;border-collapse:separate;font-size:14px;">
    <tr><td style="padding:10px 14px;color:#80666F;width:40%;">Account</td><td style="padding:10px 14px;font-weight:bold;">{{ $portal }}{{ $company ? ' — '.$company : '' }}</td></tr>
    <tr><td style="padding:10px 14px;color:#80666F;border-top:1px solid #F1E6E1;">Name</td><td style="padding:10px 14px;border-top:1px solid #F1E6E1;">{{ $name }}</td></tr>
    <tr><td style="padding:10px 14px;color:#80666F;border-top:1px solid #F1E6E1;">Email</td><td style="padding:10px 14px;border-top:1px solid #F1E6E1;">{{ $email }}</td></tr>
    <tr><td style="padding:10px 14px;color:#80666F;border-top:1px solid #F1E6E1;">Accepted on</td><td style="padding:10px 14px;border-top:1px solid #F1E6E1;">{{ $acceptedAt }}</td></tr>
    @if ($ip)<tr><td style="padding:10px 14px;color:#80666F;border-top:1px solid #F1E6E1;">IP address</td><td style="padding:10px 14px;border-top:1px solid #F1E6E1;">{{ $ip }}</td></tr>@endif
</table>

@if ($policies)
<p style="margin:0 0 8px;font-weight:bold;color:{{ $b::PLUM_DEEP }};">Documents accepted</p>
<ul style="margin:0 0 16px;padding-left:20px;">
    @foreach ($policies as $p)
        <li style="margin:0 0 6px;"><a href="{{ $p['url'] }}" target="_blank" rel="noopener" style="color:{{ $b::PLUM }};">{{ $p['title'] }}</a>@if ($p['version']) <span style="color:#80666F;">(version {{ $p['version'] }})</span>@endif</li>
    @endforeach
</ul>
@endif

<p style="margin:0 0 16px;">If you did not do this, please reply to this email or contact our support team.</p>

<p style="margin:0 0 4px;">Regards,</p>
<p style="margin:0 0 4px;font-weight:bold;color:{{ $b::PLUM }};">Team {{ $b::NAME }}</p>
@endsection
