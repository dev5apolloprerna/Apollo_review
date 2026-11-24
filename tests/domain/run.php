<?php

/**
 * Framework-free checks of the financial/security core. Runs without composer:
 *     php tests/domain/run.php
 * The same assertions also exist as PHPUnit tests in tests/Unit.
 */

spl_autoload_register(function ($class) {
    $file = dirname(__DIR__, 2).'/app/'.str_replace(['App\\', '\\'], ['', '/'], $class).'.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Support\AmountInWords;
use App\Support\CommissionMath;
use App\Support\FinancialYear;
use App\Support\Gst\GstCalculator;
use App\Support\Gstin;
use App\Support\Money;
use App\Support\RazorpaySignature;
use App\Support\SafeRedirect;
use App\Support\SpreadsheetSafe;
use App\Support\Totp;

$pass = 0;
$fail = 0;
function check(string $name, $actual, $expected): void
{
    global $pass, $fail;
    if ($actual === $expected) {
        $pass++;
        echo "  ✔ {$name}\n";
    } else {
        $fail++;
        echo "  ✘ {$name}\n      expected: ".var_export($expected, true)."\n      actual:   ".var_export($actual, true)."\n";
    }
}

$g = new GstCalculator;

echo "GST\n";
$l = $g->line(149900, 1, '18', true, false);
check('₹1,499 intra taxable 1,270.34', $l->taxable, 127034);
check('₹1,499 intra CGST 114.33', $l->cgst, 11433);
check('₹1,499 intra SGST 114.33', $l->sgst, 11433);
check('₹1,499 intra total', $l->total, 149900);
$l = $g->line(149900, 1, '18', true, true);
check('₹1,499 inter IGST 228.66', $l->igst, 22866);
check('₹1,499 inter no CGST', $l->cgst, 0);
$l = $g->line(34900, 1, '18', true, false);
check('Stand ₹349 taxable 295.76', $l->taxable, 29576);
check('Stand ₹349 reconciles', $l->taxable + $l->cgst + $l->sgst, 34900);
$l = $g->line(10000, 3, '18', false, false);
check('Exclusive 3×₹100 tax 54', $l->tax(), 5400);
check('Exclusive total 354', $l->total, 35400);
$l = $g->line(149900, 1, '18', true, false, 50000);
check('Discounted ₹999 taxable 846.61', $l->taxable, 84661);
check('Odd tax splits reconcile', array_sum($g->split(1, false)), 1);
check('Interstate GJ→MH', GstCalculator::isInterstate('24', '27'), true);
check('Intrastate GJ→GJ', GstCalculator::isInterstate('24', '24'), false);
check('POS uses GSTIN state for B2B', GstCalculator::placeOfSupply(['gstin' => '27AAPFU0939F1ZV', 'state_code' => '24'], null, false), '27');
check('POS uses ship-to for goods', GstCalculator::placeOfSupply(['state_code' => '24'], ['state_code' => '07'], true), '07');

echo "Money\n";
check('fromRupees', Money::fromRupees('1499.5'), 149950);
check('toRupees', Money::toRupees(127034), '1270.34');
check('Indian format', Money::format(12703400), '₹1,27,034.00');
check('allocate sums exactly', array_sum(Money::allocate(10001, [1, 1, 1])), 10001);
check('divRound half up', Money::divRound(5, 2), 3);

echo "Commission\n";
check('20% of ₹1,270.34 = ₹254.07', CommissionMath::amount(127034, 'percent', '20'), 25407);
check('basis from ₹1,499 incl', CommissionMath::basisFromInclusive(149900, '18'), 127034);
check('fixed capped at basis', CommissionMath::amount(5000, 'fixed', '100'), 5000);
check('half refund reverses half', CommissionMath::reversal(25407, 127034, 63517), 12704);
check('full refund reverses all', CommissionMath::reversal(25407, 127034, 127034), 25407);

echo "Financial year & numbering\n";
check('FY Nov 2026', FinancialYear::code(new DateTimeImmutable('2026-11-24', new DateTimeZone('Asia/Kolkata'))), '2627');
check('FY 31 Mar 2027', FinancialYear::code(new DateTimeImmutable('2027-03-31 23:00', new DateTimeZone('Asia/Kolkata'))), '2627');
check('FY 1 Apr 2027', FinancialYear::code(new DateTimeImmutable('2027-04-01 00:30', new DateTimeZone('Asia/Kolkata'))), '2728');
check('Invoice number', FinancialYear::documentNumber('AR', '2627', 1), 'AR/2627/000001');
try {
    FinancialYear::documentNumber('APOLLOREV', '2627', 1);
    check('Long prefix rejected', false, true);
} catch (LengthException) {
    check('Long prefix rejected', true, true);
}

echo "GSTIN\n";
check('valid GSTIN', Gstin::isValid('27AAPFU0939F1ZV'), true);
check('bad checksum', Gstin::isValid('27AAPFU0939F1ZA'), false);
check('state mismatch', Gstin::isValid('27AAPFU0939F1ZV', '24'), false);
check('bad format', Gstin::isValid('XYZ'), false);

echo "TOTP\n";
check('RFC6238 vector t=59', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59), '287082');
check('RFC6238 vector t=1111111109', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1111111109), '081804');
$s = Totp::generateSecret();
check('verify current code', Totp::verify($s, Totp::code($s)), true);
check('reject wrong code', Totp::verify($s, '000000') && Totp::code($s) !== '000000', false);

echo "Security helpers\n";
check('google review url ok', SafeRedirect::isAllowedGoogleReviewUrl('https://g.page/r/CabcXYZ/review'), true);
check('search.google.com ok', SafeRedirect::isAllowedGoogleReviewUrl('https://search.google.com/local/writereview?placeid=abc'), true);
check('http rejected', SafeRedirect::isAllowedGoogleReviewUrl('http://g.page/r/x/review'), false);
check('evil host rejected', SafeRedirect::isAllowedGoogleReviewUrl('https://g.page.evil.com/r'), false);
check('userinfo trick rejected', SafeRedirect::isAllowedGoogleReviewUrl('https://g.page@evil.com/'), false);
check('javascript rejected', SafeRedirect::isAllowedGoogleReviewUrl('javascript:alert(1)'), false);
$sig = hash_hmac('sha256', 'order_1|pay_1', 'secret');
check('razorpay payment signature', RazorpaySignature::verifyPayment('order_1', 'pay_1', $sig, 'secret'), true);
check('razorpay tampered signature', RazorpaySignature::verifyPayment('order_1', 'pay_2', $sig, 'secret'), false);
check('razorpay webhook', RazorpaySignature::verifyWebhook('{"a":1}', hash_hmac('sha256', '{"a":1}', 'wh'), 'wh'), true);
check('empty secret never verifies', RazorpaySignature::verifyWebhook('x', hash_hmac('sha256', 'x', ''), ''), false);
check('formula injection neutralised', SpreadsheetSafe::cell('=HYPERLINK("x")'), '\'=HYPERLINK("x")');
check('negative numbers untouched', SpreadsheetSafe::cell('-12.5'), '-12.5');

echo "Words\n";
check('amount in words', AmountInWords::inr(149900), 'Rupees One Thousand Four Hundred Ninety Nine Only');
check('lakh in words', AmountInWords::inr(12703450), 'Rupees One Lakh Twenty Seven Thousand Thirty Four and Fifty Paise Only');

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail ? 1 : 0);
