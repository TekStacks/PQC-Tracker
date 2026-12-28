<?php

return [

    /*
    | The directory the nightly backup is written to, and the passphrase that encrypts it. Neither has a default: a
    | backup without both fails.
    */

    'path' => env('BACKUP_PATH'),

    'passphrase' => env('BACKUP_PASSPHRASE'),

    /*
    | When the backup runs each night, in the alerts timezone, and how many days of backups are kept.
    */

    'run_at' => '02:00',

    'keep_days' => 30,

];
