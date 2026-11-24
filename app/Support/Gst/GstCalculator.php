<?php

namespace App\Support\Gst;

use App\Support\Money;

/**
 * Deterministic GST engine (integer paise, round-half-up).
 *
 * Inclusive:  taxable = round(amount * 100 / (100 + rate)); tax = amount - taxable
 * Exclusive:  tax = round(taxable * rate / 100)
 * Intra-state: tax split CGST = round(tax/2), SGST = tax - CGST (so the two always reconcile to the total).
 * Inter-state: IGST = tax.
 *
 * Example: ₹1,499 incl. 18% → taxable ₹1,270.34, CGST ₹114.33, SGST ₹114.33 (or IGST ₹228.66).
 */
final class GstCalculator
{
    public function line(int $unitPrice, int $quantity, string|int|float $rate, bool $inclusive, bool $interstate, int $discount = 0): GstLine
    {
        if ($quantity < 1 || $unitPrice < 0 || $discount < 0) {
            throw new \InvalidArgumentException('Invalid GST line input');
        }
        $gross = $unitPrice * $quantity;
        $discount = min($discount, $gross);
        $net = $gross - $discount;
        $bp = Money::basisPoints($rate); // 18% -> 1800

        if ($inclusive) {
            $taxable = Money::divRound($net * 10000, 10000 + $bp);
            $tax = $net - $taxable;
        } else {
            $taxable = $net;
            $tax = Money::divRound($taxable * $bp, 10000);
        }

        [$cgst, $sgst, $igst] = $this->split($tax, $interstate);

        return new GstLine($gross, $discount, $taxable, $cgst, $sgst, $igst, $taxable + $tax, number_format((float) $rate, 2, '.', ''));
    }

    /** @return array{int,int,int} */
    public function split(int $tax, bool $interstate): array
    {
        if ($interstate) {
            return [0, 0, $tax];
        }
        $cgst = Money::divRound($tax, 2);

        return [$cgst, $tax - $cgst, 0];
    }

    /** Taxable value of a GST-inclusive amount (used for commission basis). */
    public function taxableFromInclusive(int $amount, string|int|float $rate): int
    {
        return Money::divRound($amount * 10000, 10000 + Money::basisPoints($rate));
    }

    /**
     * Supplier state is Gujarat (24) by default. Place of supply for B2B services = recipient registered state;
     * for B2C services = recipient address on record; for goods = ship-to state. The caller passes the
     * already-determined place-of-supply state code; IP address is never used.
     */
    public static function isInterstate(string $supplierStateCode, string $placeOfSupplyStateCode): bool
    {
        return str_pad($supplierStateCode, 2, '0', STR_PAD_LEFT) !== str_pad($placeOfSupplyStateCode, 2, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string,mixed>  $billing  billing snapshot (state_code, gstin)
     * @param  array<string,mixed>|null  $shipping
     */
    public static function placeOfSupply(array $billing, ?array $shipping, bool $hasGoods): string
    {
        if ($hasGoods && $shipping && ! empty($shipping['state_code'])) {
            return str_pad((string) $shipping['state_code'], 2, '0', STR_PAD_LEFT);
        }
        if (! empty($billing['gstin'])) {
            return substr($billing['gstin'], 0, 2);
        }

        return str_pad((string) ($billing['state_code'] ?? '24'), 2, '0', STR_PAD_LEFT);
    }
}
