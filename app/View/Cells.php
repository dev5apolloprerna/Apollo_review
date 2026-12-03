<?php

namespace App\View;

use App\Models\BusinessProfile;
use Illuminate\Support\HtmlString;

/**
 * Consistent table cells for every panel (admin, reseller, business):
 *   Cells::text($long, 90)        → wraps inside the column, cut after 90 characters with "...", full text on hover + "Read more"
 *   Cells::business($profile)     → business logo (or first letter) + name, truncated with "..."
 * Usable in shared.table column closures and directly in Blade ({{ \App\View\Cells::text(...) }}).
 */
class Cells
{
    public static function text(?string $text, int $limit = 90): HtmlString
    {
        return new HtmlString(view('shared.truncate', ['text' => $text, 'limit' => $limit])->render());
    }

    public static function business(?BusinessProfile $profile, ?string $fallback = null, int $limit = 32, ?string $sub = null): HtmlString
    {
        return new HtmlString(view('shared.business-name', ['profile' => $profile, 'fallback' => $fallback, 'limit' => $limit, 'sub' => $sub])->render());
    }
}
