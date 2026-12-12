{{-- Brand header for every other Laravel email (password reset, notifications, invoices). --}}
@props(['url'])
<tr>
<td class="header" style="padding:22px 0;text-align:center;background-color:#682D43;">
<a href="{{ $url }}" style="display:inline-block;text-decoration:none;">
<span style="display:inline-block;background-color:#F3E8DC;border-radius:12px;padding:8px 14px;">
<img src="{{ \App\Support\Brand::logoUrl() }}" alt="{{ \App\Support\Brand::NAME }}" height="48" style="display:block;height:48px;max-height:48px;width:auto;border:0;">
</span>
</a>
</td>
</tr>
