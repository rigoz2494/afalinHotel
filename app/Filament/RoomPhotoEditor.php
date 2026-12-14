<?php

namespace App\Filament;

use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\View;

final class RoomPhotoEditor
{
    /** @return array{Hidden,View} */
    public static function fields(): array
    {
        return [
            Hidden::make('image_crops')
                ->formatStateUsing(fn (?array $state) => $state ?? [])
                ->dehydrateStateUsing(function ($state, $livewire): array {
                    $saved = [];
                    // Upload keys survive temporary files being converted to WebP.
                    // Persist by final path so sorting and deletion cannot shift frames.
                    foreach (data_get($livewire, 'data.images', []) ?? [] as $key => $path) {
                        if (! is_string($path)) {
                            continue;
                        }
                        $hash = hash('sha256', $path);
                        $frames = $state[$key] ?? $state[$hash] ?? [];
                        foreach (['desktop', 'mobile'] as $mode) {
                            $frame = $frames[$mode] ?? null;
                            if (! is_array($frame)) {
                                continue;
                            }
                            $saved[$hash][$mode] = [
                                'x' => min(100, max(0, (float) ($frame['x'] ?? 50))),
                                'y' => min(100, max(0, (float) ($frame['y'] ?? 50))),
                                'zoom' => min(4, max(1, (float) ($frame['zoom'] ?? 1))),
                            ];
                        }
                    }

                    return $saved;
                }),
            View::make('filament.hero-crops')->viewData(['roomPhotos' => true])->columnSpanFull(),
        ];
    }
}
