<?php

namespace App\Support\Actor;

use App\Models\ScanToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Works out the Actor for the code running now, so every adapter builds it the same way: the signed in user on a web
 * request, the scan token on a request that carries one, otherwise the system on the current channel.
 */
class ResolveActor
{
    private static ?Channel $context = null;

    /**
     * Marks the start or end of a queued job or scheduled task, which sets the channel outside a request.
     */
    public static function within(?Channel $channel): void
    {
        self::$context = $channel;
    }

    public function current(): Actor
    {
        $user = $this->routed() ? Auth::user() : null;

        return match (true) {
            $user instanceof User => Actor::user($user, Channel::Web),
            $user instanceof ScanToken => Actor::scanToken(new ApiToken((string) $user->getKey(), $user->name)),
            default => $this->system($this->routed() ? 'Signed out visitor' : $this->defaultProcess()),
        };
    }

    /**
     * The system on the current channel, doing the named process.
     */
    public function system(string $process): Actor
    {
        return Actor::system($this->channel(), $process);
    }

    private function channel(): Channel
    {
        return match (true) {
            $this->routed() => Channel::Web,
            self::$context !== null => self::$context,
            default => Channel::Console,
        };
    }

    private function defaultProcess(): string
    {
        return match (self::$context) {
            Channel::Queue => 'Queued job',
            Channel::Scheduler => 'Scheduled task',
            default => 'Console command',
        };
    }

    private function routed(): bool
    {
        return app()->bound('request') && app('request') instanceof Request && app('request')->route() !== null;
    }
}
