<?php

namespace App\Filament\Resources\GalleryImages\Pages;

use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Models\GalleryImage;
use App\Services\HotelMedia;
use App\Services\ImageOptimizer;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ListGalleryImages extends Page
{
    protected static string $resource = GalleryImageResource::class;

    protected string $view = 'filament.pages.gallery-studio';

    public ?TemporaryUploadedFile $upload = null;

    public function getTitle(): string
    {
        return __('Gallery');
    }

    /** @param Collection<int,GalleryImage> $photos */
    private function revision(Collection $photos): string
    {
        return hash('sha256', $photos->toJson());
    }

    /** @return array<string,mixed> */
    private function item(GalleryImage $photo): array
    {
        $disk = Storage::disk('public');
        $private = Storage::disk('local');
        $bytes = $photo->cloud_bytes ?? ($disk->exists($photo->path) ? $disk->size($photo->path) : 0);
        if ($photo->original_path && $private->exists($photo->original_path)) {
            $bytes += $private->size($photo->original_path);
        }

        return [
            'id' => $photo->id,
            'src' => HotelMedia::url($photo->path),
            'bytes' => $bytes,
            'pending' => $photo->pending,
            'original' => (bool) $photo->original_path,
            'changed' => $photo->draft !== null,
            'category' => $photo->draft['category'] ?? $photo->album(),
        ] + ($photo->draft ?? [
            'alt' => $photo->alt ?? ['ru' => null, 'en' => null],
            'active' => $photo->is_active,
            'crops' => $photo->crops,
            'remove' => false,
        ]);
    }

    public function downloadOriginal(int $id): StreamedResponse
    {
        $photo = GalleryImage::query()->findOrFail($id);
        abort_unless($photo->original_path !== null, 404);

        return Storage::disk('local')->download($photo->original_path);
    }

    /** @return array<string,mixed> */
    protected function getViewData(): array
    {
        $photos = GalleryImage::query()->orderBy('id')->get();

        return ['studio' => [
            'revision' => $this->revision($photos),
            'items' => $photos->sortBy(fn (GalleryImage $photo) => $photo->draft['order'] ?? $photo->sort_order)
                ->map(fn (GalleryImage $photo) => $this->item($photo))->values()->all(),
        ]];
    }

    /** @return array<string,mixed> */
    public function addPhoto(string $revision): array
    {
        $file = $this->upload;
        $this->upload = null;
        if (! $file || Validator::make(['file' => $file], ['file' => 'required|image|mimetypes:'.implode(',', ImageOptimizer::ACCEPTED_MIME_TYPES).'|max:10240'])->fails()) {
            return ['error' => 'Выберите JPEG, PNG, GIF или WebP до 10 МБ.'];
        }
        $original = null;
        $path = null;
        try {
            $original = Storage::disk('local')->putFile('gallery-originals', $file);
            if (! $original) {
                throw new RuntimeException('Cannot store original');
            }
            $size = getimagesize($file->getRealPath());
            $path = app(ImageOptimizer::class)->storeAsWebp($file, 'gallery', 1800, bytes: $bytes);
            $result = DB::transaction(function () use ($path, $original, $revision, $bytes, $size) {
                $photos = GalleryImage::query()->orderBy('id')->lockForUpdate()->get();
                if ($revision !== $this->revision($photos)) {
                    return $this->conflict();
                }
                $photo = new GalleryImage(['path' => $path, 'is_active' => false]);
                $photo->pending = true;
                if (HotelMedia::remote($path)) {
                    $photo->cloud_bytes = $bytes;
                    $photo->tall = $size !== false && $size[1] > $size[0];
                }
                $photo->original_path = $original;
                $photo->draft = ['active' => true, 'alt' => ['ru' => null, 'en' => null], 'crops' => null, 'remove' => false, 'order' => max($photos->count(), (int) $photos->max('sort_order') + 1)];
                $photo->save();

                return ['item' => $this->item($photo), 'revision' => $this->revision(GalleryImage::query()->orderBy('id')->get())];
            });
        } catch (Throwable $e) {
            report($e);
            $result = ['error' => 'Не удалось обработать фото. Проверьте файл, свободное место и настройки хранилища.'];
        }
        if (isset($result['error'])) {
            if ($original) {
                Storage::disk('local')->delete($original);
            }
            if ($path) {
                HotelMedia::delete($path);
            }
        }

        return $result;
    }

    /** @return array{error:string} */
    private function conflict(): array
    {
        return ['error' => 'Галерея изменилась в другом окне. Обновите страницу перед продолжением.'];
    }

    /**
     * @param  list<array<string,mixed>>  $items
     * @return array<string,mixed>
     */
    public function saveGallery(array $items, string $revision, string $action): array
    {
        $validator = Validator::make(compact('items', 'action'), [
            'action' => 'in:draft,publish,discard',
            'items' => 'array|list',
            'items.*' => 'array:id,alt,active,remove,crops,category',
            'items.*.category' => 'sometimes|required|in:general,pool,grounds,beach',
            'items.*.id' => 'required|integer|distinct',
            'items.*.alt' => 'required|array:ru,en',
            'items.*.alt.*' => 'nullable|string|max:150',
            'items.*.active' => 'required|boolean',
            'items.*.remove' => 'required|boolean',
            'items.*.crops' => 'nullable|array:desktop,mobile',
            'items.*.crops.*' => 'array:x,y,zoom,ratio',
            'items.*.crops.*.x' => 'required|numeric|between:0,100',
            'items.*.crops.*.y' => 'required|numeric|between:0,100',
            'items.*.crops.*.zoom' => 'required|numeric|between:1,4',
            'items.*.crops.*.ratio' => 'nullable|numeric|between:0.25,4',
        ]);
        if ($validator->fails()) {
            return ['error' => $validator->errors()->first()];
        }

        return DB::transaction(function () use ($items, $revision, $action) {
            $photos = GalleryImage::query()->orderBy('id')->lockForUpdate()->get();
            if ($revision !== $this->revision($photos) || $photos->count() !== count($items) ||
                array_diff(array_column($items, 'id'), $photos->modelKeys())) {
                return $this->conflict();
            }
            $byId = $photos->keyBy('id');
            foreach ($items as $order => $item) {
                $photo = $byId->get((int) $item['id']) ?? throw new RuntimeException('Photo missing');
                unset($item['id']);
                if ($action === 'draft') {
                    $photo->draft = $item + ['order' => $order];
                } elseif ($action === 'discard' ? $photo->pending : $item['remove']) {
                    $photo->delete();
                    DB::afterCommit(function () use ($photo) {
                        if ($photo->original_path && str_starts_with($photo->original_path, 'gallery-originals/')) {
                            Storage::disk('local')->delete($photo->original_path);
                        }
                        if (str_starts_with(HotelMedia::relative($photo->path), 'gallery/') && ! GalleryImage::query()->where('path', $photo->path)->exists()) {
                            HotelMedia::delete($photo->path);
                        }
                    });

                    continue;
                } else {
                    $photo->draft = null;
                    if ($action === 'publish') {
                        $photo->pending = false;
                        $photo->sort_order = $order;
                        $photo->is_active = $item['active'];
                        $photo->alt = $item['alt'];
                        $photo->category = $item['category'] ?? $photo->album();
                        $photo->crops = $item['crops'] ?? null;
                    }
                }
                $photo->save();
            }

            return $this->getViewData()['studio'];
        });
    }
}
