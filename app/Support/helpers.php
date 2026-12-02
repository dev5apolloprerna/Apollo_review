<?php

use App\Models\Setting;
use App\Support\Money;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('gst_enabled')) {
    /** GST optional: Admin → Settings → Tax & invoicing → "Charge GST on sales". */
    function gst_enabled(): bool
    {
        return Setting::bool('gst.enabled', true);
    }
}

if (! function_exists('inr')) {
    /** Format integer paise as ₹ with Indian grouping. */
    function inr(?int $paise, bool $symbol = true): string
    {
        return Money::format((int) $paise, $symbol);
    }
}

if (! function_exists('rupees')) {
    function rupees(?int $paise): string
    {
        return Money::toRupees((int) $paise);
    }
}

if (! function_exists('current_business')) {
    function current_business(): ?\App\Models\BusinessAccount
    {
        return auth('web')->user()?->businessAccount;
    }
}

if (! function_exists('current_reseller')) {
    function current_reseller(): ?\App\Models\Reseller
    {
        return auth('reseller')->user()?->reseller;
    }
}

if (! function_exists('badge')) {
    function badge(?string $status): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString(view('shared.status', ['status' => $status])->render());
    }
}

if (! function_exists('label')) {
    function label(?string $value): string
    {
        return ucwords(str_replace(['_', '-'], ' ', (string) $value));
    }
}
