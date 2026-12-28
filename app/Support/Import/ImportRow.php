<?php

namespace App\Support\Import;

/**
 * One row of an import preview: its outcome, the item it matched, and what it changes.
 */
final readonly class ImportRow
{
    /**
     * @param  int  $row  the row's number in the file, the header being row 1
     * @param  string|null  $reason  why the row is skipped
     * @param  bool  $retiredMatch  whether a new item's host and port, or name, belongs to a retired item
     * @param  array<string, array{0: mixed, 1: mixed}>  $changes  before and after per field, as the audit log records them
     * @param  list<string>  $flags  cells that were left unchanged and why
     * @param  int|null  $itemId  the item an update changes
     * @param  array<string, mixed>  $values  the fields to write, typed for the model
     * @param  string|null  $newVendor  the name of the vendor the import creates for this row, as typed
     */
    public function __construct(
        public int $row,
        public ImportOutcome $outcome,
        public string $label,
        public ?string $reason = null,
        public bool $retiredMatch = false,
        public array $changes = [],
        public array $flags = [],
        public ?int $itemId = null,
        public array $values = [],
        public ?string $newVendor = null,
    ) {}
}
