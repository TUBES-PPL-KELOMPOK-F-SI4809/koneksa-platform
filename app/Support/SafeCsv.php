<?php

namespace App\Support;

/**
 * Netralkan sel CSV yang dapat dieksekusi sebagai formula oleh spreadsheet
 * (CSV/formula injection) pada ekspor laporan (NFR-04, NFR-05).
 */
final class SafeCsv
{
    /**
     * @param  array<int, mixed>  $cells
     * @return array<int, mixed>
     */
    public static function row(array $cells): array
    {
        return array_map(static function (mixed $cell): mixed {
            if (! is_string($cell) || $cell === '' || $cell === '-') {
                return $cell;
            }

            // Angka negatif standar (-5000) aman, namun angka bertanda + atau spasi diikuti formula tetap dinetralkan.
            if (is_numeric($cell) && $cell[0] !== '+' && ! ctype_space($cell[0])) {
                return $cell;
            }

            $trimmed = ltrim($cell, " \t\r\n");
            $leading = $cell[0];
            $startsFormula = $trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true) && $trimmed !== '-';
            $startsControl = in_array($leading, ["\t", "\r", "\n"], true);

            return ($startsFormula || $startsControl) ? "'".$cell : $cell;
        }, $cells);
    }
}
