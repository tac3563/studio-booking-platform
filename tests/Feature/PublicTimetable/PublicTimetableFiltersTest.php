<?php

use App\Enums\StudioRole;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Carbon::setTestNow('2027-01-13 09:00:00'));

function tuesdayClass(ClassSchedule $schedule): ClassSession
{
    $startsAt = CarbonImmutable::parse('2027-01-12 18:30', 'Europe/London');

    return ClassSession::factory()->for($schedule, 'schedule')->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->addHour()]);
}

/**
 * @return array{Studio, ClassSchedule, ClassSchedule}
 */
function twoClasses(): array
{
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    $vinyasa = ClassSchedule::factory()->for($studio)->create([
        'class_type_id' => ClassType::factory()->for($studio)->create(['name' => 'Vinyasa'])->id,
    ]);
    $yin = ClassSchedule::factory()->for($studio)->create([
        'class_type_id' => ClassType::factory()->for($studio)->create(['name' => 'Yin'])->id,
    ]);
    tuesdayClass($vinyasa);
    tuesdayClass($yin);

    return [$studio, $vinyasa, $yin];
}

it('filters the week by class type', function () {
    [$studio, $vinyasa] = twoClasses();

    $this->get(route('timetable.show', ['studio' => $studio, 'class_type' => $vinyasa->class_type_id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.classType', $vinyasa->class_type_id)
            ->has('days.1.sessions', 1)
            ->where('days.1.sessions.0.classTypeName', 'Vinyasa'));
});

it('filters the week by instructor', function () {
    [$studio, , $yin] = twoClasses();

    $this->get(route('timetable.show', ['studio' => $studio, 'instructor' => $yin->instructor_id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.instructor', $yin->instructor_id)
            ->has('days.1.sessions', 1)
            ->where('days.1.sessions.0.classTypeName', 'Yin'));
});

it('combines both filters', function () {
    [$studio, $vinyasa, $yin] = twoClasses();

    $this->get(route('timetable.show', ['studio' => $studio, 'class_type' => $vinyasa->class_type_id, 'instructor' => $yin->instructor_id]))
        ->assertInertia(fn (Assert $page) => $page->has('days.1.sessions', 0));
});

it('ignores filters it cannot read', function () {
    [$studio] = twoClasses();

    $this->get(route('timetable.show', ['studio' => $studio, 'class_type' => 'yoga', 'instructor' => '-1']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.classType', null)
            ->where('filters.instructor', null)
            ->has('days.1.sessions', 2));
});

it("offers the studio's class types and the people who teach", function () {
    [$studio, $vinyasa, $yin] = twoClasses();
    memberOf($studio, StudioRole::Owner);
    ClassType::factory()->create(['name' => 'Elsewhere']);

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('classTypes', fn ($classTypes) => collect($classTypes)->pluck('name')->all() === ['Vinyasa', 'Yin'])
            ->where('instructors', fn ($instructors) => collect($instructors)->pluck('id')->sort()->values()->all() === collect([$vinyasa->instructor_id, $yin->instructor_id])->sort()->values()->all()));
});

it("can't show another studio's classes through a filter", function () {
    [$studio] = twoClasses();
    $elsewhere = ClassSchedule::factory()->create();
    tuesdayClass($elsewhere);

    $this->get(route('timetable.show', ['studio' => $studio, 'class_type' => $elsewhere->class_type_id]))
        ->assertInertia(fn (Assert $page) => $page->has('days.1.sessions', 0));
});
