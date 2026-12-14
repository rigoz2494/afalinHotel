<?php

namespace App\Filament\Resources\RoomUnits\Tables;

use App\Models\HotelSetting;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Services\HotelMedia;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RoomUnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('images')
                    ->label('')
                    ->getStateUsing(fn (RoomUnit $record): ?string => isset($record->images[0]) ? url(HotelMedia::url($record->images[0])) : null)
                    ->limit(1)
                    ->circular(),
                TextColumn::make('room.name')
                    ->label(__('Room type'))
                    // See the identical comment in RoomsTable.php:
                    // formatStateUsing() is called once per element for an
                    // array-cast attribute, not once with the {en, ru} pair.
                    ->getStateUsing(fn (RoomUnit $record): string => HotelSetting::adminLabel($record->room->name))
                    ->sortable(),
                TextColumn::make('number')
                    ->label(__('Number'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('has_balcony')
                    ->label(__('Balcony'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('Available'))
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label(__('Order'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('room')
                    ->label(__('Room type'))
                    ->options(fn (): array => Room::query()->ordered()->get()
                        ->mapWithKeys(fn (Room $room): array => [$room->id => HotelSetting::adminLabel($room->name)])
                        ->all())
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('has_balcony')
                    ->label(__('Balcony')),
                TernaryFilter::make('is_active')
                    ->label(__('Available')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
