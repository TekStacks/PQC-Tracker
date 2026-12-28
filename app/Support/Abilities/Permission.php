<?php

namespace App\Support\Abilities;

use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use LogicException;

/**
 * Whether an Actor holds an ability. The system holds every ability; a person holds the ones their user record grants;
 * a scan token holds none of them.
 */
class Permission
{
    public function __construct(private AbilityRegistry $registry) {}

    /**
     * @throws LogicException when the ability is not registered
     */
    public function allows(Actor $actor, string $ability): bool
    {
        if (! $this->registry->has($ability)) {
            throw new LogicException("Ability [{$ability}] is not registered.");
        }

        return match ($actor->kind) {
            ActorKind::System => true,
            ActorKind::User => in_array($ability, $actor->person->abilities(), true),
            ActorKind::Token => false,
        };
    }
}
