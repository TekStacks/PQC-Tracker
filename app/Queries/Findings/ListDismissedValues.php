<?php

namespace App\Queries\Findings;

use App\Models\DismissedValue;
use App\Models\Finding;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The values dismissed for the findings' hosts and ports, in one read.
 */
class ListDismissedValues
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @param  iterable<Finding>  $findings
     * @return array<int, array<string, mixed>> each finding's dismissed values by field, by finding id
     *
     * @throws AuthorizationException without review_queue.view
     */
    public function handle(Actor $actor, iterable $findings): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'review_queue.view'));

        $findings = collect($findings);
        $byHostPort = [];

        DismissedValue::query()->whereIn('host', $findings->pluck('host')->unique()->all())->get()
            ->each(function (DismissedValue $value) use (&$byHostPort): void {
                $byHostPort["{$value->host}:{$value->port}"][$value->field] = $value->value;
            });

        return $findings->mapWithKeys(fn (Finding $finding): array => [$finding->id => $byHostPort["{$finding->host}:{$finding->port}"] ?? []])->all();
    }
}
