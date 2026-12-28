<?php

namespace App\Support\Findings;

/**
 * One posted row a scan token sent, read for matching: its host and port, and its fields typed for the item.
 */
final readonly class ScannedRow
{
    /**
     * @param  int  $row  the row's position in the posted array, from 1
     * @param  array<string, mixed>  $raw  the row as posted
     * @param  array<string, mixed>  $values  the fields the row reports, by item field, with the vendor by name
     */
    public function __construct(
        public int $row,
        public string $host,
        public int $port,
        public array $raw,
        public array $values,
    ) {}

    public function hostPort(): string
    {
        return "{$this->host}:{$this->port}";
    }
}
