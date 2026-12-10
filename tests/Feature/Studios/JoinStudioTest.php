<?php

use App\Enums\StudioRole;
use App\Models\Studio;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lets a signed-in person join a studio as a member', function () {
    $studio = Studio::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('studios.membership.store', $studio))
        ->assertRedirect(route('timetable.show', $studio));

    expect($user->roleIn($studio))->toBe(StudioRole::Member);
});

it("doesn't change the role of someone already in the studio", function () {
    $studio = Studio::factory()->create();
    $owner = User::factory()->create();
    $studio->addMember($owner, StudioRole::Owner);

    $this->actingAs($owner)
        ->post(route('studios.membership.store', $studio))
        ->assertRedirect(route('timetable.show', $studio));

    expect($owner->roleIn($studio))->toBe(StudioRole::Owner)
        ->and($studio->members()->count())->toBe(1);
});

it('sends guests to log in', function () {
    $studio = Studio::factory()->create();

    $this->post(route('studios.membership.store', $studio))
        ->assertRedirect(route('login'));

    expect($studio->members()->count())->toBe(0);
});

it('needs a verified email address', function () {
    $studio = Studio::factory()->create();

    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('studios.membership.store', $studio))
        ->assertRedirect(route('verification.notice'));

    expect($studio->members()->count())->toBe(0);
});

it('returns a 404 for a studio that does not exist', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('studios.membership.store', 'no-such-studio'))
        ->assertNotFound();
});

it('tells the timetable whether the visitor is a member', function () {
    $studio = Studio::factory()->create();
    $member = User::factory()->create();
    $studio->addMember($member, StudioRole::Member);

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page->where('isMember', false));

    $this->actingAs(User::factory()->create())
        ->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page->where('isMember', false));

    $this->actingAs($member)
        ->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page->where('isMember', true));
});

it('brings guests back to the timetable after they log in', function () {
    $studio = Studio::factory()->create();
    $user = User::factory()->create();

    $this->get(route('timetable.show', $studio));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('timetable.show', $studio));
});
