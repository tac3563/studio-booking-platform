<?php

namespace App\Queries\Timetable;

use App\Enums\BookingStatus;
use App\Models\ClassSession;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * A studio's sessions as the public sees them, for the timetable page and the API.
 *
 * Visitors aren't in the studio, so there's no current studio: queries name it instead.
 */
class PublishedSessions
{
    /**
     * Sessions starting from $from up to, but not including, $until.
     *
     * @return Collection<int, ClassSession>
     */
    public function between(
        Studio $studio,
        CarbonImmutable $from,
        CarbonImmutable $until,
        ?int $classTypeId = null,
        ?int $instructorId = null,
    ): Collection {
        return ClassSession::withoutGlobalScopes()
            ->whereBelongsTo($studio)
            // In UTC, because query bindings drop the offset of a studio's local time.
            ->where('starts_at', '>=', $from->utc())
            ->where('starts_at', '<', $until->utc())
            ->when($classTypeId !== null, fn ($query) => $query->where('class_type_id', $classTypeId))
            ->when($instructorId !== null, fn ($query) => $query->where('instructor_id', $instructorId))
            ->with([
                'classType' => fn ($query) => $query->withoutGlobalScopes()->select(['id', 'name']),
                'instructor:id,name',
            ])
            ->withCount(['bookings as places_taken' => fn ($query) => $query->withoutGlobalScopes()->whereIn('status', BookingStatus::holdingAPlace())])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
    }
}
