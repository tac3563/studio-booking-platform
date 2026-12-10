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
 *
 * Runs before route model binding (see bootstrap/app.php), so studio-owned models
 * in the same URL, like {classType}, are looked up inside this studio's scope.
 */
class SetCurrentStudio
{
    public function __construct(private CurrentStudio $currentStudio) {}

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $slug = $route?->parameter('studio');

        $studio = is_string($slug) ? Studio::where('slug', $slug)->first() : null;

        abort_if($studio === null, 404);

        $role = $request->user()?->roleIn($studio);

        abort_if($role === null, 404);

        $this->currentStudio->set($studio, $role);
        $route->setParameter('studio', $studio);

        return $next($request);
    }
}
