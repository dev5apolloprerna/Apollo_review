<?php

namespace App\Support;

/** Indian financial year: 1 April – 31 March. 2026-11-24 => "2627"; 2027-03-31 => "2627"; 2027-04-01 => "2728". */
final class FinancialYear
{
    public static function code(\DateTimeInterface $date): string
    {
        $d = \DateTimeImmutable::createFromInterface($date)->setTimezone(new \DateTimeZone('Asia/Kolkata'));
        $y = (int) $d->format('Y');
        $start = ((int) $d->format('n')) >= 4 ? $y : $y - 1;

        return substr((string) $start, -2).substr((string) ($start + 1), -2);
    }

    /** @return array{0:\DateTimeImmutable,1:\DateTimeImmutable} */
    public static function bounds(string $code): array
    {
        $start = 2000 + (int) substr($code, 0, 2);
        $tz = new \DateTimeZone('Asia/Kolkata');

        return [
            new \DateTimeImmutable("{$start}-04-01 00:00:00", $tz),
            new \DateTimeImmutable(($start + 1).'-03-31 23:59:59', $tz),
        ];
    }

    /** AR/2627/000001 — total length kept within the 16-character GST limit. */
    public static function documentNumber(string $prefix, string $fy, int $sequence): string
    {
        $n = sprintf('%s/%s/%06d', $prefix, $fy, $sequence);
        if (strlen($n) > 16) {
            throw new \LengthException("Document number {$n} exceeds 16 characters; shorten the prefix.");
        }

        return $n;
    }
}
