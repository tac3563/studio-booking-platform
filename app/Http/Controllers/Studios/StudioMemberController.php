<?php

namespace App\Http\Controllers\Studios;

use App\Http\Controllers\Controller;
use App\Models\StaffInvitation;
use App\Models\StudioMembership;
use Inertia\Inertia;
use Inertia\Response;

class StudioMemberController extends Controller
{
    public function index(): Response
    {
        // Scoped to the current studio by BelongsToStudio, so no studio_id filter here.
        $members = StudioMembership::query()
            ->with('user:id,name,email')
            ->orderBy('created_at')
            ->get()
            ->map(fn (StudioMembership $membership): array => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role->value,
                'roleLabel' => $membership->role->label(),
                'joinedAt' => $membership->created_at?->toDateString(),
            ]);

        return Inertia::render('studios/Members', [
            'members' => $members,
            'invitationLifetimeDays' => StaffInvitation::LIFETIME_DAYS,
        ]);
    }
}
