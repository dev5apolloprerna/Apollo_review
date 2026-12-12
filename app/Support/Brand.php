<?php

namespace App\Support;

/** Product name, colours and logo used in every email. */
class Brand
{
    public const NAME = 'My AI Reviews';

    public const PLUM = '#682D43';

    public const PLUM_DEEP = '#4A1D2F';

    public const CHAMPAGNE = '#F3E8DC';

    public const ROSE = '#C58C91';

    /**
     * Absolute logo URL for emails. Drop a new logo at public/assets/home/images/my-ai-reviews-logo.png
     * and it is used automatically; otherwise the current site logo is used.
     */
    public static function logoUrl(): string
    {
        foreach (['assets/home/images/my-ai-reviews-logo.png', 'assets/home/images/my-reviews-logo.png'] as $path) {
            if (is_file(public_path($path))) {
                return asset($path);
            }
        }

        return asset('assets/home/images/my-reviews-logo.png');
    }
}
