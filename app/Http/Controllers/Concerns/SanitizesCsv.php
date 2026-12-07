<?php

namespace App\Http\Controllers\Concerns;

/**
 * Netralisasi sel CSV dari injection formula spreadsheet (=, +, -, @, tab, CR
 * diawali petik satu agar Excel/Google Sheets memperlakukannya sebagai teks).
 */
trait SanitizesCsv
{
    protected function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
