<?php

namespace App\Queries\Questionnaires;

use App\Models\Vendor;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every active vendor by name with the rounds that give its questionnaire status.
 */
class ListQuestionnaireStatuses
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, Vendor> each with latestSentQuestionnaire and latestQuestionnaire loaded
     *
     * @throws AuthorizationException without questionnaires.view
     */
    public function handle(Actor $actor): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'questionnaires.view'));

        return Vendor::query()
            ->whereNull('retired_at')
            ->with(['latestSentQuestionnaire', 'latestQuestionnaire'])
            ->orderByRaw('lower(name)')
            ->get();
    }
}
