<?php

use App\Enums\StudioRole;
use App\Models\StaffInvitation;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

function acceptUrl(StaffInvitation $invitation): string
{
    return URL::signedRoute('invitations.accept', $invitation);
}

it('shows a valid invitation to a guest and remembers where to come back to', function () {
    $invitation = StaffInvitation::factory()->create();
    $url = URL::signedRoute('invitations.show', $invitation);

    $this->get($url)
        ->assertOk()
        ->assertSessionHas('url.intended', $url)
        ->assertInertia(fn (Assert $page) => $page
            ->component('invitations/Show')
            ->where('invitation.status', 'pending')
            ->where('invitation.studioName', $invitation->studio->name)
            ->where('emailMatches', false));
});

it('rejects invitation links that are unsigned or tampered with', function () {
    $invitation = StaffInvitation::factory()->create();
    $other = StaffInvitation::factory()->create();

    $this->get(route('invitations.show', $invitation))->assertForbidden();
    $this->get(str_replace("/invitations/{$invitation->id}", "/invitations/{$other->id}", URL::signedRoute('invitations.show', $invitation)))
        ->assertForbidden();
});

it('adds the invited person to the studio as an instructor', function () {
    $invitation = StaffInvitation::factory()->create(['email' => 'maya@example.com']);
    $maya = User::factory()->create(['email' => 'Maya@Example.com']);

    $this->actingAs($maya)
        ->post(acceptUrl($invitation))
        ->assertRedirect(route('dashboard'));

    $invitation = StaffInvitation::withoutGlobalScopes()->find($invitation->id);

    expect($maya->roleIn($invitation->studio))->toBe(StudioRole::Instructor)
        ->and($invitation->accepted_at)->not->toBeNull()
        ->and($invitation->accepted_by_id)->toBe($maya->id);
});

it('only lets the invited email accept', function () {
    $invitation = StaffInvitation::factory()->create(['email' => 'maya@example.com']);
    $someoneElse = User::factory()->create();

    $this->actingAs($someoneElse)
        ->post(acceptUrl($invitation))
        ->assertSessionHasErrors('invitation');

    expect($someoneElse->roleIn($invitation->studio))->toBeNull();
});

it("can't be accepted once it has expired", function () {
    $invitation = StaffInvitation::factory()->expired()->create(['email' => 'maya@example.com']);
    $maya = User::factory()->create(['email' => 'maya@example.com']);

    $this->actingAs($maya)
        ->post(acceptUrl($invitation))
        ->assertSessionHasErrors('invitation');

    expect($maya->roleIn($invitation->studio))->toBeNull();
});

it('can only be accepted once', function () {
    $invitation = StaffInvitation::factory()->create(['email' => 'maya@example.com']);
    $maya = User::factory()->create(['email' => 'maya@example.com']);

    $this->actingAs($maya)->post(acceptUrl($invitation))->assertRedirect(route('dashboard'));
    $this->actingAs($maya)->post(acceptUrl($invitation))->assertSessionHasErrors('invitation');

    expect($invitation->studio->members()->count())->toBe(1);
});

it("can't be accepted by someone already in the studio", function () {
    $studio = Studio::factory()->create();
    $member = memberOf($studio, StudioRole::Member);
    $invitation = StaffInvitation::factory()->for($studio)->create(['email' => $member->email]);

    $this->actingAs($member)
        ->post(acceptUrl($invitation))
        ->assertSessionHasErrors('invitation');

    expect($member->roleIn($studio))->toBe(StudioRole::Member);
});

it('sends guests to log in before accepting', function () {
    $invitation = StaffInvitation::factory()->create();

    $this->post(acceptUrl($invitation))->assertRedirect(route('login'));
});

it('needs a verified email to accept', function () {
    $invitation = StaffInvitation::factory()->create(['email' => 'maya@example.com']);
    $maya = User::factory()->unverified()->create(['email' => 'maya@example.com']);

    $this->actingAs($maya)
        ->post(acceptUrl($invitation))
        ->assertRedirect(route('verification.notice'));

    expect($maya->roleIn($invitation->studio))->toBeNull();
});
