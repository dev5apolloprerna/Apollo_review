<?php

namespace App\Support;

/** One canonical format for Indian mobile numbers (10 digits) so uniqueness checks can't be dodged with +91 / spaces. */
final class Mobile
{
    public static function normalize(?string $mobile): ?string
    {
        if ($mobile === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $mobile);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits === '' ? null : $digits;
    }
}
