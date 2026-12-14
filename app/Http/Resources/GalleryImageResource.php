<?php

namespace App\Http\Resources;

use App\Models\GalleryImage;
use App\Services\HotelMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GalleryImage
 */
class GalleryImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'category' => $this->album(),
            'src' => url(HotelMedia::url($this->path)),
            'alt' => $this->alt ?? ['ru' => null, 'en' => null],
            'crops' => $this->crops,
            'tall' => $this->tall,
        ];
    }
}
