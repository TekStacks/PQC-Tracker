<?php

namespace App\Queries\Questionnaires;

use App\Models\Attachment;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One questionnaire attachment by id, for people who read questionnaires, never for a token.
 */
class FindAttachment
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without questionnaires.view, or through an API token
     * @throws ModelNotFoundException when there is no attachment with the id
     */
    public function handle(Actor $actor, int $id): Attachment
    {
        $this->ensurePermitted($actor->channel !== Channel::Api && $this->permission->allows($actor, 'questionnaires.view'));

        return Attachment::query()->findOrFail($id);
    }
}
