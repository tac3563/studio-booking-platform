<?php

use App\Enums\StudioRole;
use App\Models\Studio;

it('lets an owner update their studio settings', function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);

    $this->actingAs($owner)
        ->get(route('studios.settings.edit', $studio))
        ->assertOk();

    $this->actingAs($owner)
        ->patch(route('studios.settings.update', $studio), [
            'name' => 'Northside Yoga & Pilates',
            'timezone' => 'Europe/Dublin',
            'cancellation_window_hours' => 24,
        ])
        ->assertRedirect(route('studios.settings.edit', $studio));

    expect($studio->fresh())
        ->name->toBe('Northside Yoga & Pilates')
        ->timezone->toBe('Europe/Dublin')
        ->cancellation_window_hours->toBe(24)
        ->slug->toBe($studio->slug);
});

it("doesn't let instructors or members update studio settings", function (StudioRole $role) {
    $studio = Studio::factory()->create();
    $user = memberOf($studio, $role);

    $this->actingAs($user)
        ->get(route('studios.settings.edit', $studio))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('studios.settings.update', $studio), [
            'name' => 'Taken over',
            'timezone' => 'Europe/London',
            'cancellation_window_hours' => 0,
        ])
        ->assertForbidden();

    expect($studio->fresh()->name)->not->toBe('Taken over');
})->with([StudioRole::Instructor, StudioRole::Member]);

it('keeps the cancellation window between 0 and 168 hours', function (int $hours) {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);

    $this->actingAs($owner)
        ->patch(route('studios.settings.update', $studio), [
            'name' => $studio->name,
            'timezone' => 'Europe/London',
            'cancellation_window_hours' => $hours,
        ])
        ->assertSessionHasErrors('cancellation_window_hours');
})->with([-1, 169]);
