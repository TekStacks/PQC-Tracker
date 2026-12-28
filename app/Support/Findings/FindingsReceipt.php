<?php

namespace App\Support\Findings;

/**
 * The answer to a post of findings: its batch id, how many rows landed each way, and why each rejected row was.
 */
final readonly class FindingsReceipt
{
    /**
     * @param  array{new: int, changed: int, unchanged: int, unreachable: int, rejected: int}  $counts
     * @param  list<array{row: int, reason: string}>  $rejected
     */
    public function __construct(public string $batchId, public array $counts, public array $rejected) {}

    /**
     * @param  array{batch_id: string, counts: array{new: int, changed: int, unchanged: int, unreachable: int, rejected: int}, rejected: list<array{row: int, reason: string}>}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['batch_id'], $data['counts'], $data['rejected']);
    }

    /**
     * @return array{batch_id: string, counts: array{new: int, changed: int, unchanged: int, unreachable: int, rejected: int}, rejected: list<array{row: int, reason: string}>}
     */
    public function toArray(): array
    {
        return ['batch_id' => $this->batchId, 'counts' => $this->counts, 'rejected' => $this->rejected];
    }
}
