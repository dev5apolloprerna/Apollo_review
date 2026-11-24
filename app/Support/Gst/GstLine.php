<?php

namespace App\Support\Gst;

final class GstLine
{
    public function __construct(
        public readonly int $gross,       // price * qty before discount (as entered: incl. or excl. GST)
        public readonly int $discount,    // discount in the same basis as gross
        public readonly int $taxable,
        public readonly int $cgst,
        public readonly int $sgst,
        public readonly int $igst,
        public readonly int $total,       // taxable + taxes
        public readonly string $rate,
    ) {}

    public function tax(): int
    {
        return $this->cgst + $this->sgst + $this->igst;
    }

    public function toArray(): array
    {
        return [
            'gross_amount' => $this->gross, 'discount_amount' => $this->discount, 'taxable_amount' => $this->taxable,
            'cgst_amount' => $this->cgst, 'sgst_amount' => $this->sgst, 'igst_amount' => $this->igst,
            'total_amount' => $this->total, 'gst_rate' => $this->rate,
        ];
    }
}
