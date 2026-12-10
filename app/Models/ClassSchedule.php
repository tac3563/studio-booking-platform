<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStudio;
use Database\Factories\ClassScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A class that repeats weekly, such as "Power Vinyasa, Tuesdays at 18:30". The start time is
 * local to the studio's timezone; sessions are generated from it in UTC.
 *
 * @property int $id
 * @property int $class_type_id
 * @property int|null $instructor_id
 * @property int $weekday ISO weekday: 1 is Monday, 7 is Sunday.
 * @property string $starts_at Local time as HH:MM:SS.
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ClassType $classType
 * @property-read User|null $instructor
 */
#[Fillable(['studio_id', 'class_type_id', 'instructor_id', 'weekday', 'starts_at', 'starts_on', 'ends_on'])]
class ClassSchedule extends Model
{
    use BelongsToStudio;

    /** @use HasFactory<ClassScheduleFactory> */
    use HasFactory;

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
            'weekday' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }
}
