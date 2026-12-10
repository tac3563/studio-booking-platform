<?php

use App\Enums\StudioRole;
use App\Models\Studio;
use Inertia\Testing\AssertableInertia as Assert;

it('only lists studios you belong to', function () {
    $yours = Studio::factory()->create(['name' => 'Aardvark Climbing']);
    $alsoYours = Studio::factory()->create(['name' => 'Zebra Pilates']);
    Studio::factory()->create(['name' => 'Someone Else Yoga']);

    $user = memberOf($yours, StudioRole::Owner);
    $alsoYours->addMember($user, StudioRole::Member);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('studios', 2)
            ->where('studios.0.name', 'Aardvark Climbing')
            ->where('studios.0.role', 'owner')
            ->where('studios.1.name', 'Zebra Pilates')
            ->where('studios.1.role', 'member'));
});
