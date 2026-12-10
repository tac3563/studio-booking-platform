<?php

use App\Enums\StudioRole;
use App\Models\StaffInvitation;
use App\Models\Studio;
use Inertia\Testing\AssertableInertia as Assert;

it("lists the studio's pending invitations for its owner", function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    StaffInvitation::factory()->for($studio)->create(['email' => 'maya@example.com', 'invited_by_id' => $owner->id]);
    StaffInvitation::factory()->for($studio)->expired()->create(['email' => 'jonah@example.com']);
    StaffInvitation::factory()->for($studio)->accepted()->create(['email' => 'priya@example.com']);
    StaffInvitation::factory()->create(['email' => 'elsewhere@example.com']);

    $this->actingAs($owner)
        ->get(route('studios.members.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/Members')
            ->has('invitations', 2)
            ->where('invitations.0.email', 'maya@example.com')
            ->where('invitations.0.invitedBy', $owner->name)
            ->where('invitations.0.expired', false)
            ->where('invitations.1.email', 'jonah@example.com')
            ->where('invitations.1.expired', true));
});
