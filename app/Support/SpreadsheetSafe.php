<?php

namespace App\Support;

/** Prevents CSV/XLSX formula injection: text cells beginning with = + - @ tab or CR are prefixed with an apostrophe. */
final class SpreadsheetSafe
{
    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }
        if (preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value)) {
            return "'".$value;
        }

        return $value;
    }

    public static function row(array $row): array
    {
        return array_map([self::class, 'cell'], $row);
    }
}
