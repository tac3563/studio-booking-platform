<?php

namespace App\Http\Controllers\Register;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeachingController extends Controller
{
    public const DAYS_AHEAD = 7;

    public function index(Request $request, Studio $studio): Response
    {
        // From the start of today in the studio, so classes earlier today stay listed for their register.
        // In UTC, because query bindings drop the offset.
        $startOfToday = CarbonImmutable::now($studio->timezone)->startOfDay()->utc();

        $sessions = ClassSession::query()
            ->where('instructor_id', $request->user()->id)
            ->where('starts_at', '>=', $startOfToday)
            ->where('starts_at', '<', $startOfToday->addDays(self::DAYS_AHEAD + 1))
            ->with(['classType:id,name'])
            ->withCount(['bookings as places_taken' => fn ($query) => $query->whereIn('status', BookingStatus::holdingAPlace())])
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
                    'capacity' => $session->capacity,
                    'placesTaken' => (int) $session->places_taken,
                    'cancelled' => $session->isCancelled(),
                ])->values(),
            ])
            ->values();

        return Inertia::render('studios/teaching/Index', [
            'days' => $days,
            'daysAhead' => self::DAYS_AHEAD,
        ]);
    }
}
