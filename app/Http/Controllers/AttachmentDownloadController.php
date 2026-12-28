<?php

namespace App\Http\Controllers;

use App\Actions\Questionnaires\RecordAttachmentDownload;
use App\Queries\Questionnaires\FindAttachment;
use App\Support\Actor\ResolveActor;
use App\Support\AttachmentRules;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads a questionnaire attachment under the name it was attached as, with any slash or backslash replaced by an
 * underscore, always as a download, never shown inline. Each download is recorded once its response is ready.
 */
class AttachmentDownloadController extends Controller
{
    public function __invoke(int $attachment, FindAttachment $find, RecordAttachmentDownload $record, ResolveActor $resolve): StreamedResponse
    {
        $actor = $resolve->current();
        $file = $find->handle($actor, $attachment);
        $response = Storage::disk('local')->download($file->path, str_replace(['/', '\\'], '_', $file->file_name), [
            'Content-Type' => AttachmentRules::mimeFor($file->path),
        ]);
        $record->handle($actor, $file);

        return $response;
    }
}
