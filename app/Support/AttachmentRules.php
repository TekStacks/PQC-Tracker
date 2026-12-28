<?php

namespace App\Support;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * What a questionnaire attachment must be: a PDF, DOCX or XLSX by both its name and its content, up to 20 MB.
 */
final class AttachmentRules
{
    /** The folder on the private disk the files are stored in. */
    public const string FOLDER = 'attachments';

    /** The largest file accepted, in kilobytes. */
    public const int MAX_KILOBYTES = 20480;

    /**
     * The types accepted: the extension for each MIME type the content may show.
     *
     * @var array<string, string>
     */
    public const array TYPES = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    /**
     * Checks the name, the size and the content, the content read from the file itself rather than the type the
     * browser claims.
     *
     * @return string the extension the file's content shows
     *
     * @throws ValidationException under the key "file"
     */
    public static function validate(UploadedFile $file): string
    {
        $wrongType = 'Attach a PDF, DOCX or XLSX file.';

        Validator::make(['file' => $file], [
            'file' => ['required', 'file', 'extensions:'.implode(',', self::TYPES), 'max:'.self::MAX_KILOBYTES],
        ], [
            'file.extensions' => $wrongType,
            'file.max' => 'The file is over 20 MB.',
        ])->validate();

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file->getRealPath());

        return self::TYPES[$mime] ?? throw ValidationException::withMessages(['file' => $wrongType]);
    }

    /**
     * The MIME type to serve a stored file as, from its extension.
     */
    public static function mimeFor(string $path): string
    {
        return array_search(pathinfo($path, PATHINFO_EXTENSION), self::TYPES, true) ?: 'application/octet-stream';
    }
}
