<?php

namespace App\Http\Controllers\Timetable;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Jobs\Timetable\GenerateClassSessions;
use App\Models\ClassSession;
use App\Models\Studio;
use Inertia\Inertia;
use Inertia\Response;

class ClassSessionController extends Controller
{
    public function index(Studio $studio): Response
    {
        // Scoped to the current studio. One query with counts, rather than counting per class.
        $sessions = ClassSession::query()
            ->where('ends_at', '>', now())
            ->where('starts_at', '<', now()->addWeeks(GenerateClassSessions::WEEKS_AHEAD))
            ->with(['classType:id,name', 'instructor:id,name'])
            ->withCount([
                'bookings as places_taken' => fn ($query) => $query->whereIn('status', BookingStatus::holdingAPlace()),
                'waitlistEntries',
            ])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        $days = $sessions
            ->groupBy(fn (ClassSession $session): string => $session->starts_at->setTimezone($studio->timezone)->toDateString())
            ->map(fn ($daySessions, string $date): array => [
                'date' => $date,
                'label' => $daySessions->first()->starts_at->setTimezone($studio->timezone)->translatedFormat('l j F'),
                'sessions' => $daySessions->map(fn (ClassSession $session): array => [
                    'id' => $session->id,
                    'startsAt' => $session->starts_at->setTimezone($studio->timezone)->format('H:i'),
                    'classTypeName' => $session->classType->name,
                    'instructorName' => $session->instructor?->name,
                    'capacity' => $session->capacity,
                    'placesTaken' => (int) $session->places_taken,
                    'waiting' => (int) $session->getAttribute('waitlist_entries_count'),
                    'cancelled' => $session->isCancelled(),
                    'started' => $session->starts_at->isPast(),
                ])->values(),
            ])
            ->values();

        return Inertia::render('studios/sessions/Index', [
            'days' => $days,
            'weeksAhead' => GenerateClassSessions::WEEKS_AHEAD,
        ]);
    }
}
