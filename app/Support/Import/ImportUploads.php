<?php

namespace App\Support\Import;

use App\Exceptions\ActionRefused;
use App\Support\Actor\Actor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Where staged import files live: on the private disk, outside the web root, in a folder per person, until the import
 * is committed or cancelled or the file is a day old.
 */
final class ImportUploads
{
    private const string FOLDER = 'imports';

    public static function store(Actor $actor, UploadedFile $file): ImportUpload
    {
        $upload = new ImportUpload((string) Str::uuid(), Str::limit(basename($file->getClientOriginalName()), 200, ''));

        Storage::disk('local')->putFileAs(self::folder($actor), $file, "{$upload->id}.csv");

        return $upload;
    }

    /**
     * @throws ActionRefused when the file is not this person's or is gone
     */
    public static function contents(Actor $actor, ImportUpload $upload): string
    {
        $path = self::path($actor, $upload);

        if ($path === null || ! Storage::disk('local')->exists($path)) {
            throw new ActionRefused('That upload is gone. Upload the file again.');
        }

        return (string) Storage::disk('local')->get($path);
    }

    public static function delete(Actor $actor, ImportUpload $upload): void
    {
        $path = self::path($actor, $upload);

        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * Deletes every staged file older than the hours given.
     *
     * @return int how many were deleted
     */
    public static function purge(int $hours = 24): int
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subHours($hours)->getTimestamp();
        $old = array_filter($disk->allFiles(self::FOLDER), fn (string $path): bool => $disk->lastModified($path) < $cutoff);

        $disk->delete(array_values($old));

        return count($old);
    }

    private static function folder(Actor $actor): string
    {
        return self::FOLDER.'/'.($actor->person?->getKey() ?? 'system');
    }

    private static function path(Actor $actor, ImportUpload $upload): ?string
    {
        return Str::isUuid($upload->id) ? self::folder($actor)."/{$upload->id}.csv" : null;
    }
}
