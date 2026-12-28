<?php

namespace App\Queries\Questionnaires;

use App\Models\Questionnaire;
use App\Models\Vendor;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * A vendor's questionnaire rounds, the latest added first, each with its attachments.
 */
class ListVendorQuestionnaires
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, Questionnaire>
     *
     * @throws AuthorizationException without questionnaires.view
     */
    public function handle(Actor $actor, Vendor $vendor): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'questionnaires.view'));

        return $vendor->questionnaires()->with('attachments')->orderByDesc('id')->get();
    }
}
