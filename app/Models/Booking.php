<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\BelongsToStudio;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's place in one class session. Cancelled bookings are kept, so the
 * ledger entries that point at them still make sense.
 *
 * @property int $id
 * @property int $class_session_id
 * @property int $user_id
 * @property BookingStatus $status
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $reminder_sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ClassSession $session
 * @property-read User $user
 */
#[Fillable(['studio_id', 'class_session_id', 'user_id', 'status', 'cancelled_at'])]
class Booking extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    // Laravel's default format drops the offset, so a time in another timezone would be saved as if it were UTC.
    protected $dateFormat = 'Y-m-d H:i:sP';

    public function holdsAPlace(): bool
    {
        return in_array($this->status, BookingStatus::holdingAPlace(), true);
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'cancelled_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
        ];
    }
}
