<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SheetsExport implements WithMultipleSheets
{
    /** @param array<string,array<int,array<string,mixed>>> $sheets */
    public function __construct(private array $sheets, private array $meta = []) {}

    public function sheets(): array
    {
        $out = [];
        foreach ($this->sheets as $name => $rows) {
            $out[] = new TableSheet(mb_substr($name, 0, 31), $rows);
        }
        $out[] = new TableSheet('Export info', collect($this->meta)->map(fn ($v, $k) => ['Field' => $k, 'Value' => is_array($v) ? json_encode($v) : $v])->values()->all());

        return $out;
    }
}
