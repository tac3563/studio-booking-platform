<?php

namespace App\Http\Controllers\Studios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Credits\GrantCreditsRequest;
use App\Models\StaffInvitation;
use App\Models\StudioMembership;
use App\Queries\Credits\CreditBalance;
use Inertia\Inertia;
use Inertia\Response;

class StudioMemberController extends Controller
{
    public function index(CreditBalance $creditBalance): Response
    {
        $balances = $creditBalance->ofEveryone();

        // Scoped to the current studio by BelongsToStudio, so no studio_id filter here.
        $members = StudioMembership::query()
            ->with('user:id,name,email')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (StudioMembership $membership): array => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role->value,
                'roleLabel' => $membership->role->label(),
                'joinedAt' => $membership->created_at?->toDateString(),
                'credits' => $balances[$membership->user_id] ?? 0,
            ]);

        // Scoped to the current studio as well. Expired ones stay listed so owners can re-send.
        $invitations = StaffInvitation::query()
            ->whereNull('accepted_at')
            ->with('invitedBy:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (StaffInvitation $invitation): array => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'invitedBy' => $invitation->invitedBy?->name,
                'expiresAt' => $invitation->expires_at->toDateString(),
                'expired' => $invitation->isExpired(),
            ]);

        return Inertia::render('studios/Members', [
            'members' => $members,
            'invitations' => $invitations,
            'invitationLifetimeDays' => StaffInvitation::LIFETIME_DAYS,
            'maxGrantedCredits' => GrantCreditsRequest::MAX_CREDITS,
        ]);
    }
}
