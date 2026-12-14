<?php

namespace App\Models;

use App\Services\HotelMedia;
use Database\Factories\GalleryImageFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * One real photo in the site-wide gallery shown on the About section —
 * lobby, pool, exterior, ... — not tied to a specific room.
 *
 * @property int $id
 * @property string|null $category
 * @property string $path
 * @property array{en: string|null, ru: string|null}|null $alt
 * @property array<string, mixed>|null $crops
 * @property array<string, mixed>|null $draft
 * @property string|null $original_path
 * @property int|null $cloud_bytes
 * @property bool $pending
 * @property bool $tall
 * @property int $sort_order
 * @property bool $is_active
 */
class GalleryImage extends Model
{
    /** @use HasFactory<GalleryImageFactory> */
    use HasFactory;

    // Recognise the original hotel gallery before the first manual edit.
    public function album(): string
    {
        if ($this->category !== null) {
            return $this->category;
        }

        $name = basename($this->path);

        return match (true) {
            (bool) preg_match('/^(basseyn-[13]-scaled|dsc-2758b)-/', $name) => 'pool',
            str_starts_with($name, 'dsc-2759-scaled-') => 'beach',
            (bool) preg_match('/^(00-afalina-facade|afalina-feodosia[23]|dsc-2682-|dsc-2738-|dsc-27586b-)/', $name) => 'grounds',
            default => 'general',
        };
    }

    protected $fillable = ['path', 'category', 'alt', 'sort_order', 'is_active'];

    /**
     * `tall` is never admin-entered — whether a photo spans two grid rows
     * on the About section's masonry layout is derived from the real,
     * already-stored photo's own orientation, the moment its path changes.
     * This runs the same way whether the record came from the Filament
     * admin's upload or from GalleryImageSeeder.
     */
    protected static function booted(): void
    {
        static::saving(function (GalleryImage $image): void {
            if (! $image->isDirty('path') || HotelMedia::remote($image->path) || ! Storage::disk('public')->exists($image->path)) {
                return;
            }

            $size = getimagesize(Storage::disk('public')->path($image->path));
            $image->tall = $size !== false && $size[1] > $size[0];
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alt' => 'array',
            'crops' => 'array',
            'draft' => 'array',
            'pending' => 'boolean',
            'tall' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<GalleryImage>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->where('pending', false);
    }

    /**
     * @param  Builder<GalleryImage>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
