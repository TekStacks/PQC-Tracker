<?php

namespace App\Actions\Updates;

use App\Actions\Action;
use App\Models\UpdateCheck;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Asks the PQC Tracker site for the latest version and keeps it. The request is a bare GET that says nothing about
 * this install. An unreachable site or an answer that is not a plain X.Y.Z keeps the last good answer. Switched off,
 * it makes no request. Only the system runs it.
 */
class CheckForUpdate extends Action
{
    public const ENDPOINT = 'https://pqc-tracker.com/version.json';

    /**
     * @return string|null the latest version the site gave, or null when it was off or gave nothing usable
     *
     * @throws AuthorizationException for anyone but the system
     */
    public function handle(Actor $actor): ?string
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::System);

        if (! UpdateCheck::enabled()) {
            return null;
        }

        $latest = $this->ask();
        if ($latest === null) {
            return null;
        }

        $check = UpdateCheck::current() ?? new UpdateCheck;
        $before = $check->latest_version;
        if ($latest !== $before) {
            $this->transaction(function () use ($actor, $check, $before, $latest): void {
                $check->fill(['latest_version' => $latest])->save();

                $this->record($actor, $check, 'update_check.latest', "Found PQC Tracker {$latest} is the latest release",
                    ['latest_version' => $before], ['latest_version' => $latest]);
            });
        }

        return $latest;
    }

    /**
     * The version in the site's answer, or null when the site cannot be reached or answers with anything else.
     */
    private function ask(): ?string
    {
        try {
            $response = Http::withUserAgent('PQC Tracker')->accept('application/json')->timeout(10)->get(self::ENDPOINT);
            $version = $response->successful() ? $response->json('version') : null;
        } catch (Throwable) {
            return null;
        }

        return is_string($version) && preg_match('/^\d+\.\d+\.\d+$/', $version) ? $version : null;
    }
}
