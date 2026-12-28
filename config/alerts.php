<?php

return [

    /*
    | When the daily alerts go out, in the timezone their dates are counted in.
    */

    'timezone' => env('TRACKER_TIMEZONE', 'America/Chicago'),

    'send_at' => '07:00',

    /*
    | Days before a certificate expires that each alert once, and how many days apart an expired certificate repeats.
    */

    'certificate_expiry' => [
        'thresholds' => [90, 60, 30, 14, 7],
        'repeat_expired_days' => 7,
    ],

    /*
    | Days before a remediation target date that each alert once, and how many days apart a missed date repeats.
    */

    'target_date' => [
        'thresholds' => [14],
        'repeat_missed_days' => 7,
    ],

    /*
    | Days before a questionnaire round is due that each alert once, and how many days apart an overdue round repeats.
    */

    'questionnaire_due' => [
        'thresholds' => [7],
        'repeat_overdue_days' => 7,
    ],

    /*
    | Days a finding may wait for review before it alerts the Admins, once.
    */

    'review_queue' => [
        'pending_days' => 14,
    ],

    /*
    | When the digest run goes out each day, in the timezone above, and how many days ahead its coming up list reaches
    | for certificate expiry and target dates. A month's digest goes out once, on the first run after the month ends.
    */

    'digest' => [
        'send_at' => '08:00',
        'certificate_expiry_days' => 60,
        'target_date_days' => 30,
    ],

];
