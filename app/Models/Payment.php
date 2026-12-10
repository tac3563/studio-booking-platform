<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToStudio;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One attempt to buy a credit pack through Stripe Checkout. It starts pending, and only
 * the Stripe webhook marks it paid and adds the credits.
 *
 * @property int $id
 * @property int $user_id
 * @property int $credit_pack_id
 * @property string|null $stripe_checkout_session_id
 * @property PaymentStatus $status
 * @property int $credits
 * @property int $amount_pence
 * @property string $currency
 * @property CarbonImmutable|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read CreditPack $creditPack
 */
#[Fillable(['studio_id', 'user_id', 'credit_pack_id', 'stripe_checkout_session_id', 'status', 'credits', 'amount_pence', 'currency', 'paid_at'])]
class Payment extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    // Laravel's default format drops the offset, so a time in another timezone would be saved as if it were UTC.
    protected $dateFormat = 'Y-m-d H:i:sP';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<CreditPack, $this>
     */
    public function creditPack(): BelongsTo
    {
        return $this->belongsTo(CreditPack::class);
    }

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'credits' => 'integer',
            'amount_pence' => 'integer',
            'paid_at' => 'immutable_datetime',
        ];
    }
}
