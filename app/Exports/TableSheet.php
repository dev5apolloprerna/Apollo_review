<?php

namespace App\Exports;

use App\Support\SpreadsheetSafe;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One worksheet: bold frozen header, autofilter, INR number format on money columns, identifiers (GSTIN, IDs,
 * invoice numbers) stored as text, formula-injection-safe cells, and a totals row for numeric money columns.
 */
class TableSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithEvents, WithColumnFormatting
{
    private const TEXT_COLS = ['gstin', 'invoice number', 'transaction id', 'gateway order id', 'settlement id', 'hsn/sac', 'state code', 'credit note', 'customer account id', 'reseller id', 'pin', 'mobile', 'utr', 'code'];

    private const NON_MONEY_NUMERIC = ['gst rate', 'cgst rate', 'sgst/utgst rate', 'igst rate', 'quantity', 'invoices', 'qty', 'count'];

    public function __construct(private string $title, private array $rows) {}

    public function array(): array
    {
        return array_map(fn ($r) => SpreadsheetSafe::row(array_values($r)), $this->rows);
    }

    public function headings(): array
    {
        return $this->rows ? array_keys($this->rows[0]) : ['No data for the selected filters'];
    }

    public function title(): string
    {
        return $this->title;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'EEF2FF']]]];
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->headings() as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $lh = strtolower($h);
            if ($this->isText($lh)) {
                $formats[$col] = '@';
            } elseif (str_contains($lh, 'date')) {
                $formats[$col] = 'yyyy-mm-dd';
            } elseif ($this->isMoney($lh)) {
                $formats[$col] = '"₹"#,##0.00';
            }
        }

        return $formats;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $e) {
            $s = $e->sheet->getDelegate();
            $s->freezePane('A2');
            $lastCol = Coordinate::stringFromColumnIndex(max(1, count($this->headings())));
            $lastRow = count($this->rows) + 1;
            $s->setAutoFilter("A1:{$lastCol}{$lastRow}");
            // Force identifiers to text so Excel never mangles GSTINs or long IDs.
            foreach ($this->headings() as $i => $h) {
                if ($this->isText(strtolower($h))) {
                    $col = Coordinate::stringFromColumnIndex($i + 1);
                    for ($r = 2; $r <= $lastRow; $r++) {
                        $cell = $s->getCell("{$col}{$r}");
                        $cell->setValueExplicit((string) $cell->getValue(), DataType::TYPE_STRING);
                    }
                }
            }
            if ($this->rows) {
                $totalRow = $lastRow + 1;
                $s->setCellValue("A{$totalRow}", 'TOTAL');
                foreach ($this->headings() as $i => $h) {
                    if ($i > 0 && $this->isMoney(strtolower($h)) && is_numeric($this->rows[0][$h] ?? null)) {
                        $col = Coordinate::stringFromColumnIndex($i + 1);
                        $s->setCellValue("{$col}{$totalRow}", "=SUBTOTAL(9,{$col}2:{$col}{$lastRow})");
                        $s->getStyle("{$col}{$totalRow}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');
                    }
                }
                $s->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->getFont()->setBold(true);
            }
        }];
    }

    private function isText(string $h): bool
    {
        foreach (self::TEXT_COLS as $t) {
            if (str_contains($h, $t)) {
                return true;
            }
        }

        return false;
    }

    private function isMoney(string $h): bool
    {
        if ($this->isText($h) || in_array($h, self::NON_MONEY_NUMERIC, true) || str_contains($h, 'rate')) {
            return false;
        }
        foreach (['amount', 'value', 'taxable', 'cgst', 'sgst', 'igst', 'total', 'price', 'discount', 'shipping', 'fee', 'revenue', 'commission', 'gateway', 'contribution', 'balance', 'round-off', 'gross', 'net', 'tds', 'ai', 'support', 'fulfilment', 'refund'] as $m) {
            if (str_contains($h, $m)) {
                return true;
            }
        }

        return false;
    }
}
