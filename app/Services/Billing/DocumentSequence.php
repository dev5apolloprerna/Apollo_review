<?php

namespace App\Services\Billing;

use App\Models\InvoiceSequence;
use App\Support\FinancialYear;
use Illuminate\Support\Facades\DB;

/**
 * Gap-free, atomic numbering per series per financial year (AR/2627/000001).
 * Must be called inside the same DB transaction that inserts the document, so a rollback releases nothing
 * and the unique index on number is the final guard.
 */
class DocumentSequence
{
    /** @return array{number:string,fy:string} */
    public function next(string $prefix, ?\DateTimeInterface $date = null): array
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Document numbers must be allocated inside a transaction.');
        }
        $fy = FinancialYear::code($date ?? now());
        DB::table('invoice_sequences')->insertOrIgnore(['series' => $prefix, 'financial_year' => $fy, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $seq = InvoiceSequence::where('series', $prefix)->where('financial_year', $fy)->lockForUpdate()->firstOrFail();
        $seq->last_number++;
        $seq->save();

        return ['number' => FinancialYear::documentNumber($prefix, $fy, $seq->last_number), 'fy' => $fy];
    }
}
