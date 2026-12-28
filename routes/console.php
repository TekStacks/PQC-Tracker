<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tracker:purge-imports')->hourly();

Schedule::command('tracker:send-alerts')->dailyAt(config('alerts.send_at'))->timezone(config('alerts.timezone'));

Schedule::command('tracker:send-digest')->dailyAt(config('alerts.digest.send_at'))->timezone(config('alerts.timezone'));

Schedule::command('tracker:backup')->dailyAt(config('backup.run_at'))->timezone(config('alerts.timezone'));

Schedule::command('tracker:check-for-update')->daily();
