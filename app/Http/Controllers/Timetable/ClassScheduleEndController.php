<?php

namespace App\Http\Controllers\Timetable;

use App\Http\Controllers\Controller;
use App\Http\Requests\Timetable\EndClassScheduleRequest;
use App\Models\ClassSchedule;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ClassScheduleEndController extends Controller
{
    public function store(EndClassScheduleRequest $request, Studio $studio, ClassSchedule $schedule): RedirectResponse
    {
        $schedule->update(['ends_on' => $request->string('ends_on')->toString()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class will end on :date.', ['date' => $schedule->ends_on?->toDateString()])]);

        return to_route('studios.schedules.index', $studio);
    }
}
