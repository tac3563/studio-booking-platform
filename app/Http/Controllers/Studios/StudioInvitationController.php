<?php

namespace App\Http\Controllers\Studios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Studios\InviteInstructorRequest;
use App\Mail\StaffInvitationMail;
use App\Models\StaffInvitation;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;

class StudioInvitationController extends Controller
{
    public function store(InviteInstructorRequest $request, Studio $studio): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $expiresAt = now()->addDays(StaffInvitation::LIFETIME_DAYS);

        // Re-inviting refreshes the pending invitation, so its old link works again.
        $invitation = StaffInvitation::query()
            ->whereNull('accepted_at')
            ->where('email', $email)
            ->first();

        if ($invitation !== null) {
            $invitation->update(['expires_at' => $expiresAt, 'invited_by_id' => $request->user()->id]);
        } else {
            $invitation = StaffInvitation::create([
                'email' => $email,
                'invited_by_id' => $request->user()->id,
                'expires_at' => $expiresAt,
            ]);
        }

        Mail::to($email)->queue(new StaffInvitationMail(
            studioName: $studio->name,
            inviterName: $request->user()->name,
            acceptUrl: URL::signedRoute('invitations.show', $invitation),
            lifetimeDays: StaffInvitation::LIFETIME_DAYS,
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent to :email.', ['email' => $email])]);

        return to_route('studios.members.index', $studio);
    }
}
