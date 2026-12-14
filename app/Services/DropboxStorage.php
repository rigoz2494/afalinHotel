<?php

namespace App\Services;

use App\Models\MediaStore;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class DropboxStorage
{
    private const API = 'https://api.dropboxapi.com/2/';

    private const CONTENT = 'https://content.dropboxapi.com/2/files/';

    public const TOKEN = 'https://api.dropboxapi.com/oauth2/token';

    public const SCOPES = 'account_info.read files.metadata.read files.content.read files.content.write';

    private function client(MediaStore $store): PendingRequest
    {
        $credentials = $store->credentials;
        $key = 'dropbox:'.hash('sha256', $credentials['key'].':'.$credentials['secret']);
        $encrypted = Cache::remember($key, now()->addMinutes(30), function () use ($credentials) {
            $response = Http::asForm()->connectTimeout(5)->timeout(15)->post(self::TOKEN, [
                'client_id' => $credentials['key'], 'refresh_token' => $credentials['secret'], 'grant_type' => 'refresh_token',
            ])->throw();
            $token = $response->json('access_token');
            if (! is_string($token) || $token === '') {
                throw new RuntimeException('Invalid Dropbox response');
            }

            return Crypt::encryptString($token);
        });

        return Http::connectTimeout(5)->timeout(45)->withoutRedirecting()->withToken(Crypt::decryptString($encrypted));
    }

    private function path(MediaStore $store, string $path): string
    {
        if (! preg_match('~^(rooms|gallery|room-units|room-unit-videos|hero-slideshow)/[a-zA-Z0-9_-]+\.(webp|mp4)$~D', $path)) {
            throw new RuntimeException('Invalid media path');
        }

        return '/'.$store->bucket.'/'.$path;
    }

    public function available(MediaStore $store): int
    {
        $space = $this->client($store)->withBody('null', 'application/json')->post(self::API.'users/get_space_usage')->throw()->json();
        if (! is_int($space['allocation']['allocated'] ?? null) || ! is_int($space['used'] ?? null)) {
            throw new RuntimeException('Unknown Dropbox quota');
        }

        return max(0, $space['allocation']['allocated'] - $space['used']);
    }

    public function check(MediaStore $store, bool $create = false): int
    {
        $free = $this->available($store);
        $args = ['path' => '/'.$store->bucket];
        $meta = $this->client($store)->post(self::API.'files/get_metadata', $args);
        if ($create && $meta->status() === 409 && ($meta->json()['error']['path']['.tag'] ?? null) === 'not_found') {
            $this->client($store)->post(self::API.'files/create_folder_v2', $args)->throw();
        } elseif (($meta->throw()->json()['.tag'] ?? null) !== 'folder') {
            throw new RuntimeException('Expected Dropbox folder');
        }

        return $free;
    }

    public function put(MediaStore $store, string $path, string $content): void
    {
        $target = $this->path($store, $path);
        Cache::lock('dropbox-upload:'.$store->account, 90)->block(10, function () use ($store, $target, $content) {
            if ($this->available($store) < strlen($content) + 100_000_000) {
                throw ValidationException::withMessages(['data' => __('Dropbox needs 100 MB of free space after upload.')]);
            }
            $response = $this->client($store)->withHeaders(['Dropbox-API-Arg' => json_encode(['path' => $target, 'mode' => 'add', 'autorename' => false, 'strict_conflict' => true], JSON_THROW_ON_ERROR)])
                ->withBody($content, 'application/octet-stream')->post(self::CONTENT.'upload')->throw();
            if ($response->json('size') !== strlen($content)) {
                throw new RuntimeException('Dropbox upload not confirmed');
            }
        });
    }

    /** @return array<string,mixed> */
    public function read(MediaStore $store, string $path, ?string $range): array
    {
        $headers = ['Dropbox-API-Arg' => json_encode(['path' => $this->path($store, $path)], JSON_THROW_ON_ERROR)];
        if ($range !== null) {
            $headers['Range'] = $range;
        }
        $response = $this->client($store)->withHeaders($headers)->get(self::CONTENT.'download')->throw();
        if (! $response->successful()) {
            throw new RuntimeException('Dropbox download not confirmed');
        }

        return ['Body' => $response->toPsrResponse()->getBody(), 'ContentLength' => $response->header('Content-Length') ?: $response->toPsrResponse()->getBody()->getSize(), 'ContentRange' => $response->header('Content-Range') ?: null];
    }

    public function delete(MediaStore $store, string $path): void
    {
        $this->client($store)->post(self::API.'files/delete_v2', ['path' => $this->path($store, $path)])->throw();
    }
}
