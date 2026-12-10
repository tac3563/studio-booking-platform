<?php

use App\Enums\StudioRole;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;

it('needs an ISO weekday', function (int $weekday) {
    expect(fn () => ClassSchedule::factory()->create(['weekday' => $weekday]))
        ->toThrow(QueryException::class);
})->with([0, 8]);

it("can't end before it starts", function () {
    expect(fn () => ClassSchedule::factory()->create(['starts_on' => '2027-01-10', 'ends_on' => '2027-01-09']))
        ->toThrow(QueryException::class);
});

it("can't use another studio's class type", function () {
    $otherClassType = ClassType::factory()->create();

    expect(fn () => ClassSchedule::factory()->create(['class_type_id' => $otherClassType->id]))
        ->toThrow(QueryException::class);
});

it('needs its instructor to be in the studio', function () {
    $outsider = User::factory()->create();

    expect(fn () => ClassSchedule::factory()->create(['instructor_id' => $outsider->id]))
        ->toThrow(QueryException::class);
});

it('keeps the schedule when its instructor leaves the studio', function () {
    $schedule = ClassSchedule::factory()->create();

    Studio::findOrFail($schedule->studio_id)->members()->detach($schedule->instructor_id);

    expect($schedule->fresh()->instructor_id)->toBeNull();
});

it('keeps the schedule when its instructor deletes their account', function () {
    $schedule = ClassSchedule::factory()->create();

    User::findOrFail($schedule->instructor_id)->delete();

    expect($schedule->fresh()->instructor_id)->toBeNull();
});

it('is removed with its studio', function () {
    $schedule = ClassSchedule::factory()->create();

    Studio::findOrFail($schedule->studio_id)->delete();

    expect(ClassSchedule::withoutGlobalScopes()->count())->toBe(0);
});

it("only shows the current studio's schedules", function () {
    $studio = Studio::factory()->create();
    $ours = ClassSchedule::factory()->for($studio)->create();
    ClassSchedule::factory()->create();

    app(CurrentStudio::class)->set($studio, StudioRole::Owner);

    expect(ClassSchedule::pluck('id')->all())->toBe([$ours->id]);
});
