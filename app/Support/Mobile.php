<?php

namespace App\Support;

/**
 * Mobile numbers are stored as two parts: the country calling code ("91", "971", "1" …, column country_code)
 * and the national number without that code (column mobile). India (+91) is the default and keeps its old,
 * stricter format (10 digits starting with 6–9), so existing numbers and uniqueness checks are unchanged.
 */
final class Mobile
{
    public const DEFAULT_COUNTRY = '91';

    /**
     * Digits only, without the country code (if typed) and without a leading 0.
     * For India: "+91 98765 43210", "098765 43210" and "9876543210" all give "9876543210".
     */
    public static function normalize(?string $mobile, ?string $countryCode = null): ?string
    {
        if ($mobile === null) {
            return null;
        }
        $cc = self::code($countryCode);
        $digits = preg_replace('/\D+/', '', $mobile);
        $max = self::countries()[$cc]['max'] ?? 15;
        if (strlen($digits) > $max && str_starts_with($digits, $cc)) {
            $digits = substr($digits, strlen($cc));
        }
        if (strlen($digits) > ($cc === self::DEFAULT_COUNTRY ? 10 : 0) && str_starts_with($digits, '0')) {
            $digits = ltrim($digits, '0');
        }

        return $digits === '' ? null : $digits;
    }

    /** A known calling code, or India. */
    public static function code(?string $countryCode): string
    {
        $cc = preg_replace('/\D+/', '', (string) $countryCode);

        return $cc !== '' && isset(self::countries()[$cc]) ? $cc : self::DEFAULT_COUNTRY;
    }

    public static function isValidCode(?string $countryCode): bool
    {
        return isset(self::countries()[preg_replace('/\D+/', '', (string) $countryCode)]);
    }

    /** Checks a normalized number against the length rules of its country (India: 10 digits starting with 6–9). */
    public static function isValid(?string $mobile, ?string $countryCode = null): bool
    {
        $cc = self::code($countryCode);
        if ($mobile === null || ! ctype_digit($mobile)) {
            return false;
        }
        if ($cc === self::DEFAULT_COUNTRY) {
            return (bool) preg_match('/^[6-9]\d{9}$/', $mobile);
        }
        $rule = self::countries()[$cc];

        return strlen($mobile) >= $rule['min'] && strlen($mobile) <= $rule['max'] && strlen($cc.$mobile) <= 15;
    }

    /** Error text for an invalid number of this country. */
    public static function invalidMessage(?string $countryCode = null): string
    {
        $cc = self::code($countryCode);
        if ($cc === self::DEFAULT_COUNTRY) {
            return 'Enter a valid 10-digit Indian mobile number.';
        }
        $rule = self::countries()[$cc];
        $len = $rule['min'] === $rule['max'] ? $rule['min'] : $rule['min'].'–'.$rule['max'];

        return 'Enter a valid '.self::countries()[$cc]['name'].' mobile number ('.$len.' digits, without +'.$cc.').';
    }

    /** "+919876543210" (E.164) — what WhatsApp and SMS gateways expect. */
    public static function international(string $mobile, ?string $countryCode = null): string
    {
        return '+'.self::code($countryCode).$mobile;
    }

    /** "+91 9876543210" for screens. */
    public static function display(?string $mobile, ?string $countryCode = null): ?string
    {
        return $mobile ? '+'.self::code($countryCode).' '.$mobile : null;
    }

    /**
     * Splits an international number ("919876543210", as WhatsApp sends it) into [country code, national number].
     * Longest matching code wins (e.g. 971 before 97x / 9). Returns null if no known code matches.
     */
    public static function split(?string $international): ?array
    {
        $digits = preg_replace('/\D+/', '', (string) $international);
        for ($len = 3; $len >= 1; $len--) {
            $cc = substr($digits, 0, $len);
            if (strlen($digits) > $len && isset(self::countries()[$cc])) {
                return [$cc, substr($digits, $len)];
            }
        }

        return null;
    }

    /** ["91" => ['name' => 'India', 'min' => 10, 'max' => 10], …] from config/country_codes.php, keys as strings. */
    public static function countries(): array
    {
        static $list;

        return $list ??= collect(config('country_codes', [self::DEFAULT_COUNTRY => ['name' => 'India', 'min' => 10, 'max' => 10]]))
            ->mapWithKeys(fn ($v, $k) => [(string) $k => $v])->all();
    }

    /** Validation rule for the country code field. */
    public static function codeRule(): array
    {
        return ['nullable', 'string', 'max:4', fn ($a, $v, $fail) => $v === null || $v === '' || self::isValidCode($v) ? null : $fail('Choose a country code from the list.')];
    }
}
