<?php

use App\Enums\StudioRole;
use App\Jobs\Timetable\GenerateClassSessions;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

/**
 * @return list<string>
 */
function generatedStartsInUtc(): array
{
    return ClassSession::withoutGlobalScopes()
        ->orderBy('starts_at')
        ->get()
        ->map(fn (ClassSession $session) => $session->starts_at->utc()->format('Y-m-d H:i'))
        ->all();
}

function tuesdayEveningClass(Studio $studio, array $attributes = []): ClassSchedule
{
    return ClassSchedule::factory()->for($studio)->create([
        'class_type_id' => ClassType::factory()->for($studio)->create(['duration_minutes' => 75, 'capacity' => 22])->id,
        'weekday' => 2,
        'starts_at' => '18:30',
        'starts_on' => '2027-01-01',
        ...$attributes,
    ]);
}

it('fills four weeks of sessions from a weekly class', function () {
    Carbon::setTestNow('2027-01-11 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    $schedule = tuesdayEveningClass($studio);

    GenerateClassSessions::dispatchSync($studio->id);

    expect(generatedStartsInUtc())->toBe([
        '2027-01-12 18:30',
        '2027-01-19 18:30',
        '2027-01-26 18:30',
        '2027-02-02 18:30',
    ]);

    $session = ClassSession::withoutGlobalScopes()->orderBy('starts_at')->first();

    expect($session->studio_id)->toBe($studio->id)
        ->and($session->class_schedule_id)->toBe($schedule->id)
        ->and($session->instructor_id)->toBe($schedule->instructor_id)
        ->and($session->capacity)->toBe(22)
        ->and($session->ends_at->utc()->format('H:i'))->toBe('19:45');
});

it('keeps the local start time when the clocks go forward', function () {
    Carbon::setTestNow('2027-03-22 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    tuesdayEveningClass($studio);

    GenerateClassSessions::dispatchSync($studio->id);

    expect(generatedStartsInUtc())->toBe([
        '2027-03-23 18:30',
        '2027-03-30 17:30',
        '2027-04-06 17:30',
        '2027-04-13 17:30',
    ]);
});

it('keeps the local start time when the clocks go back', function () {
    Carbon::setTestNow('2027-10-25 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    tuesdayEveningClass($studio);

    GenerateClassSessions::dispatchSync($studio->id);

    expect(generatedStartsInUtc())->toBe([
        '2027-10-26 17:30',
        '2027-11-02 18:30',
        '2027-11-09 18:30',
        '2027-11-16 18:30',
    ]);
});

it("uses the studio's own date and timezone", function () {
    // Monday 11:00 UTC is already Tuesday 00:00 in Auckland.
    Carbon::setTestNow('2027-01-11 11:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    tuesdayEveningClass($studio);

    GenerateClassSessions::dispatchSync($studio->id);

    expect(generatedStartsInUtc())->toBe([
        '2027-01-12 05:30',
        '2027-01-19 05:30',
        '2027-01-26 05:30',
        '2027-02-02 05:30',
    ]);
});

it('stays within the first and last weeks', function () {
    Carbon::setTestNow('2027-01-11 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    tuesdayEveningClass($studio, ['starts_on' => '2027-01-13', 'ends_on' => '2027-01-26']);

    GenerateClassSessions::dispatchSync($studio->id);

    expect(generatedStartsInUtc())->toBe([
        '2027-01-19 18:30',
        '2027-01-26 18:30',
    ]);
});

it('skips a class that has already started today', function () {
    Carbon::setTestNow('2027-01-12 19:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    tuesdayEveningClass($studio);

    GenerateClassSessions::dispatchSync($studio->id);

    expect(generatedStartsInUtc())->toHaveCount(3)
        ->and(generatedStartsInUtc()[0])->toBe('2027-01-19 18:30');
});

it('can run again without making copies', function () {
    Carbon::setTestNow('2027-01-11 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    tuesdayEveningClass($studio);

    GenerateClassSessions::dispatchSync($studio->id);
    Carbon::setTestNow('2027-01-18 09:00:00');
    GenerateClassSessions::dispatchSync($studio->id);

    expect(generatedStartsInUtc())->toBe([
        '2027-01-12 18:30',
        '2027-01-19 18:30',
        '2027-01-26 18:30',
        '2027-02-02 18:30',
        '2027-02-09 18:30',
    ]);
});

it("only fills that studio's timetable", function () {
    Carbon::setTestNow('2027-01-11 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    tuesdayEveningClass($studio);
    tuesdayEveningClass(Studio::factory()->create(['timezone' => 'Europe/London']));

    GenerateClassSessions::dispatchSync($studio->id);

    expect(ClassSession::withoutGlobalScopes()->pluck('studio_id')->unique()->all())->toBe([$studio->id]);
});

it('queues a job for every studio each night', function () {
    Queue::fake();
    $studios = Studio::factory()->count(3)->create();

    $this->artisan('timetable:generate')->assertSuccessful();

    Queue::assertPushed(GenerateClassSessions::class, 3);
    foreach ($studios as $studio) {
        Queue::assertPushed(GenerateClassSessions::class, fn (GenerateClassSessions $job) => $job->studioId === $studio->id);
    }
});

it('runs the nightly fill on the scheduler', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('timetable:generate');
});

it("fills a new weekly class's timetable straight away", function () {
    Carbon::setTestNow('2027-01-11 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    $instructor = User::factory()->create();
    $studio->addMember($instructor, StudioRole::Instructor);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.store', $studio), [
            'class_type_id' => ClassType::factory()->for($studio)->create()->id,
            'instructor_id' => $instructor->id,
            'weekday' => 2,
            'starts_at' => '18:30',
            'starts_on' => '2027-01-11',
        ])
        ->assertRedirect();

    expect(generatedStartsInUtc())->toHaveCount(4);
});
