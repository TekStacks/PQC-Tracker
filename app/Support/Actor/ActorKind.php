<?php

namespace App\Support\Actor;

/**
 * The capacity an Actor acts in.
 */
enum ActorKind: string
{
    case User = 'user';
    case System = 'system';
    case Token = 'token';
}
