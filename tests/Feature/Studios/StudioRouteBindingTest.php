<?php

use App\Enums\StudioRole;
use App\Http\Middleware\SetCurrentStudio;
use App\Models\ClassType;
use App\Models\Studio;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    // A stand-in for any studio page with a studio-owned model in its URL.
    Route::middleware(['web', 'auth', SetCurrentStudio::class])
        ->get('/s/{studio}/test-class-types/{classType}', fn (Studio $studio, ClassType $classType) => "{$studio->slug}:{$classType->id}");
});

it("binds a studio's own models inside its studio pages", function () {
    $studio = Studio::factory()->create();
    $classType = ClassType::factory()->for($studio)->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get("/s/{$studio->slug}/test-class-types/{$classType->id}")
        ->assertOk()
        ->assertSeeText("{$studio->slug}:{$classType->id}");
});

it("gives a 404 for another studio's model in your studio's URL", function () {
    $studio = Studio::factory()->create();
    $otherClassType = ClassType::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get("/s/{$studio->slug}/test-class-types/{$otherClassType->id}")
        ->assertNotFound();
});
