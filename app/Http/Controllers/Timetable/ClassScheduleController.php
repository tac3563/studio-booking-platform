<?php

namespace App\Http\Controllers\Timetable;

use App\Enums\StudioRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Timetable\StoreClassScheduleRequest;
use App\Jobs\Timetable\GenerateClassSessions;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClassScheduleController extends Controller
{
    public function index(Studio $studio): Response
    {
        $today = now($studio->timezone)->toDateString();

        // Ended schedules drop off; their sessions stay on the timetable they were generated for.
        $schedules = ClassSchedule::query()
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->with(['classType:id,name', 'instructor:id,name'])
            ->orderBy('weekday')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get()
            ->map(fn (ClassSchedule $schedule): array => [
                'id' => $schedule->id,
                'classTypeName' => $schedule->classType->name,
                'instructorName' => $schedule->instructor?->name,
                'weekday' => $schedule->weekday,
                'startsAt' => substr($schedule->starts_at, 0, 5),
                'startsOn' => $schedule->starts_on->toDateString(),
                'endsOn' => $schedule->ends_on?->toDateString(),
            ]);

        return Inertia::render('studios/schedules/Index', [
            'schedules' => $schedules,
            'today' => $today,
            'timezone' => $studio->timezone,
        ]);
    }

    public function create(Studio $studio): Response
    {
        $instructors = $studio->members()
            ->wherePivotIn('role', [StudioRole::Owner->value, StudioRole::Instructor->value])
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name]);

        return Inertia::render('studios/schedules/Create', [
            'classTypes' => ClassType::query()->orderBy('name')->get(['id', 'name']),
            'instructors' => $instructors,
            'today' => now($studio->timezone)->toDateString(),
            'timezone' => $studio->timezone,
        ]);
    }

    public function store(StoreClassScheduleRequest $request, Studio $studio): RedirectResponse
    {
        ClassSchedule::create($request->validated());

        // Fill the next few weeks now rather than waiting for the nightly run.
        GenerateClassSessions::dispatch($studio->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class added to the timetable.')]);

        return to_route('studios.schedules.index', $studio);
    }
}
