<?php

namespace App\Http\Controllers\Studios;

use App\Actions\Studios\CreateStudio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Studios\StoreStudioRequest;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StudioController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('studios/Create', [
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function store(StoreStudioRequest $request, CreateStudio $createStudio): RedirectResponse
    {
        /** @var array{name: string, timezone: string} $data */
        $data = $request->validated();

        $studio = $createStudio->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Studio created.')]);

        return to_route('studios.settings.edit', $studio);
    }
}
