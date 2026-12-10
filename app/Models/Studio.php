<?php

namespace App\Models;

use App\Enums\StudioRole;
use Database\Factories\StudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $timezone
 * @property int $cancellation_window_hours
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'timezone', 'cancellation_window_hours'])]
class Studio extends Model
{
    /** @use HasFactory<StudioFactory> */
    use HasFactory;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function addMember(User $user, StudioRole $role): void
    {
        $this->members()->attach($user, ['role' => $role->value]);
    }

    protected function casts(): array
    {
        return [
            'cancellation_window_hours' => 'integer',
        ];
    }
}
