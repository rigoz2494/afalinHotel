<?php

namespace App\Http\Resources;

use App\Models\RoomUnit;
use App\Services\HotelMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RoomUnit
 */
class RoomUnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Falls back to the room type's own photos/tags when this specific
        // room hasn't been given its own — the type's are still accurate,
        // just not as specific as this room's own would be.
        $images = collect($this->images ?: $this->room->images ?? [])
            ->map(fn (string $path): string => str_starts_with($path, 'http') ? $path : url(HotelMedia::url($path)))
            ->values()
            ->all();

        return [
            'id' => $this->id,
            'image_crops' => array_map(fn (string $path) => ($this->images ? $this->image_crops : $this->room->image_crops)[hash('sha256', $path)] ?? null,
                array_values($this->images ?: $this->room->images ?? [])),
            'number' => $this->number,
            'images' => $images,
            'video_url' => $this->video_path === null ? null : url(HotelMedia::url($this->video_path)),
            'amenities' => $this->amenities ?: ($this->room->amenities ?? []),
            'has_balcony' => $this->has_balcony,
        ];
    }
}
