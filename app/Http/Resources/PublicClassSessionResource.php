<?php

namespace App\Http\Resources;

use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassSession
 */
class PublicClassSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'class_type' => [
                'id' => $this->classType->id,
                'name' => $this->classType->name,
            ],
            'instructor' => $this->instructor === null ? null : [
                'id' => $this->instructor->id,
                'name' => $this->instructor->name,
            ],
            'starts_at' => $this->starts_at->utc()->toIso8601String(),
            'ends_at' => $this->ends_at->utc()->toIso8601String(),
            'capacity' => $this->capacity,
            'places_left' => $this->placesLeft(),
            'cancelled' => $this->isCancelled(),
        ];
    }
}
