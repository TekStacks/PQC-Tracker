<?php

namespace App\Support\Actor;

/**
 * How a call reached the core.
 */
enum Channel: string
{
    case Web = 'web';
    case Api = 'api';
    case Queue = 'queue';
    case Scheduler = 'scheduler';
    case Console = 'console';
}
