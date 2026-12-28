<?php

namespace App\Queries\Inventory;

/**
 * A published item as the published view shows it: its id, the name to list it by, and its visible fields only, as
 * text.
 */
final readonly class PublishedItem
{
    /**
     * @param  string  $label  the system name when it is visible and set, else "Item <id>"
     * @param  array<string, string>  $values  the visible fields' values as shown, keyed by field, in the view's order
     */
    public function __construct(
        public int $id,
        public string $label,
        public array $values,
    ) {}
}
