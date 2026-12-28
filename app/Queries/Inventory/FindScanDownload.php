<?php

namespace App\Queries\Inventory;

use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Organization;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * The path of a scan script or the workbook as this release ships them, for people who import, never for a token.
 */
class FindScanDownload
{
    use ChecksPermission;

    /** The files offered, by the name they ship under. */
    public const array FILES = ['tls-inventory.sh', 'tls-inventory.ps1', self::WORKBOOK];

    private const string WORKBOOK = 'crypto-inventory.xlsx';

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without inventory.import, or through an API token
     * @throws ModelNotFoundException when the name is not one of the files offered
     */
    public function handle(Actor $actor, string $name): string
    {
        $this->ensurePermitted($actor->channel !== Channel::Api && $this->permission->allows($actor, 'inventory.import'));

        if (! in_array($name, self::FILES, true)) {
            throw new ModelNotFoundException("[{$name}] is not a download.");
        }

        return base_path('docs/samples/'.$name);
    }

    /**
     * The name a file downloads as: the workbook leads with the organization's name when one is set.
     */
    public static function downloadName(string $file): string
    {
        $organization = Str::slug(Organization::name() ?? '');

        return $file === self::WORKBOOK && $organization !== '' ? "{$organization}-{$file}" : $file;
    }
}
