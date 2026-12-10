<?php

namespace App\Support;

use App\Enums\StudioRole;
use App\Exceptions\MissingCurrentStudioException;
use App\Models\Studio;

/**
 * The studio the current request or job is working in. Bound as a scoped
 * singleton, so it is reset between requests and between queued jobs.
 */
class CurrentStudio
{
    private ?Studio $studio = null;

    private ?StudioRole $role = null;

    public function set(Studio $studio, StudioRole $role): void
    {
        $this->studio = $studio;
        $this->role = $role;
    }

    public function has(): bool
    {
        return $this->studio !== null;
    }

    public function studio(): Studio
    {
        return $this->studio ?? throw new MissingCurrentStudioException;
    }

    public function role(): StudioRole
    {
        return $this->role ?? throw new MissingCurrentStudioException;
    }
}
