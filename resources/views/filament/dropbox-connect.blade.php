<div style="display:grid;gap:1rem;font-size:.9rem">
    <div style="display:flex;flex-wrap:wrap;gap:.75rem">
        <x-filament::button type="button" wire:click="connectDropbox" wire:loading.attr="disabled">{{ __('Connect Dropbox') }}</x-filament::button>
        @if (!empty($this->data['media']['dropbox_id']))
            <x-filament::button type="button" color="gray" wire:click="checkDropbox" wire:loading.attr="disabled">{{ __('Check connection') }}</x-filament::button>
        @endif
    </div>
    <p>{{ __('After signing in, save settings. The site reserves 100 MB of free space. Existing files are not moved.') }}</p>
    <details>
        <summary style="cursor:pointer;font-weight:600">{{ __('First connection and permissions') }}</summary>
        <ol style="list-style:decimal;padding-inline-start:1.5rem;line-height:1.8;margin-top:.75rem">
            <li><a href="https://www.dropbox.com/developers/apps" target="_blank" rel="noopener noreferrer" style="text-decoration:underline">Dropbox App Console</a> · {{ __('Create a Scoped access app. App folder limits access to the application folder inside Apps. Full Dropbox is needed for an existing top-level folder and grants access to the whole drive.') }}</li>
            <li>{{ __('Enable these permissions and click Submit') }} — <code style="overflow-wrap:anywhere">{{ \App\Services\DropboxStorage::SCOPES }}</code>.</li>
            <li>{{ __('Enable Allow public clients for PKCE. Add this exact Redirect URI in Settings') }}<br><code style="overflow-wrap:anywhere;user-select:all">{{ route('dropbox.callback') }}</code></li>
            <li>{{ __('Copy the App key above and click Connect Dropbox.') }}</li>
        </ol>
    </details>
</div>
