<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStudio;
use Carbon\CarbonImmutable;
use Database\Factories\WaitlistEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member waiting for a place in a full class. The entry is removed when they're
 * booked or leave the waitlist, so only people still waiting have one.
 *
 * @property int $id
 * @property int $class_session_id
 * @property int $user_id
 * @property CarbonImmutable $created_at
 * @property-read ClassSession $session
 * @property-read User $user
 */
#[Fillable(['studio_id', 'class_session_id', 'user_id'])]
class WaitlistEntry extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<WaitlistEntryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    // Laravel's default format drops the offset, so a time in another timezone would be saved as if it were UTC.
    protected $dateFormat = 'Y-m-d H:i:sP';

    /**
     * First come, first served.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInQueueOrder(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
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
            'created_at' => 'immutable_datetime',
        ];
    }
}
