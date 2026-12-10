<?php

namespace App\Policies;

use App\Enums\StudioRole;
use App\Models\ClassSession;
use App\Models\User;
use App\Support\CurrentStudio;
use Illuminate\Auth\Access\Response;

class ClassSessionPolicy
{
    public function __construct(private readonly CurrentStudio $currentStudio) {}

    // Instructors only see their own classes. Anyone else's is a 404, so its register isn't revealed.
    public function takeRegister(User $user, ClassSession $session): Response
    {
        if ($this->currentStudio->role() === StudioRole::Owner) {
            return Response::allow();
        }

        return $session->instructor_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
