<?php

use App\Enums\StudioRole;
use App\Mail\StaffInvitationMail;
use App\Models\StaffInvitation;
use App\Models\Studio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Mail::fake());

function pendingInvitations(): Collection
{
    return StaffInvitation::withoutGlobalScopes()->whereNull('accepted_at')->get();
}

it('lets an owner invite an instructor with a queued email', function () {
    $studio = Studio::factory()->create(['name' => 'Northside Yoga']);
    $owner = memberOf($studio, StudioRole::Owner);

    $this->actingAs($owner)
        ->post(route('studios.invitations.store', $studio), ['email' => ' Maya@Example.com '])
        ->assertRedirect(route('studios.members.index', $studio));

    $invitation = pendingInvitations()->sole();

    expect($invitation->studio_id)->toBe($studio->id)
        ->and($invitation->email)->toBe('maya@example.com')
        ->and($invitation->invited_by_id)->toBe($owner->id)
        ->and($invitation->expires_at->isSameDay(now()->addDays(StaffInvitation::LIFETIME_DAYS)))->toBeTrue();

    Mail::assertQueued(StaffInvitationMail::class, fn (StaffInvitationMail $mail) => $mail->hasTo('maya@example.com')
        && $mail->studioName === 'Northside Yoga'
        && $mail->inviterName === $owner->name);
});

it('emails a link that opens the invitation', function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);

    $this->actingAs($owner)->post(route('studios.invitations.store', $studio), ['email' => 'maya@example.com']);

    $url = null;
    Mail::assertQueued(StaffInvitationMail::class, function (StaffInvitationMail $mail) use (&$url) {
        $url = $mail->acceptUrl;

        return true;
    });

    auth()->logout();

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invitations/Show')
            ->where('invitation.status', 'pending'));
});

it('refreshes a pending invitation instead of making another', function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    $old = StaffInvitation::factory()->for($studio)->expired()->create(['email' => 'maya@example.com']);

    $this->actingAs($owner)
        ->post(route('studios.invitations.store', $studio), ['email' => 'maya@example.com'])
        ->assertRedirect();

    $invitation = pendingInvitations()->sole();

    expect($invitation->id)->toBe($old->id)
        ->and($invitation->isPending())->toBeTrue();

    Mail::assertQueuedCount(1);
});

it("can't invite someone already in the studio", function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    $member = memberOf($studio, StudioRole::Member);

    $this->actingAs($owner)
        ->post(route('studios.invitations.store', $studio), ['email' => strtoupper($member->email)])
        ->assertSessionHasErrors('email');

    expect(pendingInvitations())->toBeEmpty();
    Mail::assertNothingQueued();
});

it('needs a valid email', function (string $email) {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);

    $this->actingAs($owner)
        ->post(route('studios.invitations.store', $studio), ['email' => $email])
        ->assertSessionHasErrors('email');

    Mail::assertNothingQueued();
})->with(['', 'not-an-email']);

it("doesn't let instructors or members invite", function (StudioRole $role) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, $role))
        ->post(route('studios.invitations.store', $studio), ['email' => 'maya@example.com'])
        ->assertForbidden();

    Mail::assertNothingQueued();
})->with([StudioRole::Instructor, StudioRole::Member]);

it("gives another studio's owner a 404", function () {
    $studio = Studio::factory()->create();
    $otherOwner = memberOf(Studio::factory()->create(), StudioRole::Owner);

    $this->actingAs($otherOwner)
        ->post(route('studios.invitations.store', $studio), ['email' => 'maya@example.com'])
        ->assertNotFound();

    expect(pendingInvitations())->toBeEmpty();
});

it('renders the invitation email with its link', function () {
    $mail = new StaffInvitationMail('Northside Yoga', 'Sam Hale', 'https://example.com/invite', 7);

    $mail->assertHasSubject('Join Northside Yoga as an instructor');
    $mail->assertSeeInHtml('Sam Hale has invited you to teach at Northside Yoga.');
    $mail->assertSeeInHtml('https://example.com/invite');
    $mail->assertSeeInText('This invitation expires in 7 days.');
});
