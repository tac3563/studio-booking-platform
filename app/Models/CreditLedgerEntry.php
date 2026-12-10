<?php

namespace App\Models;

use App\Enums\CreditReason;
use App\Exceptions\LedgerEntriesAreFinalException;
use App\Models\Concerns\BelongsToStudio;
use Database\Factories\CreditLedgerEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One change to a member's credits in a studio. Balances are the sum of these rows,
 * and rows are never edited, so every credit can be traced.
 *
 * @property int $id
 * @property int $user_id
 * @property int $amount
 * @property CreditReason $reason
 * @property int|null $booking_id
 * @property int|null $payment_id
 * @property string|null $note
 * @property int|null $created_by_id
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read User|null $createdBy
 */
#[Fillable(['studio_id', 'user_id', 'amount', 'reason', 'booking_id', 'payment_id', 'note', 'created_by_id'])]
class CreditLedgerEntry extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<CreditLedgerEntryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LedgerEntriesAreFinalException);
        static::deleting(fn () => throw new LedgerEntriesAreFinalException);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'reason' => CreditReason::class,
            'created_at' => 'datetime',
        ];
    }
}
