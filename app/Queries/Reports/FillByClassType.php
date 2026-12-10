<?php

namespace App\Queries\Reports;

use App\Enums\BookingStatus;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * How full each class type's classes were, over classes that started in a period.
 * One grouped query, with bookings counted per class in a subquery.
 */
class FillByClassType
{
    /**
     * @return list<array{id: int, name: string, classes: int, capacity: int, placesBooked: int}>
     */
    public function between(Studio $studio, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $placesTaken = DB::table('bookings')
            ->where('studio_id', $studio->id)
            ->whereIn('status', array_map(fn (BookingStatus $status): string => $status->value, BookingStatus::holdingAPlace()))
            ->groupBy('class_session_id')
            ->selectRaw('class_session_id, count(*) as taken');

        /** @var list<object{id: int, name: string, classes: int, capacity: int|string, places_booked: int|string}> $rows */
        $rows = DB::table('class_types')
            ->join('class_sessions', 'class_sessions.class_type_id', '=', 'class_types.id')
            ->leftJoinSub($placesTaken, 'places', 'places.class_session_id', '=', 'class_sessions.id')
            ->where('class_types.studio_id', $studio->id)
            ->whereNull('class_sessions.cancelled_at')
            // In UTC, because query bindings drop the offset.
            ->where('class_sessions.starts_at', '>=', $from->utc())
            ->where('class_sessions.starts_at', '<', $until->utc())
            ->groupBy('class_types.id', 'class_types.name')
            ->selectRaw('class_types.id, class_types.name, count(class_sessions.id) as classes, sum(class_sessions.capacity) as capacity, coalesce(sum(places.taken), 0) as places_booked')
            ->orderByRaw('coalesce(sum(places.taken), 0)::float / sum(class_sessions.capacity) desc')
            ->orderBy('class_types.name')
            ->get()
            ->all();

        return array_map(fn (object $row): array => [
            'id' => (int) $row->id,
            'name' => $row->name,
            'classes' => (int) $row->classes,
            'capacity' => (int) $row->capacity,
            'placesBooked' => (int) $row->places_booked,
        ], $rows);
    }
}
