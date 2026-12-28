<?php

namespace App\Actions\Questionnaires;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Attachment;
use App\Models\Questionnaire;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\AttachmentRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Attaches a vendor's reply file to a questionnaire round. The file is stored on the private disk under a generated
 * name; the name it was uploaded as is kept only as a label.
 */
class AttachQuestionnaireFile extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without questionnaires.edit
     * @throws ValidationException when the file is not a PDF, DOCX or XLSX up to 20 MB
     */
    public function handle(Actor $actor, Questionnaire $round, UploadedFile $file): Attachment
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'questionnaires.edit'));

        $extension = AttachmentRules::validate($file);
        $path = AttachmentRules::FOLDER.'/'.Str::uuid().'.'.$extension;
        $disk = Storage::disk('local');
        $disk->putFileAs(AttachmentRules::FOLDER, $file, basename($path));

        try {
            return $this->transaction(function () use ($actor, $round, $file, $path): Attachment {
                $attachment = $round->attachments()->create([
                    'file_name' => Str::limit(basename($file->getClientOriginalName()), 200, ''),
                    'size' => (int) $file->getSize(),
                    'sha256' => (string) hash_file('sha256', (string) $file->getRealPath()),
                    'path' => $path,
                ]);

                $this->record($actor, $round, 'attachment.added',
                    "Attached {$attachment->file_name} to questionnaire round {$round->round_label} for {$round->vendor->name}",
                    [], $attachment->auditValues());

                return $attachment;
            });
        } catch (Throwable $e) {
            $disk->delete($path);

            throw $e;
        }
    }
}
