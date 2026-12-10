<?php

use App\Enums\StudioRole;
use App\Exceptions\MissingCurrentStudioException;
use App\Models\Studio;
use App\Models\StudioMembership;
use App\Support\CurrentStudio;
use Inertia\Testing\AssertableInertia as Assert;

it("gives a user from studio A a 404 for studio B's pages", function (string $route, string $method) {
    $studioA = Studio::factory()->create();
    $studioB = Studio::factory()->create();
    $ownerOfA = memberOf($studioA, StudioRole::Owner);

    $this->actingAs($ownerOfA)
        ->{$method}(route($route, $studioB), ['name' => 'Taken over', 'timezone' => 'Europe/London', 'cancellation_window_hours' => 0])
        ->assertNotFound();

    expect($studioB->fresh()->name)->not->toBe('Taken over');
})->with([
    'settings' => ['studios.settings.edit', 'get'],
    'saving settings' => ['studios.settings.update', 'patch'],
    'members' => ['studios.members.index', 'get'],
]);

it('gives a 404 for a studio that does not exist', function () {
    $owner = memberOf(Studio::factory()->create(), StudioRole::Owner);

    $this->actingAs($owner)
        ->get(route('studios.settings.edit', 'no-such-studio'))
        ->assertNotFound();
});

it("only lists the current studio's members", function () {
    $studioA = Studio::factory()->create();
    $studioB = Studio::factory()->create();
    $ownerOfA = memberOf($studioA, StudioRole::Owner);
    $instructorOfA = memberOf($studioA, StudioRole::Instructor);
    $memberOfB = memberOf($studioB, StudioRole::Member);
    // In both studios: should appear once, with their role in A.
    $studioB->addMember($instructorOfA, StudioRole::Owner);

    $this->actingAs($ownerOfA)
        ->get(route('studios.members.index', $studioA))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/Members')
            ->has('members', 2)
            ->where('members.0.email', $ownerOfA->email)
            ->where('members.1.email', $instructorOfA->email)
            ->where('members.1.role', 'instructor')
            ->where('currentStudio.slug', $studioA->slug));

    expect($memberOfB->roleIn($studioA))->toBeNull();
});

it('throws when studio data is queried with no current studio', function () {
    memberOf(Studio::factory()->create(), StudioRole::Owner);

    expect(app(CurrentStudio::class)->has())->toBeFalse()
        ->and(fn () => StudioMembership::query()->get())
        ->toThrow(MissingCurrentStudioException::class);
});
