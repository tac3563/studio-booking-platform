<?php

namespace App\Http\Controllers\PublicTimetable;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Queries\Timetable\PublishedSessions;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicTimetableController extends Controller
{
    public function __invoke(Request $request, Studio $studio, PublishedSessions $publishedSessions): Response
    {
        $weekStart = $this->weekStart($request->query('week'), $studio->timezone);
        $sessions = $publishedSessions->between($studio, $weekStart, $weekStart->addWeek());

        $days = collect(range(0, 6))->map(function (int $offset) use ($weekStart, $sessions, $studio): array {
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
                        'cancelled' => $session->isCancelled(),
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
        ]);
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
