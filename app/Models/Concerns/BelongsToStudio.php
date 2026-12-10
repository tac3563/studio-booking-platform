<?php

namespace App\Models\Concerns;

use App\Models\Scopes\StudioScope;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Limits every query to the current studio and fills in studio_id on create.
 * Queries with no current studio throw rather than return every studio's rows.
 *
 * @property int $studio_id
 */
trait BelongsToStudio
{
    public static function bootBelongsToStudio(): void
    {
        static::addGlobalScope(new StudioScope);

        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('studio_id'))) {
                $model->setAttribute('studio_id', app(CurrentStudio::class)->studio()->id);
            }
        });
    }

    /**
     * @return BelongsTo<Studio, $this>
     */
    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }
}
