<?php

namespace App\Http\Controllers;

use App\Enums\StudioRole;
use App\Models\Studio;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $studios = $request->user()
            ->studios()
            ->orderBy('name')
            ->get()
            ->map(function (Studio $studio): array {
                /** @var object{role: string} $pivot */
                $pivot = $studio->getRelation('pivot');
                $role = StudioRole::from($pivot->role);

                return [
                    'id' => $studio->id,
                    'name' => $studio->name,
                    'slug' => $studio->slug,
                    'role' => $role->value,
                    'roleLabel' => $role->label(),
                ];
            });

        return Inertia::render('Dashboard', [
            'studios' => $studios,
        ]);
    }
}
