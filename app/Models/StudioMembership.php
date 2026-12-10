<?php

namespace App\Models;

use App\Enums\StudioRole;
use App\Models\Concerns\BelongsToStudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A person's role in one studio: a row of studio_user, as a model so it can be
 * queried, scoped and listed on its own.
 *
 * @property int $id
 * @property int $user_id
 * @property StudioRole $role
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class StudioMembership extends Model
{
    use BelongsToStudio;

    protected $table = 'studio_user';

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
            'role' => StudioRole::class,
        ];
    }
}
