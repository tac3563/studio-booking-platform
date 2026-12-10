<?php

namespace App\Http\Controllers\Timetable;

use App\Actions\Timetable\CancelClassSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\Timetable\EndClassScheduleRequest;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ClassScheduleEndController extends Controller
{
    public function store(EndClassScheduleRequest $request, Studio $studio, ClassSchedule $schedule, CancelClassSession $cancelClassSession): RedirectResponse
    {
        $schedule->update(['ends_on' => $request->string('ends_on')->toString()]);

        $cancelled = $this->cancelClassesAfterTheLastDay($schedule, $studio, $cancelClassSession);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(
            '{0} Class will end on :date.|{1} Class will end on :date. We cancelled :count class already on the timetable after that, and refunded anyone booked.|[2,*] Class will end on :date. We cancelled :count classes already on the timetable after that, and refunded anyone booked.',
            $cancelled,
            ['date' => $schedule->ends_on?->toDateString()],
        )]);

        return to_route('studios.schedules.index', $studio);
    }

    /**
     * Classes are generated weeks ahead, so some may already exist past the new last day.
     */
    private function cancelClassesAfterTheLastDay(ClassSchedule $schedule, Studio $studio, CancelClassSession $cancelClassSession): int
    {
        // In UTC, because query bindings drop the offset of a studio's local time.
        $dayAfterTheLast = CarbonImmutable::parse($schedule->ends_on?->toDateString(), $studio->timezone)->addDay()->utc();

        $sessions = ClassSession::query()
            ->where('class_schedule_id', $schedule->id)
            ->whereNull('cancelled_at')
            ->where('starts_at', '>=', $dayAfterTheLast)
            ->get();

        foreach ($sessions as $session) {
            $cancelClassSession->handle($session);
        }

        return $sessions->count();
    }
}
