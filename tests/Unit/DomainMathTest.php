<?php

namespace Tests\Unit;

use App\Support\CommissionMath;
use App\Support\FinancialYear;
use App\Support\Gst\GstCalculator;
use App\Support\Gstin;
use App\Support\Money;
use App\Support\RazorpaySignature;
use App\Support\SafeRedirect;
use App\Support\SpreadsheetSafe;
use App\Support\Totp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DomainMathTest extends TestCase
{
    public function test_gst_inclusive_intra_state_matches_spec_example(): void
    {
        $l = (new GstCalculator)->line(149900, 1, '18', true, false);
        $this->assertSame([127034, 11433, 11433, 0, 149900], [$l->taxable, $l->cgst, $l->sgst, $l->igst, $l->total]);
    }

    public function test_gst_inclusive_inter_state_matches_spec_example(): void
    {
        $l = (new GstCalculator)->line(149900, 1, '18', true, true);
        $this->assertSame([127034, 0, 0, 22866], [$l->taxable, $l->cgst, $l->sgst, $l->igst]);
    }

    public function test_gst_exclusive_and_discount_and_rounding_reconcile(): void
    {
        $g = new GstCalculator;
        $this->assertSame(35400, $g->line(10000, 3, '18', false, false)->total);
        $d = $g->line(149900, 1, '18', true, false, 50000);
        $this->assertSame(99900, $d->taxable + $d->tax());
        foreach ([1, 3, 99, 34900, 179900] as $amt) {
            $l = $g->line($amt, 1, '18', true, false);
            $this->assertSame($amt, $l->taxable + $l->cgst + $l->sgst);
        }
    }

    public function test_multiple_rates_are_independent(): void
    {
        $g = new GstCalculator;
        $this->assertSame(4762, $g->line(5000, 1, '5', true, false)->taxable);
        $this->assertSame(4237, $g->line(5000, 1, '18', true, false)->taxable);
    }

    public function test_place_of_supply_rules(): void
    {
        $this->assertSame('27', GstCalculator::placeOfSupply(['gstin' => '27AAPFU0939F1ZV', 'state_code' => '24'], null, false));
        $this->assertSame('07', GstCalculator::placeOfSupply(['state_code' => '24'], ['state_code' => '07'], true));
        $this->assertSame('24', GstCalculator::placeOfSupply(['state_code' => '24'], null, false));
    }

    public function test_commission_on_taxable_value(): void
    {
        $this->assertSame(25407, CommissionMath::amount(127034, 'percent', '20'));
        $this->assertSame(12704, CommissionMath::reversal(25407, 127034, 63517));
    }

    #[DataProvider('fy')]
    public function test_financial_year(string $date, string $code): void
    {
        $this->assertSame($code, FinancialYear::code(new \DateTimeImmutable($date, new \DateTimeZone('Asia/Kolkata'))));
    }

    public static function fy(): array
    {
        return [['2026-04-01', '2627'], ['2027-03-31 23:59', '2627'], ['2027-04-01', '2728'], ['2026-01-15', '2526']];
    }

    public function test_invoice_number_format_and_limit(): void
    {
        $this->assertSame('AR/2627/000001', FinancialYear::documentNumber('AR', '2627', 1));
        $this->expectException(\LengthException::class);
        FinancialYear::documentNumber('TOOLONG', '2627', 1);
    }

    public function test_gstin_checksum(): void
    {
        $this->assertTrue(Gstin::isValid('27AAPFU0939F1ZV'));
        $this->assertFalse(Gstin::isValid('27AAPFU0939F1ZA'));
        $this->assertFalse(Gstin::isValid('27AAPFU0939F1ZV', '24'));
    }

    public function test_totp_rfc_vectors(): void
    {
        $this->assertSame('287082', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59));
        $this->assertTrue(Totp::verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', 1, 59));
    }

    public function test_safe_redirect_and_signatures_and_formula_injection(): void
    {
        $this->assertTrue(SafeRedirect::isAllowedGoogleReviewUrl('https://g.page/r/abc/review'));
        $this->assertFalse(SafeRedirect::isAllowedGoogleReviewUrl('https://g.page.evil.com/'));
        $this->assertTrue(RazorpaySignature::verifyWebhook('x', hash_hmac('sha256', 'x', 's'), 's'));
        $this->assertFalse(RazorpaySignature::verifyWebhook('x', 'bad', 's'));
        $this->assertSame("'=1+1", SpreadsheetSafe::cell('=1+1'));
        $this->assertSame(10001, array_sum(Money::allocate(10001, [3, 7, 11])));
    }
}
