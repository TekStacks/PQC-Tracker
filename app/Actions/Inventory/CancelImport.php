<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Import\ImportUpload;
use App\Support\Import\ImportUploads;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Drops a staged import file without importing it.
 */
class CancelImport extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without inventory.import
     */
    public function handle(Actor $actor, ImportUpload $upload): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'inventory.import'));

        ImportUploads::delete($actor, $upload);
    }
}
