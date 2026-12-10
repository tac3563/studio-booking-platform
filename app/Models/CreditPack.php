<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStudio;
use Database\Factories\CreditPackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * Credits a studio sells for one price. A drop-in is a 1-credit pack. Packs are hidden
 * rather than deleted once sold, so past payments still point at them.
 *
 * @property int $id
 * @property string $name
 * @property int $credits
 * @property int $price_pence
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['studio_id', 'name', 'credits', 'price_pence', 'active'])]
class CreditPack extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<CreditPackFactory> */
    use HasFactory;

    // Every studio charges in pounds in v1.
    public const CURRENCY = 'gbp';

    public function formattedPrice(): string
    {
        return (string) Number::currency($this->price_pence / 100, in: strtoupper(self::CURRENCY), locale: 'en_GB');
    }

    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'price_pence' => 'integer',
            'active' => 'boolean',
        ];
    }
}
