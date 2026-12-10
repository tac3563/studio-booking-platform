<?php

use App\Enums\StudioRole;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Carbon::setTestNow('2027-01-12 09:00:00'));

function validSchedule(Studio $studio, array $overrides = []): array
{
    $instructor = User::factory()->create();
    $studio->addMember($instructor, StudioRole::Instructor);

    return [
        'class_type_id' => ClassType::factory()->for($studio)->create()->id,
        'instructor_id' => $instructor->id,
        'weekday' => 2,
        'starts_at' => '18:30',
        'starts_on' => '2027-01-12',
        ...$overrides,
    ];
}

it("lists the studio's current schedules by day and time", function () {
    $studio = Studio::factory()->create();
    $late = ClassSchedule::factory()->for($studio)->create(['weekday' => 2, 'starts_at' => '18:30']);
    $early = ClassSchedule::factory()->for($studio)->create(['weekday' => 2, 'starts_at' => '07:00']);
    $monday = ClassSchedule::factory()->for($studio)->create(['weekday' => 1, 'starts_at' => '12:00']);
    ClassSchedule::factory()->for($studio)->create(['starts_on' => '2026-12-01', 'ends_on' => '2027-01-11']);
    ClassSchedule::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.schedules.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/schedules/Index')
            ->where('schedules', fn ($schedules) => collect($schedules)->pluck('id')->all() === [$monday->id, $early->id, $late->id])
            ->where('schedules.1.startsAt', '07:00')
            ->where('today', '2027-01-12'));
});

it('offers only owners and instructors to teach', function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    $instructor = memberOf($studio, StudioRole::Instructor);
    memberOf($studio, StudioRole::Member);

    $this->actingAs($owner)
        ->get(route('studios.schedules.create', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('instructors', fn ($instructors) => collect($instructors)->pluck('id')->sort()->values()->all() === collect([$owner->id, $instructor->id])->sort()->values()->all()));
});

it('lets an owner add a weekly class', function () {
    $studio = Studio::factory()->create();
    $data = validSchedule($studio);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.store', $studio), $data)
        ->assertRedirect(route('studios.schedules.index', $studio));

    $schedule = ClassSchedule::withoutGlobalScopes()->sole();

    expect($schedule->studio_id)->toBe($studio->id)
        ->and($schedule->class_type_id)->toBe($data['class_type_id'])
        ->and($schedule->instructor_id)->toBe($data['instructor_id'])
        ->and($schedule->weekday)->toBe(2)
        ->and($schedule->starts_at)->toBe('18:30:00')
        ->and($schedule->starts_on->toDateString())->toBe('2027-01-12')
        ->and($schedule->ends_on)->toBeNull();
});

it('rejects details from another studio or the past', function (Closure $overrides, string $field) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.store', $studio), validSchedule($studio, $overrides()))
        ->assertSessionHasErrors($field);

    expect(ClassSchedule::withoutGlobalScopes()->count())->toBe(0);
})->with([
    "another studio's class type" => [fn () => ['class_type_id' => ClassType::factory()->create()->id], 'class_type_id'],
    "another studio's instructor" => [fn () => ['instructor_id' => memberOf(Studio::factory()->create(), StudioRole::Instructor)->id], 'instructor_id'],
    'a member as instructor' => [fn () => ['instructor_id' => User::factory()->create()->id], 'instructor_id'],
    'no weekday' => [fn () => ['weekday' => 8], 'weekday'],
    'a bad time' => [fn () => ['starts_at' => '25:00'], 'starts_at'],
    'a past start' => [fn () => ['starts_on' => '2027-01-11'], 'starts_on'],
]);

it("uses the studio's timezone for today", function () {
    Carbon::setTestNow('2027-01-12 23:30:00');
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.store', $studio), validSchedule($studio, ['starts_on' => '2027-01-12']))
        ->assertSessionHasErrors('starts_on');
});

it('lets an owner end a weekly class', function () {
    $studio = Studio::factory()->create();
    $schedule = ClassSchedule::factory()->for($studio)->create(['starts_on' => '2027-01-01']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.end', [$studio, $schedule]), ['ends_on' => '2027-02-28'])
        ->assertRedirect(route('studios.schedules.index', $studio));

    expect($schedule->fresh()->ends_on->toDateString())->toBe('2027-02-28');
});

it("can't end a weekly class in the past, before it starts, or twice", function (array $attributes, string $endsOn) {
    $studio = Studio::factory()->create();
    $schedule = ClassSchedule::factory()->for($studio)->create($attributes);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.end', [$studio, $schedule]), ['ends_on' => $endsOn])
        ->assertSessionHasErrors('ends_on');
})->with([
    'in the past' => [['starts_on' => '2027-01-01'], '2027-01-11'],
    'before it starts' => [['starts_on' => '2027-03-01'], '2027-02-01'],
    'already ending' => [['starts_on' => '2027-01-01', 'ends_on' => '2027-03-01'], '2027-02-01'],
]);

it("gives a 404 for ending another studio's class", function () {
    $studio = Studio::factory()->create();
    $otherSchedule = ClassSchedule::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.end', [$studio, $otherSchedule]), ['ends_on' => '2027-02-28'])
        ->assertNotFound();
});

it("doesn't let instructors or members manage the timetable", function (StudioRole $role) {
    $studio = Studio::factory()->create();
    $schedule = ClassSchedule::factory()->for($studio)->create();
    $user = memberOf($studio, $role);

    $this->actingAs($user)->get(route('studios.schedules.index', $studio))->assertForbidden();
    $this->actingAs($user)->post(route('studios.schedules.store', $studio), validSchedule($studio))->assertForbidden();
    $this->actingAs($user)->post(route('studios.schedules.end', [$studio, $schedule]), ['ends_on' => '2027-02-28'])->assertForbidden();
})->with([StudioRole::Instructor, StudioRole::Member]);
