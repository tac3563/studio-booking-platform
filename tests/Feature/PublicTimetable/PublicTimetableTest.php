<?php

use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

function sessionAt(Studio $studio, string $localStart, array $attributes = []): ClassSession
{
    $schedule = ClassSchedule::factory()->for($studio)->create([
        'class_type_id' => ClassType::factory()->for($studio)->create(['name' => $attributes['name'] ?? 'Vinyasa'])->id,
    ]);
    $startsAt = CarbonImmutable::parse($localStart, $studio->timezone);
    unset($attributes['name']);

    return ClassSession::factory()->for($schedule, 'schedule')->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addMinutes(60),
        ...$attributes,
    ]);
}

beforeEach(fn () => Carbon::setTestNow('2027-01-13 09:00:00'));

it("shows anyone this week's classes by day in the studio's time", function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    sessionAt($studio, '2027-01-12 18:30', ['name' => 'Power Vinyasa', 'capacity' => 22]);
    sessionAt($studio, '2027-01-17 09:00', ['name' => 'Yin']);
    sessionAt($studio, '2027-01-18 09:00', ['name' => 'Next week']);
    sessionAt(Studio::factory()->create(), '2027-01-12 18:30', ['name' => 'Elsewhere']);

    $this->get(route('timetable.show', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('timetable/Show')
            ->where('studio.name', $studio->name)
            ->where('week.start', '2027-01-11')
            ->where('week.isCurrent', true)
            ->has('days', 7)
            ->where('days.0.date', '2027-01-11')
            ->where('days.0.label', 'Monday 11 January')
            ->has('days.0.sessions', 0)
            ->has('days.1.sessions', 1)
            ->where('days.1.sessions.0.classTypeName', 'Power Vinyasa')
            ->where('days.1.sessions.0.startsAt', '18:30')
            ->where('days.1.sessions.0.endsAt', '19:30')
            ->where('days.1.sessions.0.capacity', 22)
            ->where('days.6.sessions.0.classTypeName', 'Yin'));
});

it("puts classes on the studio's day, not UTC's", function () {
    // 07:00 on Tuesday in Auckland is still Monday in UTC.
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    sessionAt($studio, '2027-01-12 07:00');

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->has('days.0.sessions', 0)
            ->where('days.1.sessions.0.startsAt', '07:00'));
});

it('moves between weeks', function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    sessionAt($studio, '2027-01-19 18:30');

    $this->get(route('timetable.show', ['studio' => $studio, 'week' => '2027-01-20']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('week.start', '2027-01-18')
            ->where('week.isCurrent', false)
            ->where('week.label', '18 January to 24 January 2027')
            ->where('week.previous', '2027-01-11')
            ->where('week.next', '2027-01-25')
            ->has('days.1.sessions', 1));
});

it('shows this week for a week it cannot read', function (string $week) {
    $studio = Studio::factory()->create();

    $this->get(route('timetable.show', ['studio' => $studio, 'week' => $week]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('week.start', '2027-01-11'));
})->with(['next-tuesday', '2027-02-30', '2027-1-5']);

it('marks cancelled classes', function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    sessionAt($studio, '2027-01-12 18:30', ['cancelled_at' => now()]);

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page->where('days.1.sessions.0.cancelled', true));
});

it('gives a 404 for a studio that does not exist', function () {
    $this->get('/studios/nowhere/timetable')->assertNotFound();
});

it("uses the studio's own midnight for the start and end of the week", function () {
    // Monday 07:00 in Auckland is Sunday evening in UTC.
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    sessionAt($studio, '2027-01-11 07:00', ['name' => 'This Monday']);
    sessionAt($studio, '2027-01-18 07:00', ['name' => 'Next Monday']);

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->has('days.0.sessions', 1)
            ->has('days.6.sessions', 0));
});
