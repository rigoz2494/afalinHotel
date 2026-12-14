<?php

namespace App\Http\Controllers;

use App\Models\MediaStore;
use App\Services\DropboxStorage;
use App\Services\R2Quota;
use App\Services\R2Storage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CloudMediaController
{
    public function __invoke(Request $request, MediaStore $store, string $path, R2Storage $storage): StreamedResponse
    {
        abort_unless($store->public_url === '' && preg_match('~^(?:rooms|room-units|gallery|hero-slideshow|room-unit-videos)/[a-zA-Z0-9_-]+\.(?:webp|mp4)$~D', $path), 404);
        $range = $request->header('Range');
        abort_if($range !== null && ! preg_match('/^bytes=(?:\d+-\d*|-\d+)$/D', $range), 416);
        try {
            if ($store->provider === 'dropbox') {
                $result = app(DropboxStorage::class)->read($store, $path, $range);
            } else {
                R2Quota::reserve($store);
                $result = $storage->read($store, $path, $range);
            }
        } catch (ValidationException) {
            abort(429);
        } catch (Throwable) {
            abort(503);
        }
        $headers = ['Content-Type' => str_ends_with($path, '.mp4') ? 'video/mp4' : 'image/webp', 'Cache-Control' => 'public, max-age=86400, immutable', 'Accept-Ranges' => 'bytes', 'Content-Length' => $result['ContentLength']];
        if (isset($result['ContentRange'])) {
            $headers['Content-Range'] = $result['ContentRange'];
        }

        return response()->stream(function () use ($result) {
            $body = $result['Body'];
            while (! $body->eof()) {
                echo $body->read(65536);
            }
        }, isset($result['ContentRange']) ? 206 : 200, $headers);
    }
}
