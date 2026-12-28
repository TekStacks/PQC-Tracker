<?php

namespace App\Actions\Audit;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\AuditEntry;
use App\Queries\Audit\AuditFilter;
use App\Queries\Audit\ListAuditEntries;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\CsvWriter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Exports the audit entries the filter asks for as CSV, newest first. Each export is recorded with its filter, after
 * the entries are read, so a file never holds its own export.
 */
class ExportAuditLog extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private ListAuditEntries $entries) {}

    /**
     * @return string the CSV
     *
     * @throws AuthorizationException without audit.view and inventory.export
     */
    public function handle(Actor $actor, AuditFilter $filter): string
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'audit.view') && $this->permission->allows($actor, 'inventory.export'));

        $entries = $this->entries->handle($actor, $filter);
        $input = $filter->toArray();
        $count = $entries->count();
        $sentence = "Exported {$count} audit ".Str::plural('entry', $count).' as CSV'
            .($input === [] ? '' : ' with '.implode(', ', array_map(fn (string $key, string $value): string => "{$key}={$value}", array_keys($input), $input)));

        $this->transaction(fn () => $this->record($actor, null, 'audit_log.exported', $sentence, [], ['kind' => 'audit_log', 'filter' => $input, 'rows' => $count]));

        return CsvWriter::write(
            ['When (UTC)', 'User', 'Action', 'Record', 'Summary', 'Before', 'After', 'Channel', 'IP address'],
            $entries->map(fn (AuditEntry $entry): array => [
                $entry->created_at->format('Y-m-d H:i:s'),
                $entry->causer_name ?? $entry->api_token_name ?? $entry->process_name,
                $entry->event,
                $entry->subject_type === null ? null : class_basename($entry->subject_type).' '.$entry->subject_id,
                $entry->sentence,
                $entry->old === null ? null : json_encode($entry->old, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $entry->attributes === null ? null : json_encode($entry->attributes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $entry->channel,
                $entry->ip_address,
            ]),
        );
    }
}
