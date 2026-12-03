<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    @page { margin: 18px; } body { font-family: DejaVu Sans, sans-serif; text-align: center; color: #0f172a; }
    .name { font-size: 16px; font-weight: bold; margin-top: 6px; } .head { font-size: 19px; font-weight: bold; color: {{ $snapshot['brand_color'] ?? $campaign->brand_color }}; margin-top: 16px; }
    .sub { font-size: 11px; margin-top: 6px; color: #475569; } .foot { position: fixed; bottom: 0; width: 100%; font-size: 7px; color: #94a3b8; }
</style></head>
<body>
    @php $logo = \App\Support\BusinessFiles::logoDataUri($snapshot['logo_path'] ?? $campaign->profile->logo_path) ?? $campaign->profile->logoDataUri(); @endphp
    @if ($logo)<img src="{{ $logo }}" style="height:48px">@endif
    <div class="name">{{ $snapshot['business_name'] ?? $campaign->profile->name }}</div>
    <div class="head">{{ $snapshot['headline'] ?? 'Share Your Experience' }}</div>
    <img src="{{ $qr }}" style="width:190px;margin-top:10px">
    <div class="sub">{{ $snapshot['subline'] ?? 'Scan to tell us how we did' }}</div>
    <div class="foot">Powered by Apollo Review</div>
</body></html>
