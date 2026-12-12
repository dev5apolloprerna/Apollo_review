@extends('emails.layout')

@section('preheader', 'Confirm your email address to start using '.\App\Support\Brand::NAME.'.')

@section('content')
@php($b = \App\Support\Brand::class)
<h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:{{ $b::PLUM_DEEP }};">Hello {{ $name ?: 'there' }}!</h1>

<p style="margin:0 0 16px;">Thank you for signing up with <strong>{{ $b::NAME }}</strong>. Please click the button below to verify your email address and continue setting up your business account.</p>

<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:26px auto;">
    <tr><td align="center" bgcolor="{{ $b::PLUM }}" style="border-radius:10px;">
        <a href="{{ $url }}" target="_blank" rel="noopener"
           style="display:inline-block;padding:14px 30px;font-size:15px;font-weight:bold;color:#FFFFFF;text-decoration:none;border-radius:10px;background:{{ $b::PLUM }};">
            Verify Email Address
        </a>
    </td></tr>
</table>

<p style="margin:0 0 16px;">This link is valid for <strong>{{ $hours }} hours</strong>. If you did not create an account, no further action is required.</p>

<p style="margin:0 0 4px;">Regards,</p>
<p style="margin:0 0 22px;font-weight:bold;color:{{ $b::PLUM }};">Team {{ $b::NAME }}</p>

<hr style="border:0;border-top:1px solid #EAD9D3;margin:20px 0;">
<p style="margin:0;font-size:12px;line-height:1.6;color:#80666F;">
    If you're having trouble clicking the "Verify Email Address" button, copy and paste this URL into your web browser:<br>
    <a href="{{ $url }}" style="color:{{ $b::PLUM }};word-break:break-all;">{{ $url }}</a>
</p>
@endsection
