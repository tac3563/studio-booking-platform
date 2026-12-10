<?php

namespace App\Http\Middleware;

use App\Support\CurrentStudio;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            // A closure, so it's read after SetCurrentStudio has run for /s/ routes.
            'currentStudio' => function (): ?array {
                $currentStudio = app(CurrentStudio::class);

                if (! $currentStudio->has()) {
                    return null;
                }

                return [
                    'name' => $currentStudio->studio()->name,
                    'slug' => $currentStudio->studio()->slug,
                    'role' => $currentStudio->role()->value,
                ];
            },
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
