<?php

namespace App\Support;

use App\Support\Gst\GstCalculator;

/**
 * Commission basis = GST-exclusive taxable value after discounts (never GST, shipping, refunds).
 * Example: ₹1,499 incl. 18% → taxable ₹1,270.34 → 20% = ₹254.07.
 */
final class CommissionMath
{
    public static function amount(int $taxableBasis, string $calcType, string|int|float $value, int $quantity = 1): int
    {
        if ($taxableBasis <= 0) {
            return 0;
        }

        return match ($calcType) {
            'percent' => Money::percentOf($taxableBasis, $value),
            'fixed' => min(Money::fromRupees(number_format((float) $value, 2, '.', '')) * $quantity, $taxableBasis),
            default => throw new \InvalidArgumentException("Unknown commission type {$calcType}"),
        };
    }

    /** Proportional reversal for partial refunds: reverse = earned * refundedTaxable / originalTaxable */
    public static function reversal(int $earned, int $originalTaxable, int $refundedTaxable): int
    {
        if ($originalTaxable <= 0) {
            return 0;
        }
        $refundedTaxable = min($refundedTaxable, $originalTaxable);

        return Money::divRound($earned * $refundedTaxable, $originalTaxable);
    }

    public static function basisFromInclusive(int $inclusiveNet, string $rate): int
    {
        return (new GstCalculator)->taxableFromInclusive($inclusiveNet, $rate);
    }
}
