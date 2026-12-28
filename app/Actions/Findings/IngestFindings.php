<?php

namespace App\Actions\Findings;

use App\Actions\Action;
use App\Enums\FindingMatch;
use App\Enums\FindingStatus;
use App\Models\DismissedValue;
use App\Models\Finding;
use App\Models\FindingBatch;
use App\Models\Item;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use App\Support\Findings\FindingsReceipt;
use App\Support\Findings\ScannedRow;
use App\Support\Findings\ScannedRows;
use App\Support\Findings\ScanValues;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Takes the rows a scan token posts and queues each one for review.
 *
 * A row matches the active item with its host, with or without a trailing dot, and port. With no such item it is New; with a scan error it is
 * Unreachable; when a scan field it reports differs from the item it is Changed; otherwise it is unchanged and is not
 * queued. A host and port has at most one pending finding: a newer one replaces it, and an unchanged row clears it.
 * A New finding that replaces a linked one keeps its link while the linked item is active. A row whose differences a
 * reviewer already dismissed, or left unticked, is not queued either: it clears the pending finding and refreshes the
 * item as an unchanged row does, keeping a dismissed scan error off the item. A dismissed value is forgotten once a
 * scan reports another.
 */
class IngestFindings extends Action
{
    /**
     * @param  mixed  $rows  the decoded body: a list of objects keyed by the workbook's column names
     * @param  string|null  $batchId  the script's own id for the post; a repeat from the same token gets the first
     *                                answer and writes nothing
     *
     * @throws AuthorizationException when the Actor is not a scan token
     * @throws ValidationException when the batch id cannot be read, or the body is an empty or over-long list of
     *                             rows, or has no usable row
     */
    public function handle(Actor $actor, mixed $rows, ?string $batchId = null): FindingsReceipt
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::Token && $actor->token !== null);

        if ($batchId !== null && preg_match('/^[A-Za-z0-9._:-]{1,100}$/', $batchId) !== 1) {
            throw ValidationException::withMessages(['batch_id' => 'X-Batch-Id is 1 to 100 letters, digits, dots, dashes, underscores or colons.']);
        }

        if ($batchId !== null && ($receipt = $this->replay($actor, $batchId)) !== null) {
            return $receipt;
        }

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw ValidationException::withMessages(['rows' => 'Send a JSON array of rows.']);
        }

        $max = (int) config('findings.max_rows');

        if ($rows === [] || count($rows) > $max) {
            throw ValidationException::withMessages(['rows' => $rows === [] ? 'Send at least one row.' : 'Send at most '.number_format($max).' rows.']);
        }

        [$scanned, $rejected] = $this->read($rows);

        if ($scanned === []) {
            $errors = [];

            foreach ($rejected as $rejection) {
                $errors['rows.'.$rejection['row']] = $rejection['reason'];
            }

            throw ValidationException::withMessages($errors);
        }

        try {
            return $this->ingest($actor, $scanned, $rejected, $batchId ?? (string) Str::uuid());
        } catch (UniqueConstraintViolationException $e) {
            // The same batch id arrived twice at once and the other request stored it first.
            return $this->replay($actor, (string) $batchId) ?? throw $e;
        }
    }

    /**
     * The answer a batch with this id from the Actor's token was given.
     */
    private function replay(Actor $actor, string $batchId): ?FindingsReceipt
    {
        $batch = FindingBatch::query()->where('scan_token_id', (int) $actor->token->id)->where('batch_key', $batchId)->first();

        return $batch === null ? null : FindingsReceipt::fromArray($batch->receipt);
    }

    /**
     * Stores the batch, queues or refreshes each usable row, and records the batch's audit entry.
     *
     * @param  list<ScannedRow>  $scanned
     * @param  list<array{row: int, reason: string}>  $rejected
     */
    private function ingest(Actor $actor, array $scanned, array $rejected, string $batchId): FindingsReceipt
    {
        return $this->transaction(function () use ($actor, $scanned, $rejected, $batchId): FindingsReceipt {
            $batch = FindingBatch::query()->create([
                'scan_token_id' => (int) $actor->token->id,
                'batch_key' => $batchId,
                'receipt' => [],
            ]);

            $counts = ['new' => 0, 'changed' => 0, 'unchanged' => 0, 'unreachable' => 0, 'rejected' => count($rejected)];
            $refreshed = [];

            foreach ($scanned as $row) {
                // A stored host may keep the trailing dot a posted host has lost.
                $matches = Item::query()->whereIn('host', [$row->host, $row->host.'.'])->where('port', $row->port)->orderByDesc('id')->get();
                $item = $matches->firstWhere('retired_at', null);
                $match = $this->match($row, $item);
                $dismissed = $this->forget($row);
                $pending = Finding::query()->where('host', $row->host)->where('port', $row->port)
                    ->where('status', FindingStatus::Pending)->get();

                if ($match === null) {
                    $this->refresh($item, $row);
                    $this->close($pending, FindingStatus::Cleared);
                    $refreshed[] = $row->hostPort();
                    $counts['unchanged']++;

                    continue;
                }

                $counts[$match->value]++;

                if ($this->quiet($dismissed, $row, $match, $item)) {
                    $this->close($pending, FindingStatus::Cleared);

                    if ($item !== null) {
                        $this->refresh($item, $row);
                        $refreshed[] = $row->hostPort();
                    }

                    continue;
                }

                // The same scan posted again leaves its pending finding as it is.
                if ($pending->contains(fn (Finding $f): bool => $f->match === $match && $f->item_id === $item?->id && $f->values == $row->values)) {
                    continue;
                }

                $this->close($pending, FindingStatus::Replaced);

                // A New finding keeps the link a reviewer gave the one it replaces, while that item is active.
                $linked = $match !== FindingMatch::New ? null : Item::query()->whereNull('retired_at')
                    ->whereKey($pending->pluck('linked_item_id')->filter()->last())->value('id');

                Finding::query()->create([
                    'finding_batch_id' => $batch->id,
                    'row' => $row->row,
                    'host' => $row->host,
                    'port' => $row->port,
                    'match' => $match,
                    'item_id' => $item?->id,
                    'retired_item_id' => $item === null ? $matches->first()?->id : null,
                    'linked_item_id' => $linked,
                    'raw' => $row->raw,
                    'values' => $row->values,
                ]);
            }

            $receipt = new FindingsReceipt($batch->batch_key, $counts, $rejected);
            $batch->forceFill(['receipt' => $receipt->toArray()])->save();

            $this->record($actor, $batch, 'findings.received', sprintf('Received %d rows from %s: %d new, %d changed, %d unchanged, %d unreachable, %d rejected',
                array_sum($counts), $actor->token->name, ...array_values($counts)), [], ['counts' => $counts, 'refreshed' => $refreshed]);

            return $receipt;
        });
    }

    /**
     * Forgets the dismissed values for the row's host and port that the row reports otherwise, a dismissed scan error
     * included once the row reaches the host.
     *
     * @return SupportCollection<string, DismissedValue> the values still dismissed, by field
     */
    private function forget(ScannedRow $row): SupportCollection
    {
        $dismissed = DismissedValue::query()->where('host', $row->host)->where('port', $row->port)->get()->keyBy('field');

        foreach ($dismissed as $field => $value) {
            $reported = array_key_exists($field, $row->values) || $field === 'scan_error';

            if ($reported && ! ScanValues::same($field, $row->values[$field] ?? null, $value->value)) {
                $value->delete();
                $dismissed->forget($field);
            }
        }

        return $dismissed;
    }

    /**
     * Whether every value the row differs on is still dismissed for its host and port. A New row is quiet only when
     * its host and port were dismissed before.
     *
     * @param  SupportCollection<string, DismissedValue>  $dismissed
     */
    private function quiet(SupportCollection $dismissed, ScannedRow $row, FindingMatch $match, ?Item $item): bool
    {
        if ($dismissed->isEmpty()) {
            return false;
        }

        foreach ($this->differences($row, $match, $item) as $field) {
            if (! $dismissed->has($field)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The fields a queued row would differ on: a New row's every compared value and error, an Unreachable row's error,
     * and a Changed row's compared fields that differ from the item.
     *
     * @return list<string>
     */
    private function differences(ScannedRow $row, FindingMatch $match, ?Item $item): array
    {
        $current = $item?->auditValues();

        return match ($match) {
            FindingMatch::New => array_values(array_intersect(DismissedValue::FIELDS, array_keys($row->values))),
            FindingMatch::Unreachable => ['scan_error'],
            FindingMatch::Changed => array_values(array_filter(
                array_keys(array_intersect_key($row->values, array_flip(ScanValues::COMPARED))),
                fn (string $field): bool => ! ScanValues::same($field, $row->values[$field], $current[$field]),
            )),
        };
    }

    /**
     * Reads each row, keeping the last of the rows that share a host and port.
     *
     * @param  list<mixed>  $rows
     * @return array{0: list<ScannedRow>, 1: list<array{row: int, reason: string}>} the usable rows, and the rejected
     *                                                                              ones in row order
     */
    private function read(array $rows): array
    {
        $scanned = [];
        $rejected = [];

        foreach ($rows as $index => $raw) {
            $row = ScannedRows::read($index + 1, $raw);

            if (! $row instanceof ScannedRow) {
                $rejected[$index + 1] = ['row' => $index + 1, 'reason' => $row];

                continue;
            }

            if (isset($scanned[$row->hostPort()])) {
                $earlier = $scanned[$row->hostPort()]->row;
                $rejected[$earlier] = ['row' => $earlier, 'reason' => "Row {$row->row} has the same host and port."];
            }

            $scanned[$row->hostPort()] = $row;
        }

        ksort($rejected);
        $scanned = array_values($scanned);
        usort($scanned, fn (ScannedRow $a, ScannedRow $b): int => $a->row <=> $b->row);

        return [$scanned, array_values($rejected)];
    }

    /**
     * Takes pending findings out of the queue.
     *
     * @param  Collection<int, Finding>  $findings
     */
    private function close(Collection $findings, FindingStatus $status): void
    {
        foreach ($findings as $finding) {
            $finding->forceFill(['status' => $status])->save();
        }
    }

    /**
     * Sets the item's scan date and tool from a row that is not queued, and clears its scan error when the row reached
     * the host. A blank scan date is today.
     */
    private function refresh(Item $item, ScannedRow $row): void
    {
        $item->forceFill([
            'last_scan_on' => $row->values['last_scan_on'] ?? today()->toDateString(),
            'scan_tool' => $row->values['scan_tool'] ?? $item->scan_tool,
            'scan_error' => isset($row->values['scan_error']) ? $item->scan_error : null,
        ]);

        if ($item->isDirty()) {
            $item->version++;
            $item->save();
        }
    }

    /**
     * How the row compares with its item; null when it is unchanged.
     */
    private function match(ScannedRow $row, ?Item $item): ?FindingMatch
    {
        if ($item === null) {
            return FindingMatch::New;
        }

        if (isset($row->values['scan_error'])) {
            return FindingMatch::Unreachable;
        }

        $current = $item->auditValues();

        foreach (array_intersect_key($row->values, array_flip(ScanValues::COMPARED)) as $field => $value) {
            if (! ScanValues::same($field, $value, $current[$field])) {
                return FindingMatch::Changed;
            }
        }

        return null;
    }
}
