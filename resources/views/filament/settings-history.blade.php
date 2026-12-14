<style>
    .hotel-dialog { margin: auto; width: min(96vw, 46rem); max-height: 94dvh; border-radius: 1rem; color: inherit; background: white; }
    .dark .hotel-dialog { background: var(--gray-900); }
    .hotel-dialog::backdrop { backdrop-filter: blur(6px); background: rgb(20 30 40 / .18); }
    .hotel-dialog header, .hotel-version { display:flex; flex-wrap:wrap; gap:.625rem; align-items:center; padding:1rem; }
    .hotel-dialog header { position:sticky; top:0; background:inherit; font-weight:600; z-index:1; }
    .hotel-dialog p { margin-inline-end:auto; }
    .hotel-version { border-top:1px solid var(--gray-400); font-size:.875rem; }
    .hotel-dialog iframe { width:100%; margin:auto; height:calc(94dvh - 7rem); background:white; }
</style>
<dialog class="hotel-dialog" x-ref="history" wire:ignore.self aria-label="{{ __('Settings history') }}">
    <header>
        <p>{{ __('Settings history') }}</p>
        <x-filament::button type="button" color="gray" x-on:click="$refs.history.close()">{{ __('Close') }}</x-filament::button>
    </header>
    @error('publication') <p role="alert" style="padding:1rem">{{ $message }}</p> @enderror
    <p x-show="dirty" style="padding:1rem">{{ __('Save or discard your changes before restoring.') }}</p>
    @forelse ($this->versions() as $v)
        <div class="hotel-version" wire:key="version-{{ $v->id }}">
            <p>
                <strong>#{{ $v->id }} · {{ $v->author }}</strong><br>
                {{ $v->restored_from ? __('Before restoring version').' #'.$v->restored_from : __('Before changes') }}
                {{ \Illuminate\Support\Carbon::parse($v->created_at)->timezone('Europe/Moscow')->format('d.m.Y H:i:s') }} MSK
            </p>
            <x-filament::button type="button" color="gray" wire:click="previewSettings({{ $v->id }})">{{ __('Preview') }}</x-filament::button>
            <x-filament::button type="button" x-bind:disabled="dirty" wire:confirm="{{ __('Restore this section now? The current version will remain in history.') }}" wire:click="restoreVersion({{ $v->id }})">{{ __('Restore') }}</x-filament::button>
        </div>
    @empty
        <p style="padding:1rem">{{ __('Previous versions will appear after changes are saved.') }}</p>
    @endforelse
</dialog>
<dialog class="hotel-dialog" style="width:96vw" x-ref="preview" wire:ignore.self x-on:close="previewUrl = null" aria-label="{{ __('Preview') }}">
    <header>
        <p>{{ __('Preview · Booking requests disabled') }}</p>
        <x-filament::button type="button" color="gray" x-on:click="mobile = !mobile">
            <span x-show="!mobile">{{ __('Mobile') }}</span><span x-show="mobile">{{ __('Desktop') }}</span>
        </x-filament::button>
        <x-filament::button type="button" x-on:click="$refs.preview.close()">{{ __('Close') }}</x-filament::button>
    </header>
    <template x-if="previewUrl">
        <iframe title="{{ __('Preview') }}" :src="previewUrl" :style="{ maxWidth: mobile ? '390px' : '100%' }"></iframe>
    </template>
</dialog>
