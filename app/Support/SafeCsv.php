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
            if (! is_string($cell) || $cell === '' || is_numeric($cell)) {
                return $cell;
            }

            return in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true) && $cell !== '-'
                ? "'".$cell
                : $cell;
        }, $cells);
    }
}
