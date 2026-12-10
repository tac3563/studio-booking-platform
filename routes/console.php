<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every task runs on the hour, so a host that hibernates idle apps wakes at most 24 times a day.
// Anything more frequent keeps the app awake, and billed, around the clock.
Schedule::command('timetable:generate')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('bookings:send-reminders')->hourly()->withoutOverlapping();
Schedule::command('queue:report-failed --minutes=60')->hourly();
// A week is long enough to investigate and retry.
Schedule::command('queue:prune-failed --hours=168')->daily();
