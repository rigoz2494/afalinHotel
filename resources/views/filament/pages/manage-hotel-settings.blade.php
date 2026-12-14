<x-filament-panels::page>
    @if ($this->section !== 'account')
        <nav aria-label="{{ __('Site Settings') }}" class="flex flex-wrap gap-2">
            @foreach ($this->getSettingsLinks() as $section => $label)
                <x-filament::button
                    tag="a"
                    :href="$this->getUrl(['section' => $section])"
                    :color="$this->section === $section ? 'primary' : 'gray'"
                    :aria-current="$this->section === $section ? 'page' : null"
                >
                    {{ $label }}
                </x-filament::button>
            @endforeach
        </nav>
    @endif

    <style>
        .hotel-save-bar {
            position: sticky;
            top: var(--topbar-height, 4rem);
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .75rem 1rem;
            margin-bottom: 1.25rem;
            border-radius: .875rem;
            background: var(--gray-50);
            box-shadow: 0 1px 3px rgb(0 0 0 / 10%);
            font-size: .875rem;
        }
        .dark .hotel-save-bar { background: var(--gray-900); }
        .hotel-save-bar .fi-btn { flex-shrink: 0; }
        .hotel-save-bar:not(.is-dirty) button[type=submit] {
            background: var(--gray-200);
            color: var(--gray-700);
        }
        .dark .hotel-save-bar:not(.is-dirty) button[type=submit] {
            background: var(--gray-700);
            color: var(--gray-100);
        }
        .hotel-save-bar.is-dirty {
            box-shadow: inset 0 0 0 1px var(--primary-500), 0 3px 10px rgb(0 0 0 / 8%);
        }
        .hotel-save-bar.is-dirty [role=status]::before {
            content: '';
            display: inline-block;
            width: .5rem;
            height: .5rem;
            border-radius: 50%;
            margin-inline-end: .5rem;
            background: var(--primary-500);
        }
        @media (max-width: 32rem) {
            .hotel-save-bar { padding: .625rem; gap: .5rem; font-size: .75rem; line-height: 1.25; }
            .hotel-save-bar .fi-btn { font-size: .8125rem; padding-inline: .625rem; }
        }
    </style>

    {{-- Live fields sync before saving, so compare against the last successful save. --}}
    <form wire:submit="save"
        x-data="{
            saved: '', previewUrl: null, mobile: false,
            snapshot() {
                return JSON.stringify([this.$wire.data, this.$wire.heroCrops], (key, value) => value === '' ? null : value)
            },
            init() { this.saved = this.$wire.dropboxReady ? '' : this.snapshot() },
            get dirty() { return this.saved !== this.snapshot() }
        }"
        x-on:hotel-preview-ready.window="previewUrl = $event.detail.url; $refs.preview.showModal()"
        x-on:hotel-settings-saved.window="saved = snapshot()"
    >
        <div class="hotel-save-bar" :class="{ 'is-dirty': dirty }">
            <span role="status" style="margin-inline-end:auto">
                <span x-show="!dirty">{{ __('No changes') }}</span>
                <span x-cloak x-show="dirty">{{ __('Unsaved changes') }}</span>
            </span>
            @if ($this->revision)
                <x-filament::button type="button" color="gray" x-on:click="$refs.history.showModal()">{{ __('History') }}</x-filament::button>
                <x-filament::button type="button" class="preview-button" color="gray" wire:click="previewSettings">{{ __('Preview') }}</x-filament::button>
            @endif
            <x-filament::button type="submit" wire:target="save">
                {{ __('Save settings') }}
            </x-filament::button>
        </div>
        @error('publication') <p role="alert">{{ $message }}</p> @enderror
        @if ($this->revision)
            @include('filament.settings-history')
        @endif
        <fieldset wire:loading.attr="disabled" wire:target="save" style="min-width: 0">
            {{ $this->form }}
        </fieldset>
    </form>
</x-filament-panels::page>
