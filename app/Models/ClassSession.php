<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStudio;
use Carbon\CarbonImmutable;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One dated class on the timetable, which people book. Times are stored in UTC. Capacity
 * is copied from the class type when the session is made, so later edits don't change it.
 *
 * @property int $id
 * @property int|null $class_schedule_id
 * @property int $class_type_id
 * @property int|null $instructor_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int $capacity
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $places_taken Only set when loaded with a count of places taken.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ClassSchedule|null $schedule
 * @property-read ClassType $classType
 * @property-read User|null $instructor
 */
#[Fillable(['studio_id', 'class_schedule_id', 'class_type_id', 'instructor_id', 'starts_at', 'ends_at', 'capacity'])]
class ClassSession extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    // Laravel's default format drops the offset, so a time in the studio's timezone would be saved as if it were UTC.
    protected $dateFormat = 'Y-m-d H:i:sP';

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * Cancelling before this time refunds the credit.
     */
    public function refundDeadline(Studio $studio): CarbonImmutable
    {
        return $this->starts_at->subHours($studio->cancellation_window_hours);
    }

    public function placesLeft(): int
    {
        return max(0, $this->capacity - ($this->places_taken ?? 0));
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<WaitlistEntry, $this>
     */
    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(WaitlistEntry::class);
    }

    /**
     * @return BelongsTo<ClassSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class, 'class_schedule_id');
    }

    /**
     * @return BelongsTo<ClassType, $this>
     */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'capacity' => 'integer',
        ];
    }
}
