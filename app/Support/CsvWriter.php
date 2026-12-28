<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Writes a CSV for Excel: a leading UTF-8 BOM, CRLF line endings, dates as YYYY-MM-DD, and any cell starting with
 * =, +, -, @, a tab or a carriage return prefixed with a single quote so Excel never runs it as a formula.
 */
final class CsvWriter
{
    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, scalar|CarbonInterface|null>>  $rows  each row's cells in the header's order
     */
    public static function write(array $header, iterable $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\u{FEFF}");
        fputcsv($stream, $header, eol: "\r\n", escape: '');

        foreach ($rows as $row) {
            fputcsv($stream, array_map(self::cell(...), $row), eol: "\r\n", escape: '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    private static function cell(mixed $value): string
    {
        $text = match (true) {
            $value === null => '',
            $value instanceof CarbonInterface => $value->toDateString(),
            is_bool($value) => $value ? 'Y' : 'N',
            default => (string) $value,
        };

        return in_array(substr($text, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true) ? "'{$text}" : $text;
    }
}
