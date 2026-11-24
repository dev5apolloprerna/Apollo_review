<?php

namespace Tests\Feature;

use App\Services\Billing\DocumentSequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceNumberingTest extends TestCase
{
    public function test_sequences_are_gap_free_and_reset_each_financial_year(): void
    {
        $seq = app(DocumentSequence::class);
        $n = DB::transaction(fn () => [
            $seq->next('AR', Carbon::parse('2027-03-31 12:00', 'Asia/Kolkata'))['number'],
            $seq->next('AR', Carbon::parse('2027-03-31 13:00', 'Asia/Kolkata'))['number'],
            $seq->next('AR', Carbon::parse('2027-04-01 09:00', 'Asia/Kolkata'))['number'],
            $seq->next('CN', Carbon::parse('2027-04-01 09:00', 'Asia/Kolkata'))['number'],
        ]);
        $this->assertSame(['AR/2627/000001', 'AR/2627/000002', 'AR/2728/000001', 'CN/2728/000001'], $n);
    }

    public function test_each_allocation_returns_a_new_unique_number(): void
    {
        // (The "must run inside a transaction" guard cannot be exercised here because RefreshDatabase
        // already wraps every test in a transaction.)
        $seq = app(DocumentSequence::class);
        $numbers = DB::transaction(fn () => array_map(fn () => $seq->next('AR')['number'], range(1, 25)));
        $this->assertCount(25, array_unique($numbers));
        $this->assertStringEndsWith('/000025', end($numbers));
    }
}
