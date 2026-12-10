<?php

namespace App\Http\Controllers\PublicTimetable;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Queries\Credits\CreditBalance;
use App\Queries\Timetable\PublishedSessions;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicTimetableController extends Controller
{
    public function __invoke(Request $request, Studio $studio, PublishedSessions $publishedSessions, CreditBalance $creditBalance): Response
    {
        $weekStart = $this->weekStart($request->query('week'), $studio->timezone);
        $classTypeId = $this->idFrom($request->query('class_type'));
        $instructorId = $this->idFrom($request->query('instructor'));
        $sessions = $publishedSessions->between($studio, $weekStart, $weekStart->addWeek(), $classTypeId, $instructorId);

        // Brings guests back here after logging in or signing up, so they can join.
        if ($request->user() === null) {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        $viewer = $request->user();
        $isMember = $viewer !== null && $viewer->roleIn($studio) !== null;
        $bookedSessionIds = $isMember ? $this->bookedSessionIds($studio, $viewer, $sessions) : [];
        $waitlistedSessionIds = $isMember ? $this->waitlistedSessionIds($studio, $viewer, $sessions) : [];

        $days = collect(range(0, 6))->map(function (int $offset) use ($weekStart, $sessions, $studio, $bookedSessionIds, $waitlistedSessionIds): array {
            $day = $weekStart->addDays($offset);

            return [
                'date' => $day->toDateString(),
                'label' => $day->translatedFormat('l j F'),
                'sessions' => $sessions
                    ->filter(fn (ClassSession $session) => $session->starts_at->setTimezone($studio->timezone)->isSameDay($day))
                    ->values()
                    ->map(fn (ClassSession $session): array => [
                        'id' => $session->id,
                        'startsAt' => $session->starts_at->setTimezone($studio->timezone)->format('H:i'),
                        'endsAt' => $session->ends_at->setTimezone($studio->timezone)->format('H:i'),
                        'durationMinutes' => (int) $session->starts_at->diffInMinutes($session->ends_at),
                        'classTypeName' => $session->classType->name,
                        'instructorName' => $session->instructor?->name,
                        'capacity' => $session->capacity,
                        'placesLeft' => $session->placesLeft(),
                        'started' => $session->starts_at->isPast(),
                        'cancelled' => $session->isCancelled(),
                        'booked' => in_array($session->id, $bookedSessionIds, true),
                        'waitlisted' => in_array($session->id, $waitlistedSessionIds, true),
                    ]),
            ];
        });

        return Inertia::render('timetable/Show', [
            'studio' => ['name' => $studio->name, 'slug' => $studio->slug, 'timezone' => $studio->timezone],
            'week' => [
                'start' => $weekStart->toDateString(),
                'label' => __(':start to :end', [
                    'start' => $weekStart->translatedFormat('j F'),
                    'end' => $weekStart->addDays(6)->translatedFormat('j F Y'),
                ]),
                'previous' => $weekStart->subWeek()->toDateString(),
                'next' => $weekStart->addWeek()->toDateString(),
                'isCurrent' => $weekStart->equalTo(CarbonImmutable::now($studio->timezone)->startOfWeek(CarbonInterface::MONDAY)),
            ],
            'days' => $days,
            'isMember' => $isMember,
            'credits' => $isMember ? $creditBalance->inStudio($studio, $viewer) : null,
            'filters' => [
                'classType' => $classTypeId,
                'instructor' => $instructorId,
            ],
            'classTypes' => ClassType::withoutGlobalScopes()
                ->whereBelongsTo($studio)
                ->orderBy('name')
                ->get(['id', 'name']),
            // People who teach a weekly class here, so owners who don't teach aren't listed.
            'instructors' => User::query()
                ->whereIn('id', ClassSchedule::withoutGlobalScopes()->whereBelongsTo($studio)->whereNotNull('instructor_id')->select('instructor_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, int>
     */
    private function bookedSessionIds(Studio $studio, User $viewer, Collection $sessions): array
    {
        return Booking::withoutGlobalScopes()
            ->whereBelongsTo($studio)
            ->where('user_id', $viewer->id)
            ->whereIn('class_session_id', $sessions->modelKeys())
            ->whereIn('status', BookingStatus::holdingAPlace())
            ->pluck('class_session_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, int>
     */
    private function waitlistedSessionIds(Studio $studio, User $viewer, Collection $sessions): array
    {
        return WaitlistEntry::withoutGlobalScopes()
            ->whereBelongsTo($studio)
            ->where('user_id', $viewer->id)
            ->whereIn('class_session_id', $sessions->modelKeys())
            ->pluck('class_session_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    private function idFrom(mixed $value): ?int
    {
        if (! is_string($value) || ! ctype_digit($value)) {
            return null;
        }

        return (int) $value;
    }

    private function weekStart(mixed $week, string $timezone): CarbonImmutable
    {
        $today = CarbonImmutable::now($timezone);

        if (! is_string($week) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
            return $today->startOfWeek(CarbonInterface::MONDAY);
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $week, $timezone);

        if ($date === null || $date->format('Y-m-d') !== $week) {
            return $today->startOfWeek(CarbonInterface::MONDAY);
        }

        return $date->startOfWeek(CarbonInterface::MONDAY);
    }
}
