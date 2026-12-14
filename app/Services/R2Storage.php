<?php

namespace App\Services;

use App\Models\MediaStore;
use Aws\S3\S3Client;

class R2Storage
{
    private function client(MediaStore $store): S3Client
    {
        $credentials = $store->credentials;

        return new S3Client([
            'version' => 'latest', 'region' => 'auto',
            'endpoint' => "https://{$store->account}.r2.cloudflarestorage.com",
            'credentials' => $credentials, 'use_path_style_endpoint' => true,
            'request_checksum_calculation' => 'when_required',
            'http' => ['connect_timeout' => 5, 'timeout' => 40],
            'retries' => 0,
        ]);
    }

    public function put(MediaStore $store, string $path, string $content, string $mime): void
    {
        $this->client($store)->putObject(['Bucket' => $store->bucket, 'Key' => $path, 'Body' => $content, 'ContentType' => $mime]);
    }

    /** @return array<string,mixed> */
    public function read(MediaStore $store, string $path, ?string $range): array
    {
        $params = ['Bucket' => $store->bucket, 'Key' => $path];
        if ($range !== null) {
            $params['Range'] = $range;
        }

        return $this->client($store)->getObject($params)->toArray();
    }

    public function delete(MediaStore $store, string $path): void
    {
        $this->client($store)->deleteObject(['Bucket' => $store->bucket, 'Key' => $path]);
    }
}
