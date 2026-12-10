<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('timetable:generate')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('bookings:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('queue:report-failed --minutes=60')->hourly();
// A week is long enough to investigate and retry.
Schedule::command('queue:prune-failed --hours=168')->daily();
