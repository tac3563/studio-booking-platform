<?php

namespace App\Actions\Studios;

use App\Enums\StudioRole;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Used by the create-studio form now, and by the demo seeders later.
 */
class CreateStudio
{
    /**
     * @param  array{name: string, timezone: string}  $data
     */
    public function handle(User $owner, array $data): Studio
    {
        return DB::transaction(function () use ($owner, $data): Studio {
            $studio = Studio::create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'timezone' => $data['timezone'],
            ]);

            $studio->addMember($owner, StudioRole::Owner);

            return $studio;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'studio';
        $slug = $base;
        $suffix = 2;

        while (Studio::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
