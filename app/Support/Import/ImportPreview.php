<?php

namespace App\Support\Import;

/**
 * What an import would do: each row's outcome, the columns it did not use, and a fingerprint of the plan that a
 * commit checks it still matches.
 */
final readonly class ImportPreview
{
    /**
     * @param  list<ImportRow>  $rows  every row that is not empty, in file order
     * @param  list<string>  $unknownColumns  headers the tracker does not know, as written
     * @param  list<string>  $ignoredColumns  headers the tracker knows and never imports, as written
     * @param  list<string>  $newVendors  the vendors a commit creates, each once with the name as first typed
     */
    public function __construct(
        public array $rows,
        public array $unknownColumns,
        public array $ignoredColumns,
        public string $fingerprint,
        public array $newVendors = [],
    ) {}

    public function count(ImportOutcome $outcome): int
    {
        return count(array_filter($this->rows, fn (ImportRow $row): bool => $row->outcome === $outcome));
    }
}
