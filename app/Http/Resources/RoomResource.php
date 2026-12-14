<?php

namespace App\Http\Resources;

use App\Models\Room;
use App\Services\HotelMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Room
 */
class RoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'use_category_photos' => $this->use_category_photos,
            'image_crops' => array_map(fn (string $path) => $this->image_crops[hash('sha256', $path)] ?? null,
                array_values($this->images ?? [])),
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            // Absolute, not relative: used as og:image on each room's own
            // sitemap URL, which platforms like Telegram fetch directly.
            'images' => collect($this->images ?? [])
                ->map(fn (string $path): string => str_starts_with($path, 'http') ? $path : url(HotelMedia::url($path)))
                ->values()
                ->all(),
            'base_price' => $this->base_price,
            'amenities' => [
                'capacity' => $this->capacity,
                'area_m2' => $this->area_m2,
                'floors' => $this->floors,
                'bed_type' => $this->bed_type,
                // A fixed vocabulary of tags (see Room::AMENITY_TAGS), each
                // mapped to one icon and a bilingual label on the frontend —
                // not free text, so there's nothing here left to translate.
                'tags' => $this->amenities ?? [],
            ],
            // The specific, numbered physical rooms of this type, for the
            // Section 2 "View Available Rooms" modal. Expects the room to
            // have been loaded `with(['units' => fn ($q) => $q->active()...`
            // — see RoomService::listActive() — rather than lazy-loading
            // per room here.
            'units' => RoomUnitResource::collection($this->whenLoaded('units')),
        ];
    }
}
