@php($b = \App\Support\Brand::class)
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<title>{{ $b::NAME }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $b::CHAMPAGNE }};font-family:Arial,Helvetica,sans-serif;color:{{ $b::PLUM_DEEP }};-webkit-text-size-adjust:none;">
@hasSection('preheader')
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">@yield('preheader')</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $b::CHAMPAGNE }};">
<tr><td align="center" style="padding:28px 12px;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;">
        {{-- Header: logo on brand colour --}}
        <tr><td align="center" style="background:{{ $b::PLUM }};border-radius:16px 16px 0 0;padding:22px 20px;">
            <a href="{{ config('app.url') }}" style="text-decoration:none;display:inline-block;">
                <span style="display:inline-block;background:{{ $b::CHAMPAGNE }};border-radius:12px;padding:8px 14px;">
                    <img src="{{ $b::logoUrl() }}" alt="{{ $b::NAME }}" height="52" style="display:block;height:52px;width:auto;border:0;outline:none;">
                </span>
            </a>
        </td></tr>
        <tr><td style="background:{{ $b::ROSE }};height:4px;line-height:4px;font-size:0;">&nbsp;</td></tr>

        {{-- Body --}}
        <tr><td style="background:#FFFDFC;padding:32px 34px;border-radius:0 0 16px 16px;font-size:15px;line-height:1.6;color:{{ $b::PLUM_DEEP }};">
            @yield('content')
        </td></tr>

        {{-- Footer --}}
        <tr><td align="center" style="padding:18px 10px;font-size:12px;line-height:1.6;color:#80666F;">
            &copy; {{ date('Y') }} {{ $b::NAME }}. All rights reserved.<br>
            A product of Apollo Infotech &middot; Ahmedabad, India
        </td></tr>
    </table>

</td></tr>
</table>
</body>
</html>
