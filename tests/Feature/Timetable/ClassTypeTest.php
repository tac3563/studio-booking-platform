<?php

use App\Enums\StudioRole;
use App\Models\ClassType;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;

it('needs a duration and capacity above zero', function (array $attributes) {
    expect(fn () => ClassType::factory()->create($attributes))
        ->toThrow(QueryException::class);
})->with([
    'no minutes' => [['duration_minutes' => 0]],
    'no places' => [['capacity' => 0]],
]);

it('allows each name once per studio', function () {
    $studio = Studio::factory()->create();
    ClassType::factory()->for($studio)->create(['name' => 'Vinyasa']);

    expect(fn () => ClassType::factory()->for($studio)->create(['name' => 'Vinyasa']))
        ->toThrow(QueryException::class);
});

it('allows two studios to use the same name', function () {
    ClassType::factory()->create(['name' => 'Vinyasa']);
    ClassType::factory()->create(['name' => 'Vinyasa']);

    expect(ClassType::withoutGlobalScopes()->count())->toBe(2);
});

it("only shows the current studio's class types", function () {
    $studio = Studio::factory()->create();
    $ours = ClassType::factory()->for($studio)->create();
    ClassType::factory()->create();

    app(CurrentStudio::class)->set($studio, StudioRole::Owner);

    expect(ClassType::pluck('id')->all())->toBe([$ours->id]);
});
