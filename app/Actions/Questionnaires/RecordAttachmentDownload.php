<?php

namespace App\Actions\Questionnaires;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Attachment;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Records that someone downloaded a questionnaire attachment, naming the file by its name, size and sha256.
 */
class RecordAttachmentDownload extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without questionnaires.view
     */
    public function handle(Actor $actor, Attachment $attachment): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'questionnaires.view'));

        $this->transaction(function () use ($actor, $attachment): void {
            $round = $attachment->questionnaire;

            $this->record($actor, $round, 'attachment.downloaded',
                "Downloaded {$attachment->file_name} from questionnaire round {$round->round_label} for {$round->vendor->name}",
                [], $attachment->auditValues());
        });
    }
}
