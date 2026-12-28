<?php

namespace App\Queries\Audit;

use App\Models\AuditEntry;
use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * What the audit log's filters offer: the users, items and actions that appear in it.
 */
class AuditLogChoices
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return array{users: array<int, string>, items: array<int, string>, actions: list<string>} users and items by
     *                                                                                            id, sorted by name
     *
     * @throws AuthorizationException without audit.view
     */
    public function handle(Actor $actor): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'audit.view'));

        // Each user under the name on their latest entry.
        $users = AuditEntry::query()
            ->whereIn('id', AuditEntry::query()->selectRaw('max(id)')->whereNotNull('causer_id')->groupBy('causer_id'))
            ->pluck('causer_name', 'causer_id')
            ->map(fn (?string $name, int $id): string => $name ?? "User {$id}")
            ->sort(SORT_NATURAL | SORT_FLAG_CASE);

        $items = Item::query()
            ->whereIn('id', AuditEntry::query()->select('subject_id')->where('subject_type', (new Item)->getMorphClass()))
            ->get()
            ->mapWithKeys(fn (Item $item): array => [$item->id => $item->label()])
            ->sort(SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'users' => $users->all(),
            'items' => $items->all(),
            'actions' => AuditEntry::query()->distinct()->orderBy('event')->pluck('event')->all(),
        ];
    }
}
