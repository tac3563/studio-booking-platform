<?php

namespace App\Http\Middleware;

use App\Models\Studio;
use App\Support\CurrentStudio;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the {studio} in the URL the current studio, for people who belong to it.
 * Anyone else gets a 404, the same as a studio that doesn't exist.
 */
class SetCurrentStudio
{
    public function __construct(private CurrentStudio $currentStudio) {}

    public function handle(Request $request, Closure $next): Response
    {
        $studio = $request->route('studio');

        abort_unless($studio instanceof Studio, 404);

        $role = $request->user()?->roleIn($studio);

        abort_if($role === null, 404);

        $this->currentStudio->set($studio, $role);

        return $next($request);
    }
}
