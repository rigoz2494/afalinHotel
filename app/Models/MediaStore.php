<?php

namespace App\Models;

use App\Services\DropboxStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $provider
 * @property bool $enabled
 * @property string $account
 * @property string $bucket
 * @property string $public_url
 * @property array{key:string,secret:string} $credentials
 */
class MediaStore extends Model
{
    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'enabled' => 'boolean'];
    }

    public static function current(): ?self
    {
        return self::query()->orderByDesc('enabled')->latest('id')->first();
    }

    /** @return array<string,mixed> */
    public static function formValues(): array
    {
        $store = self::current();
        $r2 = self::query()->where('provider', 'r2')->latest('id')->first();
        $dbx = self::query()->where('provider', 'dropbox')->orderByDesc('enabled')->latest('id')->first();

        return ['driver' => $store?->enabled ? $store->provider : 'local', 'dropbox_id' => $dbx?->id, 'app_key' => $dbx?->credentials['key'] ?? null, 'folder' => $dbx->bucket ?? 'афалина', 'account' => $r2?->account, 'bucket' => $r2?->bucket, 'public_url' => $r2?->public_url, 'key' => null, 'secret' => null];
    }

    /** @param array<string,mixed> $values */
    public static function configure(array $values): void
    {
        $driver = $values['driver'] ?? (! empty($values['enabled']) ? 'r2' : 'local');
        if ($driver === 'local') {
            self::query()->where('enabled', true)->update(['enabled' => false]);

            return;
        }
        if ($driver === 'dropbox') {
            $store = self::dropboxFor($values);
            try {
                app(DropboxStorage::class)->check($store);
            } catch (\Throwable) {
                throw ValidationException::withMessages(['data.media.folder' => __('Dropbox unavailable. Check the folder and reconnect.')]);
            }
            self::activate($store);

            return;
        }
        $store = self::query()->where('provider', 'r2')->latest('id')->first();
        $same = $store && $store->account === $values['account'] && $store->bucket === $values['bucket'];
        $key = trim($values['key'] ?? '');
        $secret = trim($values['secret'] ?? '');
        if ((! $same || $key !== '' || $secret !== '') && ($key === '' || $secret === '')) {
            throw ValidationException::withMessages(['data.media.key' => __('Enter both R2 keys for a new connection or key rotation.')]);
        }
        // Keep prior bucket references resolvable even after changing accounts.
        if (! $same) {
            $store = new self;
        }
        if ($key !== '') {
            $store->credentials = ['key' => $key, 'secret' => $secret];
        }
        $store->account = $values['account'];
        $store->bucket = $values['bucket'];
        $store->public_url = rtrim($values['public_url'] ?? '', '/');
        self::activate($store);
    }

    /** @param array<string,mixed> $values */
    public static function dropboxFor(array $values): self
    {
        $store = self::query()->where('provider', 'dropbox')->where('id', filter_var($values['dropbox_id'] ?? null, FILTER_VALIDATE_INT) ?: 0)->first();
        if (! $store || $store->bucket !== ($values['folder'] ?? '') || $store->credentials['key'] !== ($values['app_key'] ?? '')) {
            throw ValidationException::withMessages(['data.media.folder' => __('Connect Dropbox for this folder first.')]);
        }

        return $store;
    }

    private static function activate(self $store): void
    {
        DB::transaction(function () use ($store) {
            self::query()->where('enabled', true)->when($store->exists, fn ($query) => $query->whereKeyNot($store->id))->update(['enabled' => false]);
            $store->enabled = true;
            $store->save();
        });
    }
}
