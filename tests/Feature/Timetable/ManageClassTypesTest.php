<?php

use App\Enums\StudioRole;
use App\Models\ClassType;
use App\Models\Studio;
use Inertia\Testing\AssertableInertia as Assert;

function validClassType(array $overrides = []): array
{
    return [
        'name' => 'Power Vinyasa',
        'description' => 'A strong, sweaty flow.',
        'duration_minutes' => 75,
        'capacity' => 22,
        ...$overrides,
    ];
}

it("lists the studio's class types by name", function () {
    $studio = Studio::factory()->create();
    ClassType::factory()->for($studio)->create(['name' => 'Yin']);
    ClassType::factory()->for($studio)->create(['name' => 'Ashtanga']);
    ClassType::factory()->create(['name' => 'Elsewhere']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.class-types.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/class-types/Index')
            ->has('classTypes', 2)
            ->where('classTypes.0.name', 'Ashtanga')
            ->where('classTypes.1.name', 'Yin'));
});

it('lets an owner add a class type', function () {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.class-types.store', $studio), validClassType())
        ->assertRedirect(route('studios.class-types.index', $studio));

    $classType = ClassType::withoutGlobalScopes()->sole();

    expect($classType->studio_id)->toBe($studio->id)
        ->and($classType->name)->toBe('Power Vinyasa')
        ->and($classType->duration_minutes)->toBe(75)
        ->and($classType->capacity)->toBe(22);
});

it('lets an owner edit a class type', function () {
    $studio = Studio::factory()->create();
    $classType = ClassType::factory()->for($studio)->create(['name' => 'Yin']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->put(route('studios.class-types.update', [$studio, $classType]), validClassType(['name' => 'Yin', 'capacity' => 10]))
        ->assertRedirect(route('studios.class-types.index', $studio));

    expect($classType->fresh()->capacity)->toBe(10);
});

it('rejects a name the studio already uses', function () {
    $studio = Studio::factory()->create();
    ClassType::factory()->for($studio)->create(['name' => 'Power Vinyasa']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.class-types.store', $studio), validClassType())
        ->assertSessionHasErrors('name');
});

it('allows a name another studio uses', function () {
    $studio = Studio::factory()->create();
    ClassType::factory()->create(['name' => 'Power Vinyasa']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.class-types.store', $studio), validClassType())
        ->assertSessionHasNoErrors();
});

it('needs a sensible length and number of places', function (array $overrides, string $field) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.class-types.store', $studio), validClassType($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'too short' => [['duration_minutes' => 0], 'duration_minutes'],
    'too long' => [['duration_minutes' => 301], 'duration_minutes'],
    'no places' => [['capacity' => 0], 'capacity'],
]);

it("gives a 404 for another studio's class type", function () {
    $studio = Studio::factory()->create();
    $otherClassType = ClassType::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.class-types.edit', [$studio, $otherClassType]))
        ->assertNotFound();
});

it("doesn't let instructors or members manage class types", function (StudioRole $role) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, $role))
        ->get(route('studios.class-types.index', $studio))
        ->assertForbidden();
})->with([StudioRole::Instructor, StudioRole::Member]);
