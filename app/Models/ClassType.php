<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStudio;
use Database\Factories\ClassTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A kind of class a studio runs, such as "Power Vinyasa": how long it lasts and how many it holds.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int $duration_minutes
 * @property int $capacity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['studio_id', 'name', 'description', 'duration_minutes', 'capacity'])]
class ClassType extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<ClassTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'capacity' => 'integer',
        ];
    }
}
