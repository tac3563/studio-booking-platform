<?php

namespace App\Http\Controllers\Invitations;

use App\Enums\StudioRole;
use App\Http\Controllers\Controller;
use App\Models\StaffInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class StaffInvitationAcceptanceController extends Controller
{
    public function store(Request $request, StaffInvitation $invitation): RedirectResponse
    {
        $user = $request->user();

        if (strcasecmp($user->email, $invitation->email) !== 0) {
            throw ValidationException::withMessages([
                'invitation' => __('This invitation is for :email. Log in with that email to accept it.', ['email' => $invitation->email]),
            ]);
        }

        // Locked, so two clicks at once can't both get past the checks below.
        DB::transaction(function () use ($invitation, $user): void {
            $invitation = StaffInvitation::withoutGlobalScopes()->lockForUpdate()->findOrFail($invitation->id);
            $studio = $invitation->studio;

            if ($invitation->isAccepted()) {
                throw ValidationException::withMessages(['invitation' => __('This invitation has already been accepted.')]);
            }

            if ($invitation->isExpired()) {
                throw ValidationException::withMessages(['invitation' => __('This invitation has expired. Ask the studio to send a new one.')]);
            }

            if ($user->roleIn($studio) !== null) {
                throw ValidationException::withMessages(['invitation' => __("You're already part of :studio.", ['studio' => $studio->name])]);
            }

            $studio->addMember($user, StudioRole::Instructor);

            $invitation->forceFill([
                'accepted_at' => now(),
                'accepted_by_id' => $user->id,
            ])->save();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __("You've joined :studio as an instructor.", ['studio' => $invitation->studio->name]),
        ]);

        return to_route('dashboard');
    }
}
