<?php

namespace App\Filament\Resources\GalleryImages;

use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Models\GalleryImage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * The site-wide photo gallery shown on the About Us section — lobby,
 * pool, exterior, ... — not tied to a specific room.
 */
class GalleryImageResource extends Resource
{
    protected static ?string $model = GalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('Gallery Photo');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Gallery');
    }

    public static function getNavigationLabel(): string
    {
        return __('Gallery');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Site Content');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryImages::route('/'),

        ];
    }
}
