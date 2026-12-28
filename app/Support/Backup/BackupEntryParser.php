<?php

namespace App\Support\Backup;

use Closure;

/**
 * Splits a backup archive's decrypted bytes, fed in any pieces, into its named files.
 */
final class BackupEntryParser
{
    private string $buffer = '';

    /** @var resource|null */
    private $stream = null;

    private int $remaining = 0;

    private bool $ended = false;

    /** @var list<string> */
    private array $names = [];

    /**
     * @param  Closure(string): resource  $open  opens a writable stream for an archive name
     */
    public function __construct(private Closure $open) {}

    /**
     * @throws BackupUnreadable when bytes follow the end of the list or a name repeats
     */
    public function feed(string $bytes): void
    {
        $this->buffer .= $bytes;

        while ($this->buffer !== '') {
            if ($this->ended) {
                throw BackupUnreadable::damaged();
            }

            if ($this->stream !== null) {
                $piece = substr($this->buffer, 0, $this->remaining);
                fwrite($this->stream, $piece);
                $this->remaining -= strlen($piece);
                $this->buffer = substr($this->buffer, strlen($piece));
                if ($this->remaining === 0) {
                    fclose($this->stream);
                    $this->stream = null;
                }

                continue;
            }

            if (strlen($this->buffer) < 2) {
                return;
            }
            $length = unpack('n', $this->buffer)[1];
            if ($length === 0) {
                $this->ended = true;
                $this->buffer = substr($this->buffer, 2);

                continue;
            }
            if (strlen($this->buffer) < 2 + $length + 8) {
                return;
            }

            $name = substr($this->buffer, 2, $length);
            $this->remaining = unpack('J', substr($this->buffer, 2 + $length, 8))[1];
            $this->buffer = substr($this->buffer, 2 + $length + 8);
            if (in_array($name, $this->names, true) || $this->remaining < 0) {
                throw BackupUnreadable::damaged();
            }
            $this->names[] = $name;
            $this->stream = ($this->open)($name);
            if ($this->remaining === 0) {
                fclose($this->stream);
                $this->stream = null;
            }
        }
    }

    /**
     * Whether the list ended with every file whole.
     */
    public function finished(): bool
    {
        return $this->ended && $this->stream === null;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return $this->names;
    }
}
