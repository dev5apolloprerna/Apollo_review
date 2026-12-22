<?php

namespace App\Support;

/**
 * GSTIN format + checksum validation. A valid checksum does NOT prove the registration is active —
 * use an authorised GST verification integration for that.
 */
final class Gstin
{
    private const CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function isValid(?string $gstin, ?string $expectedStateCode = null): bool
    {
        if (! $gstin) {
            return false;
        }
        $g = strtoupper(trim($gstin));
        if (! preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $g)) {
            return false;
        }
        $state = (int) substr($g, 0, 2);
        if ($state < 1 || ($state > 38 && $state !== 97 && $state !== 99)) {
            return false;
        }
        if ($expectedStateCode !== null && substr($g, 0, 2) !== str_pad($expectedStateCode, 2, '0', STR_PAD_LEFT)) {
            return false;
        }

        return self::checksum(substr($g, 0, 14)) === $g[14];
    }

    public static function checksum(string $first14): string
    {
        $sum = 0;
        for ($i = 0; $i < 14; $i++) {
            $v = strpos(self::CHARS, $first14[$i]);
            $p = $v * (($i % 2) + 1);
            $sum += intdiv($p, 36) + ($p % 36);
        }

        return self::CHARS[(36 - ($sum % 36)) % 36];
    }

    public const STATES = [
        '01' => 'Jammu and Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab', '04' => 'Chandigarh', '05' => 'Uttarakhand',
        '06' => 'Haryana', '07' => 'Delhi', '08' => 'Rajasthan', '09' => 'Uttar Pradesh', '10' => 'Bihar', '11' => 'Sikkim',
        '12' => 'Arunachal Pradesh', '13' => 'Nagaland', '14' => 'Manipur', '15' => 'Mizoram', '16' => 'Tripura',
        '17' => 'Meghalaya', '18' => 'Assam', '19' => 'West Bengal', '20' => 'Jharkhand', '21' => 'Odisha',
        '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh', '24' => 'Gujarat', '26' => 'Dadra and Nagar Haveli and Daman and Diu',
        '27' => 'Maharashtra', '29' => 'Karnataka', '30' => 'Goa', '31' => 'Lakshadweep', '32' => 'Kerala',
        '33' => 'Tamil Nadu', '34' => 'Puducherry', '35' => 'Andaman and Nicobar Islands', '36' => 'Telangana',
        '37' => 'Andhra Pradesh', '38' => 'Ladakh', '97' => 'Other Territory',
    ];

    public const UNION_TERRITORIES_WITHOUT_LEGISLATURE = ['04', '26', '31', '35', '38'];

    /** Name of a place-of-supply code; 96 = a customer outside India ("Other Country", GST portal code). */
    public static function placeName(?string $code): string
    {
        return self::STATES[(string) $code] ?? ((string) $code === '96' ? 'Other Country' : '');
    }
}
