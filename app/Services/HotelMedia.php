<?php

namespace App\Services;

use App\Models\MediaStore;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\File\File;
use Throwable;

class HotelMedia
{
    /** @var array<int,string> */
    private array $domains = [];

    public static function remote(string $path): bool
    {
        return (bool) preg_match('~^(?:r2|dropbox)/[1-9][0-9]*/~', $path);
    }

    public static function relative(string $path): string
    {
        return self::remote($path) ? explode('/', $path, 3)[2] : $path;
    }

    public static function url(string $path): string
    {
        if (str_starts_with($path, 'http')) {
            return $path;
        }
        if (! self::remote($path)) {
            return Storage::disk('public')->url($path);
        }
        $id = (int) explode('/', $path, 3)[1];
        $instance = app(self::class);
        $domain = $instance->domains[$id] ??= MediaStore::query()->whereKey($id)->value('public_url') ?? '';

        if ($domain === '') {
            return URL::signedRoute('cloud.media', ['store' => $id, 'path' => self::relative($path)], absolute: false);
        }

        return $domain.'/'.self::relative($path);
    }

    /** @return array{name:string,size:int,type:?string,url:string} */
    public static function fileInfo(string $file): array
    {
        $mime = match (pathinfo($file, PATHINFO_EXTENSION)) {
            'mp4' => 'video/mp4',
            'webp' => 'image/webp',
            default => null,
        };

        return ['name' => basename($file), 'size' => 0, 'type' => $mime, 'url' => self::url($file)];
    }

    public static function video(File $file): string
    {
        return self::put('room-unit-videos/'.Str::ulid().'.mp4', $file->getContent(), 'video/mp4');
    }

    public static function put(string $path, string $content, string $mime): string
    {
        $store = MediaStore::current();
        try {
            if ($content !== '') {
                if ($store?->enabled) {
                    if ($store->provider === 'dropbox') {
                        app(DropboxStorage::class)->put($store, $path, $content);

                        return "dropbox/{$store->id}/".$path;
                    }
                    R2Quota::reserve($store, strlen($content));
                    app(R2Storage::class)->put($store, $path, $content, $mime);

                    return "r2/{$store->id}/".$path;
                }
                if (Storage::disk('public')->put($path, $content)) {
                    return $path;
                }
            }
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable) {
            // Never forward signed request details to the browser or logs.
        }
        throw ValidationException::withMessages(['data' => __('Media upload failed. Check storage settings.')]);
    }

    public static function delete(string $path): void
    {
        if (! self::remote($path)) {
            Storage::disk('public')->delete($path);

            return;
        }
        $store = MediaStore::findOrFail((int) explode('/', $path, 3)[1]);
        try {
            if ($store->provider === 'dropbox') {
                app(DropboxStorage::class)->delete($store, self::relative($path));

                return;
            }
            app(R2Storage::class)->delete($store, self::relative($path));
        } catch (Throwable) {
            logger()->warning('Cloud media cleanup failed', ['path' => $path]);
        }
    }
}
