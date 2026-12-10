<?php

use App\Enums\StudioRole;
use App\Models\Studio;
use App\Models\User;
use App\Support\DemoAccounts;
use Inertia\Testing\AssertableInertia as Assert;

function demoAccount(StudioRole $role): User
{
    $studio = Studio::where('slug', DemoAccounts::STUDIO_SLUG)->first()
        ?? Studio::factory()->create(['slug' => DemoAccounts::STUDIO_SLUG]);
    $user = User::factory()->create(['email' => DemoAccounts::email($role)]);
    $studio->addMember($user, $role);

    return $user;
}

it('signs in as each demo account and opens its starting page', function (StudioRole $role, string $routeName) {
    config(['demo.logins' => true]);
    $user = demoAccount($role);

    $this->post(route('demo-login.store', $role->value))
        ->assertRedirect(route($routeName, DemoAccounts::STUDIO_SLUG));

    $this->assertAuthenticatedAs($user);
})->with([
    'owner' => [StudioRole::Owner, 'studios.overview.index'],
    'instructor' => [StudioRole::Instructor, 'studios.teaching.index'],
    'member' => [StudioRole::Member, 'timetable.show'],
]);

it('does nothing unless demo logins are switched on', function () {
    config(['demo.logins' => false]);
    demoAccount(StudioRole::Owner);

    $this->post(route('demo-login.store', 'owner'))->assertNotFound();

    $this->assertGuest();
});

it("gives a 404 if the demo hasn't been seeded", function () {
    config(['demo.logins' => true]);

    $this->post(route('demo-login.store', 'owner'))->assertNotFound();

    $this->assertGuest();
});

it('only offers the buttons when demo logins are on', function (bool $enabled) {
    config(['demo.logins' => $enabled]);

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('demoLogins', $enabled));
})->with([true, false]);

it('is off by default', function () {
    expect(config('demo.logins'))->toBeFalse();
});
