@php
    $catalog = \App\Support\SiteTexts::catalog();
    $groups = array_values(array_unique(['Homepage hero', ...array_column($catalog, 'group')]));
@endphp
<div class="site-copy">
    @error('data.site_texts')
        <p role="alert" style="color:var(--danger-600);margin-bottom:1rem">{{ $message }}</p>
    @enderror
    <div wire:ignore x-data="{
        query: '', group: 'Homepage hero',
        catalog: @js($catalog),
        groups: @js(collect($groups)->mapWithKeys(fn ($name) => [$name => __($name)])),
        results: [],
        search() {
            const q = this.query.trim().toLowerCase()
            this.results = Object.keys(this.catalog).filter(key => {
                const defaults = this.catalog[key]
                const values = this.$wire.data.site_texts[key]
                return [defaults.ru, defaults.en, values.ru, values.en].some(text => text?.toLowerCase().includes(q))
            })
        },
        get matches() {
            return this.query.trim() ? this.results : Object.keys(this.catalog).filter(key => this.catalog[key].group === this.group)
        }
    }" x-init="$watch('query', () => search())">
        <div class="copy-grid">
            <x-filament::input.wrapper>
                <x-filament::input type="search" x-model.debounce.250ms="query" :placeholder="__('Search site texts')" :aria-label="__('Search site texts')" />
            </x-filament::input.wrapper>
            <x-filament::input.wrapper>
                <x-filament::input.select x-model="group" x-bind:disabled="query.trim().length > 0" :aria-label="__('Site texts')">
                    @foreach($groups as $group)
                        <option value="{{ $group }}">{{ __($group) }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
        <p x-cloak x-show="!matches.length" style="margin-top:1rem">{{ __('No matches') }}</p>
        <template x-for="key in matches" :key="key">
            <article>
                <p x-show="query.trim()" style="font-size:.8rem;margin-bottom:.3rem;opacity:.75" x-text="groups[catalog[key].group]"></p>
                <strong x-text="catalog[key][@js(app()->getLocale() === 'ru' ? 'ru' : 'en')]"></strong>
                <p x-show="catalog[key].ru.includes('{')" style="margin-top:.25rem">{{ __('Keep the placeholders in braces.') }}</p>
                <div class="copy-grid" style="margin-top:.65rem">
                    @foreach(['ru'=>'Russian','en'=>'English'] as $lang=>$label)
                        <div>
                            <label>
                                {{ __($label) }}
                                <textarea maxlength="500" rows="2" x-model="$wire.data.site_texts[key].{{ $lang }}"></textarea>
                            </label>
                            <button type="button" x-show="$wire.data.site_texts[key].{{ $lang }} !== catalog[key].{{ $lang }}"
                                    @click="$wire.data.site_texts[key].{{ $lang }} = catalog[key].{{ $lang }}">
                                {{ __('Restore default') }}
                            </button>
                        </div>
                    @endforeach
                </div>
            </article>
        </template>
    </div>
    <style>
        .site-copy { font-size: .875rem; }
        .site-copy .copy-grid { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(min(100%,18rem),1fr)); }
        .site-copy article { margin-top:1rem; padding:1rem; border:1px solid var(--gray-200); background:white; border-radius:.85rem; }
        .dark .site-copy article { background:var(--gray-900); border-color:var(--gray-700); }
        .site-copy textarea { display:block; margin-top:.375rem; width:100%; padding:.6rem; border:1px solid var(--gray-400); border-radius:.625rem; color:inherit; background:transparent; resize:vertical; }
        .site-copy button { margin-top:.35rem; text-decoration:underline; cursor:pointer; }
    </style>
</div>
