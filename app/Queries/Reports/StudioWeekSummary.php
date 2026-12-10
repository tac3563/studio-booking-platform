<?php

namespace App\Queries\Reports;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\StudioRole;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * A studio's numbers for one week, Monday to Sunday in its timezone. Each figure is one
 * aggregate query, so the cost doesn't grow with the number of classes or members.
 */
class StudioWeekSummary
{
    /**
     * @return array{weekStart: CarbonImmutable, classes: int, placesBooked: int, capacity: int, sales: array{count: int, credits: int, pence: int}, newMembers: int}
     */
    public function for(Studio $studio, CarbonImmutable $day): array
    {
        $weekStart = $day->setTimezone($studio->timezone)->startOfWeek(CarbonInterface::MONDAY);
        // In UTC, because query bindings drop the offset of a studio's local time.
        $from = $weekStart->utc();
        $until = $weekStart->addWeek()->utc();

        /** @var object{classes: int|null, capacity: int|null} $classes */
        $classes = DB::table('class_sessions')
            ->where('studio_id', $studio->id)
            ->whereNull('cancelled_at')
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $until)
            ->selectRaw('count(*) as classes, sum(capacity) as capacity')
            ->first();

        $placesBooked = DB::table('bookings')
            ->join('class_sessions', 'class_sessions.id', '=', 'bookings.class_session_id')
            ->where('bookings.studio_id', $studio->id)
            ->whereIn('bookings.status', array_map(fn (BookingStatus $status): string => $status->value, BookingStatus::holdingAPlace()))
            ->whereNull('class_sessions.cancelled_at')
            ->where('class_sessions.starts_at', '>=', $from)
            ->where('class_sessions.starts_at', '<', $until)
            ->count();

        /** @var object{count: int|null, credits: int|null, pence: int|null} $sales */
        $sales = DB::table('payments')
            ->where('studio_id', $studio->id)
            ->where('status', PaymentStatus::Paid->value)
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<', $until)
            ->selectRaw('count(*) as count, sum(credits) as credits, sum(amount_pence) as pence')
            ->first();

        $newMembers = DB::table('studio_user')
            ->where('studio_id', $studio->id)
            ->where('role', StudioRole::Member->value)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $until)
            ->count();

        return [
            'weekStart' => $weekStart,
            'classes' => (int) $classes->classes,
            'placesBooked' => $placesBooked,
            'capacity' => (int) $classes->capacity,
            'sales' => [
                'count' => (int) $sales->count,
                'credits' => (int) $sales->credits,
                'pence' => (int) $sales->pence,
            ],
            'newMembers' => $newMembers,
        ];
    }
}
