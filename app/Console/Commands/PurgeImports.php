<?php

namespace App\Console\Commands;

use App\Support\Import\ImportUploads;
use Illuminate\Console\Command;

/**
 * Deletes staged import files that were neither committed nor cancelled within 24 hours.
 */
class PurgeImports extends Command
{
    protected $signature = 'tracker:purge-imports';

    protected $description = 'Delete staged import files older than 24 hours';

    public function handle(): int
    {
        $this->info('Deleted '.ImportUploads::purge(24).' staged import file(s).');

        return self::SUCCESS;
    }
}
