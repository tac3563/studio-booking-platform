<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A Stripe webhook event that has been handled. Stripe can deliver an event more than
 * once; the unique event ID makes the second delivery a no-op.
 *
 * @property int $id
 * @property string $stripe_event_id
 * @property string $type
 * @property CarbonImmutable $created_at
 */
#[Fillable(['stripe_event_id', 'type'])]
class StripeEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }
}
