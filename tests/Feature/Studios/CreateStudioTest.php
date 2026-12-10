<?php

use App\Enums\StudioRole;
use App\Models\Studio;
use App\Models\User;

it('lets a signed-in user create a studio and become its owner', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('studios.store'), ['name' => 'Northside Yoga', 'timezone' => 'Europe/London'])
        ->assertRedirect(route('studios.settings.edit', 'northside-yoga'));

    $studio = Studio::where('slug', 'northside-yoga')->firstOrFail();

    expect($studio->name)->toBe('Northside Yoga')
        ->and($studio->timezone)->toBe('Europe/London')
        ->and($user->roleIn($studio))->toBe(StudioRole::Owner);
});

it('gives a second studio with the same name a numbered slug', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('studios.store'), ['name' => 'Northside Yoga', 'timezone' => 'Europe/London']);
    $this->actingAs($user)->post(route('studios.store'), ['name' => 'Northside Yoga', 'timezone' => 'Europe/London']);

    expect(Studio::orderBy('id')->pluck('slug')->all())->toBe(['northside-yoga', 'northside-yoga-2']);
});

it('needs a name and a real timezone', function (array $data, string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('studios.store'), [...['name' => 'Northside Yoga', 'timezone' => 'Europe/London'], ...$data])
        ->assertSessionHasErrors($field);

    expect(Studio::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 101)], 'name'],
    'no timezone' => [['timezone' => ''], 'timezone'],
    'made-up timezone' => [['timezone' => 'Europe/Atlantis'], 'timezone'],
]);

it('sends guests to log in when creating a studio', function () {
    $this->get(route('studios.create'))->assertRedirect(route('login'));
    $this->post(route('studios.store'), ['name' => 'Northside Yoga', 'timezone' => 'Europe/London'])
        ->assertRedirect(route('login'));

    expect(Studio::count())->toBe(0);
});
