<?php

namespace App\Http\Controllers\Invitations;

use App\Http\Controllers\Controller;
use App\Models\StaffInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class StaffInvitationController extends Controller
{
    public function show(Request $request, StaffInvitation $invitation): Response
    {
        $user = $request->user();

        // After logging in or signing up, Fortify sends people back here.
        if ($user === null) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return Inertia::render('invitations/Show', [
            'invitation' => [
                'studioName' => $invitation->studio->name,
                'email' => $invitation->email,
                'invitedBy' => $invitation->invitedBy?->name,
                'status' => $this->status($invitation),
            ],
            'emailMatches' => $user !== null && strcasecmp($user->email, $invitation->email) === 0,
            'acceptUrl' => URL::signedRoute('invitations.accept', $invitation),
        ]);
    }

    private function status(StaffInvitation $invitation): string
    {
        return match (true) {
            $invitation->isAccepted() => 'accepted',
            $invitation->isExpired() => 'expired',
            default => 'pending',
        };
    }
}
