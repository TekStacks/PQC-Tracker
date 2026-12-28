<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Import\ImportCsv;
use App\Support\Import\ImportPlanner;
use App\Support\Import\ImportUpload;
use App\Support\Import\ImportUploads;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;

/**
 * Keeps an uploaded CSV for its preview, refusing a file that is too large, too long, not UTF-8 or that has no column
 * to match rows on. Writes nothing to the inventory.
 */
class StageImport extends Action implements BrowserOnly
{
    public const int MAX_BYTES = 5 * 1024 * 1024;

    public const int MAX_ROWS = 5000;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without inventory.import
     * @throws ActionRefused when the file cannot be imported
     */
    public function handle(Actor $actor, UploadedFile $file): ImportUpload
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'inventory.import'));

        if ($file->getSize() > self::MAX_BYTES) {
            throw new ActionRefused('The file is over 5 MB.');
        }

        $text = (string) file_get_contents($file->getRealPath());

        if (! mb_check_encoding($text, 'UTF-8')) {
            throw new ActionRefused('The file is not UTF-8 text. Save it from Excel as CSV UTF-8.');
        }

        $csv = ImportCsv::read($text);

        if (count($csv['rows']) > self::MAX_ROWS) {
            throw new ActionRefused('The file has more than 5,000 rows.');
        }

        $fields = array_intersect_key(ImportPlanner::headers(), array_flip(array_map(ImportPlanner::normalize(...), $csv['header'])));

        if (array_intersect($fields, ['host', 'system_name']) === []) {
            throw new ActionRefused('The file has no Host or System or endpoint column.');
        }

        return ImportUploads::store($actor, $file);
    }
}
