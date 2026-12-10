<?php

namespace App\Jobs\Timetable;

use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Fills a studio's timetable with sessions from its weekly schedules, four weeks ahead.
 * Safe to run again: sessions that already exist are left alone.
 *
 * Queries name the studio explicitly because a job has no current studio.
 */
class GenerateClassSessions implements ShouldQueue
{
    use Queueable;

    public const WEEKS_AHEAD = 4;

    public function __construct(public int $studioId) {}

    public function handle(): void
    {
        $studio = Studio::find($this->studioId);

        if ($studio === null) {
            return;
        }

        $now = CarbonImmutable::now($studio->timezone);
        $firstDay = $now->startOfDay();
        $lastDay = $firstDay->addWeeks(self::WEEKS_AHEAD)->subDay();

        $schedules = ClassSchedule::withoutGlobalScopes()
            ->where('studio_id', $studio->id)
            ->where('starts_on', '<=', $lastDay->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $firstDay->toDateString()))
            ->with(['classType' => fn ($query) => $query->withoutGlobalScopes()])
            ->get();

        $rows = $schedules->flatMap(fn (ClassSchedule $schedule): array => $this->sessionRows($schedule, $studio->timezone, $now, $firstDay, $lastDay));

        if ($rows->isEmpty()) {
            return;
        }

        ClassSession::withoutGlobalScopes()->insertOrIgnore($rows->all());
    }

    /**
     * @return list<array<string, int|string|null>>
     */
    private function sessionRows(ClassSchedule $schedule, string $timezone, CarbonImmutable $now, CarbonImmutable $firstDay, CarbonImmutable $lastDay): array
    {
        $from = $schedule->starts_on->toDateString() > $firstDay->toDateString()
            ? CarbonImmutable::parse($schedule->starts_on->toDateString(), $timezone)
            : $firstDay;
        $until = $schedule->ends_on !== null && $schedule->ends_on->toDateString() < $lastDay->toDateString()
            ? CarbonImmutable::parse($schedule->ends_on->toDateString(), $timezone)
            : $lastDay;

        $day = $from->addDays(($schedule->weekday - $from->dayOfWeekIso + 7) % 7);
        $rows = [];

        while ($day->toDateString() <= $until->toDateString()) {
            // Built from the local date and time, so 18:30 stays 18:30 when the clocks change.
            $startsAt = CarbonImmutable::parse($day->toDateString().' '.$schedule->starts_at, $timezone);

            if ($startsAt->greaterThan($now)) {
                $rows[] = [
                    'studio_id' => $schedule->studio_id,
                    'class_schedule_id' => $schedule->id,
                    'class_type_id' => $schedule->class_type_id,
                    'instructor_id' => $schedule->instructor_id,
                    'starts_at' => $startsAt->toIso8601String(),
                    'ends_at' => $startsAt->addMinutes($schedule->classType->duration_minutes)->toIso8601String(),
                    'capacity' => $schedule->classType->capacity,
                    'created_at' => now()->toIso8601String(),
                    'updated_at' => now()->toIso8601String(),
                ];
            }

            $day = $day->addWeek();
        }

        return $rows;
    }
}
