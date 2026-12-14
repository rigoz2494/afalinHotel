<?php

namespace App\Filament\Resources\RoomUnits\Schemas;

use App\Filament\RoomPhotoEditor;
use App\Models\HotelSetting;
use App\Models\Room;
use App\Services\HotelMedia;
use App\Services\ImageOptimizer;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class RoomUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Specific room'))
                    ->columns(2)
                    ->schema([
                        Select::make('room_id')
                            ->label(__('Room type'))
                            ->relationship('room', 'id')
                            ->getOptionLabelFromRecordUsing(fn (Room $room): string => HotelSetting::adminLabel($room->name))
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('number')
                            ->label(__('Room number'))
                            ->helperText(__('e.g. "101" — must be unique within this room type.'))
                            ->required()
                            ->maxLength(20),
                        Toggle::make('has_balcony')
                            ->label(__('Has a balcony'))
                            ->helperText(__('This specific room — not every room of this type necessarily has one.')),
                        CheckboxList::make('amenities')
                            ->label(__('Amenities for this specific room'))
                            ->helperText(__('Leave blank to just show the room type\'s usual amenities instead.'))
                            ->options(array_combine(Room::AMENITY_TAGS, [
                                __('Double bed'), __('Twin beds'), __('Sofa'), __('Armchair'),
                                __('Table'), __('Nightstand'), __('Chairs'), __('Wardrobe'),
                                __('Coat rack'), __('TV'), __('Air conditioning'), __('Fridge'), __('Safe'),
                            ]))
                            ->columns(3)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('Photos and video'))
                    ->schema([
                        FileUpload::make('images')
                            ->live()
                            ->label(__('This room\'s own photos'))
                            ->helperText(fn (Get $get): string => filled($get('images'))
                                ? __('Recommended: landscape photos at least 1200px wide, JPG or PNG. They\'re automatically compressed to WebP, so file size isn\'t a concern.')
                                : __('Left blank, the room type\'s own photos are shown for this room instead.'))
                            ->image()
                            ->acceptedFileTypes(ImageOptimizer::ACCEPTED_MIME_TYPES)
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->maxSize(10240)
                            ->previewable()
                            ->deletable()
                            ->openable()
                            ->downloadable()
                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(ImageOptimizer::class)->storeAsWebp($file, 'room-units', 1200))
                            ->disk('public')->fetchFileInformation(false)->getUploadedFileUsing(fn (string $file): array => HotelMedia::fileInfo($file))
                            ->imagePreviewHeight('120')
                            ->panelLayout('grid'),
                        ...RoomPhotoEditor::fields(),
                        FileUpload::make('video_path')
                            ->label(__('Room video'))
                            ->helperText(__('Recommended length: 10–15 seconds. MP4, up to 10 MB. The video appears after the photos.'))
                            ->disk('public')->fetchFileInformation(false)->getUploadedFileUsing(fn (string $file): array => HotelMedia::fileInfo($file))
                            ->directory('room-unit-videos')
                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => HotelMedia::video($file))
                            ->visibility('public')
                            ->acceptedFileTypes(['video/mp4'])
                            ->maxSize(10240)
                            ->preventFilePathTampering()
                            ->openable(),
                    ]),

                Section::make(__('Visibility'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('sort_order')
                            ->label(__('Display order'))
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label(__('Available for booking'))
                            ->default(true),
                    ]),
            ]);
    }
}
