<?php

namespace App\Enums;

/**
 * Where a finding stands in the review queue. Only a pending finding waits for review.
 */
enum FindingStatus: string
{
    case Pending = 'pending';

    /** A reviewer accepted it into the inventory. */
    case Accepted = 'accepted';

    /** A reviewer dismissed it; its values stay quiet until a scan reports something else. */
    case Dismissed = 'dismissed';

    /** A newer finding for the same host and port took its place. */
    case Replaced = 'replaced';

    /** A later scan found the item unchanged, so there is nothing left to review. */
    case Cleared = 'cleared';
}
