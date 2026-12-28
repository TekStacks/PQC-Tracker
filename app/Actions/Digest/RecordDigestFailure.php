<?php

namespace App\Actions\Digest;

use App\Actions\Action;
use App\Models\Stakeholder;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Records on a month's digest run that one stakeholder's digest could not be delivered, with an audit entry that
 * names the stakeholder but not the address or the error. Only the system records it.
 */
class RecordDigestFailure extends Action
{
    /**
     * @param  string  $period  the run's month, such as "2026-11"
     * @param  string|null  $email  the address it was queued to
     * @param  string  $error  why delivery failed, kept on the run only
     *
     * @throws AuthorizationException for anyone but the system
     */
    public function handle(Actor $actor, string $period, int $stakeholderId, ?string $email, string $error): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::System);

        $this->transaction(function () use ($actor, $period, $stakeholderId, $email, $error): void {
            $run = DB::table('digest_runs')->where('period', $period)->lockForUpdate()->first();
            if ($run === null) {
                return;
            }

            $failures = json_decode($run->failures, true);
            $failures[] = ['stakeholder_id' => $stakeholderId, 'email' => $email, 'error' => $error];
            DB::table('digest_runs')->where('id', $run->id)->update(['failures' => json_encode($failures), 'updated_at' => now()]);

            $stakeholder = Stakeholder::query()->find($stakeholderId);
            $month = CarbonImmutable::createFromFormat('!Y-m', $period)->format('F Y');
            $this->record($actor, $stakeholder, 'digest.failed',
                "Digest for {$month} could not be delivered to ".($stakeholder->name ?? "stakeholder #{$stakeholderId}"),
                [], ['period' => $period, 'stakeholder_id' => $stakeholderId]);
        });
    }
}
