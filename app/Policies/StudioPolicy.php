<?php

namespace App\Policies;

use App\Enums\StudioRole;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * People outside a studio get a 404, so they can't tell its pages exist.
 * People inside it without the right role get a 403.
 */
class StudioPolicy
{
    public function update(User $user, Studio $studio): Response
    {
        return $this->ownersOnly($user, $studio);
    }

    public function viewMembers(User $user, Studio $studio): Response
    {
        return $this->ownersOnly($user, $studio);
    }

    public function invite(User $user, Studio $studio): Response
    {
        return $this->ownersOnly($user, $studio);
    }

    public function manageTimetable(User $user, Studio $studio): Response
    {
        return $this->ownersOnly($user, $studio);
    }

    public function grantCredits(User $user, Studio $studio): Response
    {
        return $this->ownersOnly($user, $studio);
    }

    public function manageCreditPacks(User $user, Studio $studio): Response
    {
        return $this->ownersOnly($user, $studio);
    }

    public function viewReports(User $user, Studio $studio): Response
    {
        return $this->ownersOnly($user, $studio);
    }

    public function teach(User $user, Studio $studio): Response
    {
        $role = $user->roleIn($studio);

        if ($role === null) {
            return Response::denyAsNotFound();
        }

        return in_array($role, [StudioRole::Owner, StudioRole::Instructor], true)
            ? Response::allow()
            : Response::deny(__('Only instructors and the studio owner can do that.'));
    }

    private function ownersOnly(User $user, Studio $studio): Response
    {
        $role = $user->roleIn($studio);

        if ($role === null) {
            return Response::denyAsNotFound();
        }

        return $role === StudioRole::Owner
            ? Response::allow()
            : Response::deny(__('Only the studio owner can do that.'));
    }
}
