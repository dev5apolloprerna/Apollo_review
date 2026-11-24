<?php

namespace App\Services\Finance;

use App\Models\GatewaySettlement;
use App\Models\Payment;
use App\Services\Payments\RazorpayGateway;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Settlement reconciliation from the Razorpay recon API or an uploaded CSV/XLSX-as-CSV report.
 * Each row is matched to a payment; amount/fee mismatches are flagged as discrepancies for manual review.
 * Actual gateway fees from settlements overwrite planning estimates on the payment record.
 */
class SettlementImportService
{
    public function __construct(private RazorpayGateway $gateway) {}

    /** Expected CSV headers (Razorpay settlement recon report): entity_id, type, amount, fee, tax, settlement_id, settled_at, settlement_utr */
    public function importCsv(string $path): array
    {
        $fh = fopen($path, 'r');
        $headers = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($fh) ?: []);
        $rows = [];
        while (($line = fgetcsv($fh)) !== false) {
            if (count($line) === count($headers)) {
                $rows[] = array_combine($headers, $line);
            }
        }
        fclose($fh);

        return $this->ingest(array_map(fn ($r) => [
            'entity_id' => $r['entity_id'] ?? $r['payment_id'] ?? '', 'type' => $r['type'] ?? 'payment',
            'amount' => Money::fromRupees($r['amount'] ?? '0'), 'fee' => Money::fromRupees($r['fee'] ?? '0'), 'tax' => Money::fromRupees($r['tax'] ?? '0'),
            'settlement_id' => $r['settlement_id'] ?? '', 'settled_at' => $r['settled_at'] ?? null, 'utr' => $r['settlement_utr'] ?? $r['utr'] ?? null,
        ], $rows));
    }

    public function importFromApi(\DateTimeInterface $day): array
    {
        $rows = [];
        $skip = 0;
        do {
            $res = $this->gateway->settlements((int) $day->format('Y'), (int) $day->format('n'), (int) $day->format('j'), $skip);
            foreach ($res['items'] ?? [] as $i) {
                $rows[] = ['entity_id' => $i['entity_id'], 'type' => $i['type'], 'amount' => (int) $i['amount'], 'fee' => (int) ($i['fee'] ?? 0), 'tax' => (int) ($i['tax'] ?? 0),
                    'settlement_id' => $i['settlement_id'] ?? '', 'settled_at' => isset($i['settled_at']) ? date('Y-m-d', $i['settled_at']) : null, 'utr' => $i['settlement_utr'] ?? null];
            }
            $skip += 100;
        } while (count($res['items'] ?? []) === 100);

        return $this->ingest($rows);
    }

    private function ingest(array $rows): array
    {
        $stats = ['rows' => 0, 'matched' => 0, 'discrepancies' => 0];
        DB::transaction(function () use ($rows, &$stats) {
            foreach (collect($rows)->filter(fn ($r) => $r['settlement_id'] && $r['entity_id'])->groupBy('settlement_id') as $sid => $items) {
                $s = GatewaySettlement::firstOrCreate(['settlement_id' => $sid], ['settlement_date' => $items[0]['settled_at'], 'utr' => $items[0]['utr'], 'status' => 'settled']);
                foreach ($items as $r) {
                    $stats['rows']++;
                    $payment = $r['type'] === 'payment' ? Payment::where('gateway_payment_id', $r['entity_id'])->first() : null;
                    $settled = $r['type'] === 'payment' ? $r['amount'] - $r['fee'] : -abs($r['amount']);
                    $disc = null;
                    if ($r['type'] === 'payment') {
                        if (! $payment) {
                            $disc = 'Payment not found in Apollo Review';
                        } elseif ((int) $payment->amount !== (int) $r['amount']) {
                            $disc = 'Amount mismatch: recorded '.inr($payment->amount).', settled '.inr($r['amount']);
                        }
                    }
                    $s->items()->updateOrCreate(['entity_type' => $r['type'], 'entity_id' => $r['entity_id']], [
                        'payment_id' => $payment?->id, 'amount' => $r['amount'], 'fee' => $r['fee'], 'tax' => $r['tax'],
                        'settled_amount' => $settled, 'matched' => $disc === null, 'discrepancy' => $disc,
                    ]);
                    if ($payment && ! $disc) {
                        $payment->update(['gateway_fee' => $r['fee'] - $r['tax'], 'gateway_fee_tax' => $r['tax']]);
                        $stats['matched']++;
                    }
                    if ($disc) {
                        $stats['discrepancies']++;
                    }
                }
                $items2 = $s->items()->get();
                $s->update([
                    'amount' => $items2->sum('settled_amount'), 'fees' => $items2->sum('fee'), 'tax' => $items2->sum('tax'),
                    'status' => $items2->contains('matched', false) ? 'discrepancy' : 'reconciled',
                ]);
            }
        });

        return $stats;
    }
}
