<?php

use App\Enums\StudioRole;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('stores its times in UTC', function () {
    $session = ClassSession::factory()->create([
        'starts_at' => CarbonImmutable::parse('2027-03-30 18:30', 'Europe/London'),
        'ends_at' => CarbonImmutable::parse('2027-03-30 19:30', 'Europe/London'),
    ]);

    $stored = DB::table('class_sessions')->where('id', $session->id)->selectRaw("to_char(starts_at AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI') as utc")->value('utc');

    expect($stored)->toBe('2027-03-30 17:30')
        ->and($session->fresh()->starts_at->setTimezone('Europe/London')->format('H:i'))->toBe('18:30');
});

it('has one session per schedule at each start', function () {
    $session = ClassSession::factory()->create();

    expect(fn () => ClassSession::factory()->create([
        'class_schedule_id' => $session->class_schedule_id,
        'starts_at' => $session->starts_at,
        'ends_at' => $session->ends_at,
    ]))->toThrow(QueryException::class);
});

it('needs places and to end after it starts', function (Closure $attributes) {
    expect(fn () => ClassSession::factory()->create($attributes()))
        ->toThrow(QueryException::class);
})->with([
    'no places' => [fn () => ['capacity' => 0]],
    'ends at its start' => [fn () => ['starts_at' => '2027-01-12 18:30', 'ends_at' => '2027-01-12 18:30']],
]);

it("can't use another studio's schedule or class type", function (Closure $attributes) {
    $schedule = ClassSchedule::factory()->create();

    expect(fn () => ClassSession::factory()->create(['class_schedule_id' => $schedule->id, ...$attributes()]))
        ->toThrow(QueryException::class);
})->with([
    'class type' => [fn () => ['class_type_id' => ClassType::factory()->create()->id]],
    'schedule' => [fn () => ['studio_id' => Studio::factory()->create()->id, 'class_type_id' => null, 'instructor_id' => null]],
]);

it('keeps the session when its instructor leaves the studio', function () {
    $session = ClassSession::factory()->create();

    Studio::findOrFail($session->studio_id)->members()->detach($session->instructor_id);

    expect($session->fresh()->instructor_id)->toBeNull();
});

it("only shows the current studio's sessions", function () {
    $schedule = ClassSchedule::factory()->create();
    $ours = ClassSession::factory()->for($schedule, 'schedule')->create();
    ClassSession::factory()->create();

    app(CurrentStudio::class)->set(Studio::findOrFail($schedule->studio_id), StudioRole::Owner);

    expect(ClassSession::pluck('id')->all())->toBe([$ours->id]);
});

it('is removed with its studio', function () {
    $session = ClassSession::factory()->create();

    Studio::findOrFail($session->studio_id)->delete();

    expect(ClassSession::withoutGlobalScopes()->count())->toBe(0)
        ->and(ClassSchedule::withoutGlobalScopes()->count())->toBe(0)
        ->and(ClassType::withoutGlobalScopes()->count())->toBe(0);
});
