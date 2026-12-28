<?php

namespace App\Enums;

/**
 * Where a questionnaire round stands. Any status may follow any other.
 */
enum QuestionnaireStatus: string
{
    case NotSent = 'not_sent';
    case Sent = 'sent';
    case Acknowledged = 'acknowledged';
    case Answered = 'answered';
    case FollowUpNeeded = 'follow_up_needed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::NotSent => 'Not sent',
            self::Sent => 'Sent',
            self::Acknowledged => 'Acknowledged',
            self::Answered => 'Answered',
            self::FollowUpNeeded => 'Follow-up needed',
            self::Closed => 'Closed',
        };
    }
}
