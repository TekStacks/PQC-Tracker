<?php

namespace App\Actions\Questionnaires;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Attachment;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes a wrongly attached file from its questionnaire round and from the disk. The audit entry keeps its name,
 * size and sha256.
 */
class DeleteAttachment extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without questionnaires.edit
     */
    public function handle(Actor $actor, Attachment $attachment): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'questionnaires.edit'));

        $this->transaction(function () use ($actor, $attachment): void {
            $round = $attachment->questionnaire;
            $attachment->delete();

            $this->record($actor, $round, 'attachment.deleted',
                "Deleted {$attachment->file_name} from questionnaire round {$round->round_label} for {$round->vendor->name}",
                $attachment->auditValues());
        });

        Storage::disk('local')->delete($attachment->path);
    }
}
