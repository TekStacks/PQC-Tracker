<?php

namespace App\Queries\Questionnaires;

use App\Models\Questionnaire;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One questionnaire round of a vendor by id, with its vendor.
 */
class FindQuestionnaire
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without questionnaires.view
     * @throws ModelNotFoundException when the vendor has no round with the id
     */
    public function handle(Actor $actor, int $vendorId, int $id): Questionnaire
    {
        $this->ensurePermitted($this->permission->allows($actor, 'questionnaires.view'));

        return Questionnaire::query()->with('vendor')->where('vendor_id', $vendorId)->findOrFail($id);
    }
}
