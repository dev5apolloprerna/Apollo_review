<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    @page { margin: 40px; } body { font-family: DejaVu Sans, sans-serif; text-align: center; color: #0f172a; }
    .name { font-size: 30px; font-weight: bold; margin-top: 30px; } .head { font-size: 40px; font-weight: bold; color: {{ $campaign->brand_color }}; margin-top: 40px; }
    .sub { font-size: 20px; margin-top: 16px; color: #475569; } .foot { position: fixed; bottom: 0; width: 100%; font-size: 11px; color: #94a3b8; }
</style></head>
<body>
    @if ($campaign->profile->logo_path && file_exists(storage_path('app/public/'.$campaign->profile->logo_path)))<img src="{{ storage_path('app/public/'.$campaign->profile->logo_path) }}" style="height:90px;margin-top:20px">@endif
    <div class="name">{{ $campaign->profile->name }}</div>
    <div class="head">Share Your Experience</div>
    <img src="{{ $qr }}" style="width:380px;margin-top:30px">
    <div class="sub">Scan to tell us how we did</div>
    <div class="foot">{{ $campaign->publicUrl() }} · Powered by Apollo Review</div>
</body></html>
