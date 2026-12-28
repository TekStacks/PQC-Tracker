<?php

namespace App\Queries\Audit;

/**
 * What the audit log is narrowed to. Built from untrusted input: a value it does not recognize is dropped, so it
 * filters nothing.
 */
final readonly class AuditFilter
{
    /**
     * @param  ?string  $from  the first day, as YYYY-MM-DD
     * @param  ?string  $to  the last day, as YYYY-MM-DD
     */
    public function __construct(
        public ?int $user = null,
        public ?int $item = null,
        public ?string $action = null,
        public ?string $from = null,
        public ?string $to = null,
    ) {}

    /**
     * Reads the filter from request input such as the page's URL.
     *
     * @param  array<string, mixed>  $input  keys user (a user's id), item (an item's id), action (an event such as
     *                                       item.updated), from and to (days as YYYY-MM-DD, both included)
     */
    public static function fromArray(array $input): self
    {
        $text = fn (string $key): ?string => is_scalar($input[$key] ?? null) && trim((string) $input[$key]) !== ''
            ? trim((string) $input[$key])
            : null;
        $id = fn (string $key): ?int => $text($key) !== null && ctype_digit($text($key)) ? (int) $text($key) : null;
        $day = function (string $key) use ($text): ?string {
            $value = $text($key);

            return $value !== null && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) === 1
                && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
        };

        return new self(user: $id('user'), item: $id('item'), action: $text('action'), from: $day('from'), to: $day('to'));
    }

    /**
     * The filter as the input fromArray() reads, with only the keys that narrow the log.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter([
            'user' => $this->user === null ? null : (string) $this->user,
            'item' => $this->item === null ? null : (string) $this->item,
            'action' => $this->action,
            'from' => $this->from,
            'to' => $this->to,
        ], fn (?string $value): bool => $value !== null);
    }
}
