<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property array{en: string, ru: string} $name
 * @property string $slug
 * @property array{en: string, ru: string} $description
 * @property int $capacity
 * @property array{en: string, ru: string} $bed_type
 * @property array<string, mixed>|null $image_crops
 * @property bool $use_category_photos
 * @property float|null $area_m2
 * @property string|null $floors
 * @property array<int, string> $amenities
 * @property array<int, string> $images
 * @property int $base_price
 * @property int|null $discount_percentage
 * @property int $sort_order
 * @property bool $is_active
 */
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * The fixed vocabulary of amenity tags the admin can pick from, and the
     * only values `amenities` is ever expected to hold — each maps to one
     * minimalist icon and a bilingual label on the frontend (see
     * resources/js/composables/useLocale.ts and RoomsSection.vue).
     *
     * @var array<int, string>
     */
    public const array AMENITY_TAGS = [
        'double_bed', 'twin_beds', 'sofa', 'armchair', 'table', 'nightstand',
        'chairs', 'wardrobe', 'hanger', 'tv', 'ac', 'fridge', 'safe_box',
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'capacity',
        'area_m2',
        'floors',
        'bed_type',
        'amenities',
        'images',
        'image_crops',
        'use_category_photos',
        'base_price',
        'discount_percentage',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'area_m2' => 'float',
            'description' => 'array',
            'bed_type' => 'array',
            'amenities' => 'array',
            'images' => 'array',
            'image_crops' => 'array',
            'use_category_photos' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Optional, room-specific price or discount override for a given period.
     * The room's regular rate for that period otherwise comes from
     * PricingPeriod's modifier_percentage; see PricingService.
     *
     * @return HasMany<RoomPrice, $this>
     */
    public function discountOverrides(): HasMany
    {
        return $this->hasMany(RoomPrice::class);
    }

    /**
     * The specific, numbered physical rooms of this type (e.g. "101",
     * "102"), each with its own photos and exact amenities — see RoomUnit.
     *
     * @return HasMany<RoomUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(RoomUnit::class);
    }

    /**
     * @param  Builder<Room>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Room>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
