<?php

namespace App\Support;

/**
 * All money is stored and computed as integer paise. Floats are never used for amounts.
 */
final class Money
{
    public static function fromRupees(string|int|float $rupees): int
    {
        $s = trim((string) $rupees);
        if (! preg_match('/^-?\d+(\.\d{1,2})?$/', $s)) {
            throw new \InvalidArgumentException("Invalid rupee amount: {$s}");
        }
        $neg = str_starts_with($s, '-');
        $s = ltrim($s, '-');
        [$r, $p] = array_pad(explode('.', $s, 2), 2, '0');
        $paise = ((int) $r) * 100 + (int) str_pad($p, 2, '0');

        return $neg ? -$paise : $paise;
    }

    public static function toRupees(int $paise): string
    {
        $neg = $paise < 0;
        $p = abs($paise);

        return ($neg ? '-' : '').intdiv($p, 100).'.'.str_pad((string) ($p % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Indian digit grouping: ₹1,27,034.00 */
    public static function format(int $paise, bool $symbol = true): string
    {
        $neg = $paise < 0;
        [$r, $d] = explode('.', self::toRupees(abs($paise)));
        if (strlen($r) > 3) {
            $last3 = substr($r, -3);
            $rest = substr($r, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $r = $rest.','.$last3;
        }

        return ($neg ? '-' : '').($symbol ? '₹' : '').$r.'.'.$d;
    }

    /** Round half up of a rational a/b to integer (a,b ints, b>0). Deterministic, no floats. */
    public static function divRound(int $a, int $b): int
    {
        if ($b <= 0) {
            throw new \InvalidArgumentException('Divisor must be positive');
        }
        $q = intdiv($a, $b);
        $r = $a % $b;
        if ($a >= 0) {
            return (2 * $r >= $b) ? $q + 1 : $q;
        }

        return (2 * -$r >= $b) ? $q - 1 : $q;
    }

    /** Multiply paise by a decimal percentage string such as "18" or "12.5" and round half up. */
    public static function percentOf(int $paise, string|int|float $percent): int
    {
        $bp = self::basisPoints($percent); // percent * 100

        return self::divRound($paise * $bp, 10000);
    }

    /** "18.00" -> 1800 */
    public static function basisPoints(string|int|float $percent): int
    {
        $s = number_format((float) $percent, 2, '.', '');

        return (int) str_replace('.', '', $s);
    }

    /**
     * Split an amount across weights proportionally, largest-remainder so parts always sum exactly.
     *
     * @param  int[]  $weights
     * @return int[]
     */
    public static function allocate(int $amount, array $weights): array
    {
        $total = array_sum($weights);
        if ($total <= 0) {
            return array_map(fn () => 0, $weights);
        }
        $parts = [];
        $remainders = [];
        foreach ($weights as $k => $w) {
            $parts[$k] = intdiv($amount * $w, $total);
            $remainders[$k] = ($amount * $w) % $total;
        }
        $left = $amount - array_sum($parts);
        arsort($remainders);
        foreach (array_keys($remainders) as $k) {
            if ($left <= 0) {
                break;
            }
            $parts[$k]++;
            $left--;
        }

        return $parts;
    }
}
