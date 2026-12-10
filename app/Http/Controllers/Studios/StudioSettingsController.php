<?php

namespace App\Http\Controllers\Studios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Studios\UpdateStudioSettingsRequest;
use App\Models\Studio;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StudioSettingsController extends Controller
{
    public function edit(Studio $studio): Response
    {
        return Inertia::render('studios/Settings', [
            'settings' => [
                'name' => $studio->name,
                'timezone' => $studio->timezone,
                'cancellationWindowHours' => $studio->cancellation_window_hours,
            ],
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(UpdateStudioSettingsRequest $request, Studio $studio): RedirectResponse
    {
        $studio->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Studio settings saved.')]);

        return to_route('studios.settings.edit', $studio);
    }
}
