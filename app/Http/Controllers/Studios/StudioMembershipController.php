<?php

namespace App\Http\Controllers\Studios;

use App\Enums\StudioRole;
use App\Http\Controllers\Controller;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudioMembershipController extends Controller
{
    public function store(Request $request, Studio $studio): RedirectResponse
    {
        // Staff and existing members keep the role they have.
        if ($request->user()->roleIn($studio) !== null) {
            return to_route('timetable.show', $studio);
        }

        $studio->addMember($request->user(), StudioRole::Member);

        Inertia::flash('toast', ['type' => 'success', 'message' => __("You've joined :name.", ['name' => $studio->name])]);

        return to_route('timetable.show', $studio);
    }
}
