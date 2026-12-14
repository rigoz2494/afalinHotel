<script setup lang="ts">
import CoastAction from './CoastAction.vue';
import { MapPin } from '@lucide/vue';
import { ref } from 'vue';
import { localized, useLocale } from '@/composables/useLocale';
import type { HotelSettings } from '@/types/landing';

defineProps<{ hotel: HotelSettings }>();
const { t, locale } = useLocale();

// The hotel's verified Yandex Business listing (org id 12100073003) -
// both the embedded widget below and this link point at the same real,
// Yandex-geocoded place, not a guessed pin or a generic text search.
const yandexOrgUrl = 'https://yandex.ru/maps/org/afalina/12100073003/';
const yandexMapWidgetSrc =
    'https://yandex.ru/map-widget/v1/org/afalina/12100073003/?ll=35.381746%2C45.037573&z=16';

// The map is a cross-origin iframe, so there's no way to tell its own
// pan/zoom gestures apart from a scroll of the page itself from here -
// a finger (or scroll wheel) passing over it while scrolling the site
// gets eaten by the map instead. This transparent tap-to-unlock overlay
// is the standard fix: it owns the gesture first (so the page scrolls
// normally), and steps aside for the real map underneath once the guest
// deliberately taps it.
const mapUnlocked = ref(false);
</script>

<template>
    <section
        id="location"
        class="text-coast-ink relative flex scroll-mt-14 flex-col items-center px-4 py-10 sm:scroll-mt-16 sm:px-6 sm:py-14 lg:row-span-3 lg:grid lg:grid-rows-subgrid lg:items-stretch lg:bg-transparent lg:p-0"
    >
        <div class="relative w-full max-w-3xl text-center lg:contents">
            <div class="lg:text-left">
                <h2
                    class="font-coastal-heading text-3xl leading-tight font-medium sm:text-4xl"
                >
                    {{ localized(hotel.section_headings.location, locale) }}
                </h2>
                <p class="text-coast-muted mt-3 text-sm sm:text-base">
                    {{ t('locationIntro') }}
                </p>

                <div
                    class="text-coast-muted mt-3 flex items-center justify-center gap-2 text-sm lg:justify-start"
                >
                    <MapPin class="text-coast-blue size-5 shrink-0" />
                    {{ t('mapAddress') }}
                </div>
            </div>

            <!--
                Yandex's own embeddable widget for the hotel's verified
                Business listing (org id 12100073003) - not a pin guessed
                from coordinates, so accuracy is Yandex's own live data, not
                ours. The two small overlaid links are Yandex's required
                attribution for the embed (their terms for this widget), so
                they stay, just restyled to sit cleanly over the rounded
                container instead of the raw default markup.
            -->
            <div
                class="border-coast-line relative mt-5 overflow-hidden rounded-xl border bg-white shadow-sm sm:mt-6 lg:mt-0"
            >
                <a
                    :href="yandexOrgUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="absolute top-2 left-2 z-10 rounded bg-black/40 px-1.5 py-0.5 text-[11px] text-white/80 backdrop-blur-sm hover:text-white"
                    >{{ localized(hotel.hotel_name, locale) }}</a
                >
                <iframe
                    :src="yandexMapWidgetSrc"
                    :title="t('locationMapTitle')"
                    class="block h-64 w-full sm:h-80 lg:h-[clamp(19rem,48svh,34rem)]"
                    loading="lazy"
                    allowfullscreen
                ></iframe>
                <button
                    v-if="!mapUnlocked"
                    type="button"
                    class="text-coast-ink absolute inset-0 flex cursor-pointer items-center justify-center bg-white/15 text-sm font-medium backdrop-blur-[1px] transition hover:bg-transparent"
                    @click="mapUnlocked = true"
                >
                    <span
                        class="border-coast-line rounded-full border bg-white/95 px-5 py-3 font-semibold shadow-sm"
                        >{{ t('tapToUnlockMap') }}</span
                    >
                </button>
            </div>

            <CoastAction
                secondary
                :href="yandexOrgUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-5 text-sm sm:mt-6 lg:mt-0 lg:justify-self-start"
            >
                {{ t('openInYandexMaps') }}
            </CoastAction>
        </div>
    </section>
</template>
