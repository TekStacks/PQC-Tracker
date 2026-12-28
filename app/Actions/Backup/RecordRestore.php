<?php

namespace App\Actions\Backup;

use App\Actions\Action;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Records in the restored database that a backup was restored over it, naming the backup file. Only the system
 * records it.
 */
class RecordRestore extends Action
{
    /**
     * @param  string  $backup  the restored backup's file name
     *
     * @throws AuthorizationException for anyone but the system
     */
    public function handle(Actor $actor, string $backup): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::System);

        $this->transaction(fn () => $this->record($actor, null, 'backup.restored', "Restored the backup {$backup}", [], ['backup' => $backup]));
    }
}
