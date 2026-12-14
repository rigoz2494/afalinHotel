<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        $options = [
            'sea' => [__('Sea breeze'), __('Light seasonal background, full-color logo and gentle waves.')],
            'premium' => [__('Premium'), __('White logo on a deep sea background with a fine wave.')],
            'signature' => [__('Signature'), __('The dolphin appears first, followed by the lettering and wave.')],
        ];
    @endphp
    <link rel="stylesheet" href="{{ asset('css/preloader-cards.css') }}?v={{ filemtime(public_path('css/preloader-cards.css')) }}">
    <div class="loader-picker" role="radiogroup" aria-label="{{ $getLabel() }}"
         data-season="{{ \App\Models\HotelSetting::seasonalTheme($get('seasonal_theme')) }}">
        <svg width="0" height="0" aria-hidden="true" style="position:absolute">
            <defs>
                <filter id="loader-color-preview" color-interpolation-filters="sRGB">
                    <feColorMatrix values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 1.06 -0.06"/>
                </filter>
                <filter id="loader-white-preview" color-interpolation-filters="sRGB">
                    <feColorMatrix values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  -1 0 0 1.06 -0.06"/>
                </filter>
            </defs>
        </svg>
        @foreach ($options as $key => [$title, $description])
            <label class="loader-card" wire:key="loader-card-{{ $key }}">
                <span class="loader-art" data-style="{{ $key }}" aria-hidden="true">
                    @if ($key === 'sea')
                        <svg viewBox="0 0 800 260" preserveAspectRatio="none">
                            <path opacity=".3" d="M0 72 Q200 4 400 72 T800 72 V260 H0Z"/>
                            <path opacity=".4" d="M0 118 Q200 186 400 118 T800 118 V260 H0Z"/>
                            <path opacity=".55" d="M0 176 Q200 118 400 176 T800 176 V260 H0Z"/>
                        </svg>
                    @elseif ($key === 'premium')
                        <svg viewBox="0 0 260 16" fill="none" stroke="#a8e7f6" stroke-width="2">
                            <path pathLength="1" d="M1 8 Q32 8 64 5 T130 8 T196 11 T259 8"/>
                        </svg>
                    @endif
                    @if ($key === 'signature')
                        @foreach (['dolphin', 'letters', 'swell'] as $layer)
                            <img class="{{ $layer }}" src="/images/afalina-logo.webp" alt="">
                        @endforeach
                    @else
                        <img src="/images/afalina-logo.webp" alt="">
                    @endif
                </span>
                <span class="loader-choice">
                    <input type="radio" class="fi-radio-input" name="{{ $getStatePath() }}" value="{{ $key }}"
                           {{ $applyStateBindingModifiers('wire:model') }}="{{ $getStatePath() }}"
                           @disabled($isDisabled())>
                    <strong>{{ $title }}</strong>
                </span>
                <span class="loader-desc">{{ $description }}</span>
            </label>
        @endforeach
    </div>
</x-dynamic-component>
