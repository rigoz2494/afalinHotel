<?php

namespace App\Http\Controllers;

use App\Filament\Pages\ManageHotelSettings;
use App\Models\MediaStore;
use App\Services\DropboxStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class DropboxConnectController
{
    public static function begin(string $key, string $folder): string
    {
        $state = Str::random(48);
        $verifier = Str::random(80);
        $redirect = route('dropbox.callback');
        session()->put('dropbox.oauth', compact('state', 'key', 'folder', 'verifier', 'redirect') + ['user' => auth()->id(), 'expires' => now()->addMinutes(10)->timestamp]);

        return 'https://www.dropbox.com/oauth2/authorize?'.http_build_query([
            'client_id' => $key, 'redirect_uri' => $redirect, 'state' => $state, 'response_type' => 'code', 'token_access_type' => 'offline',
            'code_challenge_method' => 'S256', 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'scope' => DropboxStorage::SCOPES,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function __invoke(Request $request, DropboxStorage $api): RedirectResponse
    {
        $flow = $request->session()->pull('dropbox.oauth');
        abort_unless($request->user() && $flow && $request->user()->id === $flow['user'] && $flow['expires'] > now()->timestamp && is_string($request->query('state')) && hash_equals($flow['state'], $request->query('state')), 403);
        $back = ManageHotelSettings::getUrl(['section' => 'storage'], panel: 'admin');
        if (! is_string($request->query('code')) || ! $request->filled('code')) {
            return redirect($back)->with('dropbox_error', true);
        }
        try {
            $result = Http::asForm()->connectTimeout(5)->timeout(15)->post(DropboxStorage::TOKEN, [
                'client_id' => $flow['key'], 'code_verifier' => $flow['verifier'], 'redirect_uri' => $flow['redirect'], 'code' => $request->query('code'), 'grant_type' => 'authorization_code',
            ])->throw()->json();
            if (empty($result['refresh_token']) || empty($result['account_id']) || array_diff(explode(' ', DropboxStorage::SCOPES), explode(' ', $result['scope'] ?? ''))) {
                throw new \RuntimeException('Incomplete Dropbox grant');
            }
            $account = substr(hash('sha256', $result['account_id'].'|'.$flow['key']), 0, 32);
            $store = MediaStore::query()->where(['provider' => 'dropbox', 'account' => $account, 'bucket' => $flow['folder']])->first() ?? new MediaStore;
            $store->provider = 'dropbox';
            $store->account = $account;
            $store->bucket = $flow['folder'];
            $store->public_url = '';
            $store->credentials = ['key' => $flow['key'], 'secret' => $result['refresh_token']];
            $api->check($store, true);
            $store->save();

            return redirect($back)->with('dropbox_ready', $store->id);
        } catch (Throwable) {
            return redirect($back)->with('dropbox_error', true);
        }
    }
}
