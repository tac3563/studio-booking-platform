<?php

use App\Jobs\Bookings\RefundCancelledBooking;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

function failedJob(string $failedAt): string
{
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => RefundCancelledBooking::class]),
        'exception' => "RuntimeException: Mail server down\n#0 stack trace",
        'failed_at' => $failedAt,
    ]);

    return $uuid;
}

it('logs each job that failed in the last hour, with how to retry it', function () {
    Log::spy();
    $recent = failedJob(now()->subMinutes(10)->toDateTimeString());
    failedJob(now()->subHours(3)->toDateTimeString());

    $this->artisan('queue:report-failed')->assertSuccessful();

    Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context) => $context['uuid'] === $recent
        && $context['job'] === RefundCancelledBooking::class
        && $context['exception'] === 'RuntimeException: Mail server down'
        && $context['retry'] === "php artisan queue:retry {$recent}");
});

it('stays quiet when nothing failed', function () {
    Log::spy();

    $this->artisan('queue:report-failed')->expectsOutput('No jobs failed.')->assertSuccessful();

    Log::shouldNotHaveReceived('error');
});

it('reports failures hourly and prunes them after a week', function () {
    $commands = collect(app(Schedule::class)->events())->map(fn ($event) => [Str::after($event->command, "'artisan' "), $event->expression]);

    expect($commands)->toContain(['queue:report-failed --minutes=60', '0 * * * *'])
        ->toContain(['queue:prune-failed --hours=168', '0 0 * * *']);
});
