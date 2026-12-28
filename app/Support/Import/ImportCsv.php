<?php

namespace App\Support\Import;

/**
 * Reads an import file's text into its header and its rows. A leading UTF-8 BOM is dropped and rows with nothing in
 * them are left out.
 */
final class ImportCsv
{
    /**
     * @return array{header: list<string>, rows: array<int, list<string>>} rows keyed by their number in the file, the
     *                                                                     header being row 1
     */
    public static function read(string $text): array
    {
        if (str_starts_with($text, "\u{FEFF}")) {
            $text = substr($text, 3);
        }

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $text);
        rewind($stream);

        $header = null;
        $rows = [];
        $number = 0;

        while (($cells = fgetcsv($stream, null, ',', '"', '')) !== false) {
            $number++;
            $cells = array_map(fn (?string $cell): string => trim((string) $cell), $cells);

            if ($header === null) {
                $header = $cells;

                continue;
            }

            if (implode('', $cells) !== '') {
                $rows[$number] = $cells;
            }
        }

        fclose($stream);

        return ['header' => $header ?? [], 'rows' => $rows];
    }
}
