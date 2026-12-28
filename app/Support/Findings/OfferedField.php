<?php

namespace App\Support\Findings;

/**
 * One field a finding offers to accept: the item's value now beside the scanned one, as the audit log records them.
 */
final readonly class OfferedField
{
    /**
     * @param  string  $field  the item field, or `vendor` for the vendor by name
     * @param  bool  $suggestion  a scanned value for a person's field the item leaves empty
     * @param  bool  $ticked  whether it starts ticked
     * @param  bool  $fixed  always accepted, whatever is ticked
     */
    public function __construct(
        public string $field,
        public mixed $now,
        public mixed $scanned,
        public bool $suggestion,
        public bool $ticked,
        public bool $fixed = false,
    ) {}
}
