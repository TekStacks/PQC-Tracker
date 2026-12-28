<?php

namespace App\Actions;

use App\Exceptions\BrowserOnlyException;
use App\Models\AuditEntry;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Audit\AuditNet;
use App\Support\Audit\Recorder;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The base of every write. An action guards first, then makes its change and records its audit entry inside one
 * transaction, so both commit or neither does. Nested actions share the outer transaction.
 *
 * @api
 */
abstract class Action
{
    /**
     * The first call in handle(), and the only way an action checks permission. Refuses a browser only action from
     * the API before the permission check runs.
     *
     * @param  Closure(): bool  $permitted  whether the Actor may do this
     *
     * @throws BrowserOnlyException
     * @throws AuthorizationException
     */
    protected function guard(Actor $actor, Closure $permitted): void
    {
        if ($this instanceof BrowserOnly && $actor->channel === Channel::Api) {
            throw new BrowserOnlyException(class_basename($this), $this->browserUrl());
        }

        if (! $permitted()) {
            throw new AuthorizationException;
        }
    }

    /**
     * The page that does this action in the browser, for the API to link to when it refuses it.
     */
    protected function browserUrl(): ?string
    {
        return null;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    protected function transaction(Closure $work): mixed
    {
        AuditNet::enterAction();

        try {
            return DB::transaction($work);
        } finally {
            AuditNet::leaveAction();
        }
    }

    /**
     * Records the audit entry for a change, naming the Actor given.
     *
     * @param  array<string, mixed>  $before  the changed fields as they were
     * @param  array<string, mixed>  $after  the changed fields as they are now
     */
    protected function record(Actor $actor, ?Model $subject, string $event, string $sentence, array $before = [], array $after = []): AuditEntry
    {
        return app(Recorder::class)->record($actor, $subject, $event, $sentence, $before, $after);
    }
}
