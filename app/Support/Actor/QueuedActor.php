<?php

namespace App\Support\Actor;

use App\Models\User;

/**
 * The identity of the Actor that started queued work, small enough to serialize into a job. On the worker it becomes
 * the same person on the queue channel, or the job's named process when that person no longer exists. A scan token
 * stays that token on the queue channel, never the system.
 *
 * @api
 */
final readonly class QueuedActor
{
    private function __construct(
        private ActorKind $kind,
        private ?int $personId,
        private string $process,
        private ?string $tokenId,
        private ?string $tokenName,
    ) {}

    /**
     * @param  string  $process  the job's process name, used when no person is behind the work
     */
    public static function from(Actor $actor, string $process): self
    {
        return new self($actor->kind, $actor->person?->getKey(), $actor->process ?? $process, $actor->token?->id, $actor->token?->name);
    }

    public function actor(): Actor
    {
        if ($this->kind === ActorKind::Token) {
            return Actor::queuedScanToken(new ApiToken((string) $this->tokenId, (string) $this->tokenName));
        }

        $person = $this->personId === null ? null : User::query()->find($this->personId);

        return match (true) {
            $person === null => Actor::system(Channel::Queue, $this->process),
            $this->tokenId !== null => Actor::queuedApi($person, new ApiToken($this->tokenId, (string) $this->tokenName)),
            default => Actor::user($person, Channel::Queue),
        };
    }
}
