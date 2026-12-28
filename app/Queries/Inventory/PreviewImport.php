<?php

namespace App\Queries\Inventory;

use App\Exceptions\ActionRefused;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Import\ImportPlanner;
use App\Support\Import\ImportPreview;
use App\Support\Import\ImportUpload;
use App\Support\Import\ImportUploads;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * What committing a staged file would do to the inventory, row by row.
 */
class PreviewImport
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without inventory.import
     * @throws ActionRefused when the upload is not this person's or is gone
     */
    public function handle(Actor $actor, ImportUpload $upload): ImportPreview
    {
        $this->ensurePermitted($this->permission->allows($actor, 'inventory.import'));

        return (new ImportPlanner)->plan(ImportUploads::contents($actor, $upload));
    }
}
