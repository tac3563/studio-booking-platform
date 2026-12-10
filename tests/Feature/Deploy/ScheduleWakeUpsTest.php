<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;

/**
 * Hosts that hibernate idle apps, such as Laravel Cloud, wake them for scheduled tasks.
 * Each minute with a task due is a wake-up, so these tests count them across a day.
 *
 * @return list<string> The times of day, as H:i, that have at least one task due.
 */
function minutesWithTasksDue(string $date): array
{
    $events = app(Schedule::class)->events();
    $start = Carbon::parse("{$date} 00:00:00", 'UTC');
    $due = [];

    for ($minute = 0; $minute < 24 * 60; $minute++) {
        Carbon::setTestNow($start->copy()->addMinutes($minute));

        if (collect($events)->contains(fn (Event $event): bool => $event->isDue(app()))) {
            $due[] = now()->format('H:i');
        }
    }

    Carbon::setTestNow();

    return $due;
}

it('wakes the app at most once an hour, on the hour', function (string $date) {
    $due = minutesWithTasksDue($date);

    expect(count($due))->toBeLessThanOrEqual(24)
        ->and(collect($due)->every(fn (string $time): bool => str_ends_with($time, ':00')))->toBeTrue();
})->with([
    'a weekday' => ['2027-01-13'],
    'a Sunday' => ['2027-01-17'],
    'the first of the month' => ['2027-02-01'],
]);

it('runs every scheduled task at least once a day', function () {
    Carbon::setTestNow('2027-01-13 00:00:00');
    $ranToday = [];

    for ($minute = 0; $minute < 24 * 60; $minute++) {
        Carbon::setTestNow(Carbon::parse('2027-01-13 00:00:00')->addMinutes($minute));

        foreach (app(Schedule::class)->events() as $event) {
            if ($event->isDue(app())) {
                $ranToday[(string) $event->command] = true;
            }
        }
    }

    expect(count($ranToday))->toBe(count(app(Schedule::class)->events()));
});
