<?php

namespace App\Enums;

/**
 * Where the work on an item stands. Risk accepted always carries remediation notes saying why.
 */
enum RemediationStatus: string
{
    case NotStarted = 'not_started';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case WaitingOnVendor = 'waiting_on_vendor';
    case Done = 'done';
    case RiskAccepted = 'risk_accepted';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not started',
            self::Planned => 'Planned',
            self::InProgress => 'In progress',
            self::WaitingOnVendor => 'Waiting on vendor',
            self::Done => 'Done',
            self::RiskAccepted => 'Risk accepted',
        };
    }
}
