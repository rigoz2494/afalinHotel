<script setup lang="ts">
import CoastAction from './CoastAction.vue';
import { Gift, Waves, CarFront, Sun, Wifi } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { localized, useLocale } from '@/composables/useLocale';
import type { HotelSettings } from '@/types/landing';

const props = defineProps<{ hotel: HotelSettings; hasRooms: boolean }>();
defineEmits<{ viewRooms: [] }>();
const { t, locale } = useLocale();

const highlights = computed(() => {
    const settings = props.hotel.highlights;
    return [
        {
            icon: Sun,
            label: settings?.distance
                ? t('seaDistance', { n: settings.distance })
                : t('bySea'),
        },
        ...(settings?.pool ? [{ icon: Waves, label: t('poolHighlight') }] : []),
        ...(settings?.parking ? [{ icon: CarFront, label: t('parking') }] : []),
        ...(settings?.wifi ? [{ icon: Wifi, label: t('wifi') }] : []),
    ];
});
const promoBanner = computed(() =>
    props.hotel.promo_banner?.[locale.value]?.trim(),
);
const activeSlide = ref(0);
function cropStyle(index: number) {
    const style: Record<string, string> = {};
    for (const mode of ['desktop', 'tablet', 'mobile'] as const) {
        const crop = props.hotel.hero_crops?.[index]?.[mode];
        if (crop) {
            style[`--${mode}-focus`] = `${crop.x}% ${crop.y}%`;
            style[`--${mode}-zoom`] = String(crop.zoom);
        }
    }
    return style;
}
let timer: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    if (props.hotel.hero_images.length > 1) {
        timer = setInterval(() => {
            activeSlide.value =
                (activeSlide.value + 1) % props.hotel.hero_images.length;
        }, 5000);
    }
});

onBeforeUnmount(() => {
    if (timer) {
        clearInterval(timer);
    }
});
</script>

<template>
    <section id="hero" class="bg-coast-paper text-coast-ink pt-14 sm:pt-16">
        <div
            class="mx-auto max-w-[clamp(96rem,76vw,122rem)] px-4 pb-6 sm:px-6 sm:pb-8 lg:px-8"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3 py-6 sm:py-8 lg:px-4"
            >
                <h1
                    class="font-coastal-heading text-[clamp(2.25rem,4.4vw,4.25rem)] leading-[1.08] font-medium tracking-tight"
                >
                    {{
                        localized(hotel.tagline, locale) ||
                        localized(hotel.hotel_name, locale)
                    }}
                </h1>
                <CoastAction
                    v-if="hasRooms"
                    href="#rooms"
                    class="text-sm sm:text-base"
                    @click.prevent="$emit('viewRooms')"
                >
                    {{ t('viewRooms') }}
                </CoastAction>
            </div>
            <div
                v-if="hotel.hero_images.length"
                class="bg-coast-mist relative aspect-[16/10] overflow-hidden rounded-xl sm:aspect-[12/5] lg:aspect-[16/5]"
            >
                <img
                    v-for="(src, index) in hotel.hero_images"
                    :key="src"
                    :src="src"
                    alt=""
                    :loading="index === 0 ? 'eager' : 'lazy'"
                    decoding="async"
                    :style="cropStyle(index)"
                    class="panorama absolute inset-0 h-full w-full object-cover transition-opacity duration-1000 motion-reduce:transition-none"
                    :class="index === activeSlide ? 'opacity-100' : 'opacity-0'"
                />
            </div>
            <ul
                class="mt-4 flex flex-wrap justify-center gap-x-4 gap-y-2 text-xs font-semibold sm:gap-x-10 sm:text-base"
            >
                <li
                    v-for="item in highlights"
                    :key="item.label"
                    class="flex items-center gap-1.5 sm:gap-3"
                >
                    <component
                        :is="item.icon"
                        aria-hidden="true"
                        class="text-coast-blue size-4 sm:size-5"
                    />{{ item.label }}
                </li>
            </ul>
            <p
                v-if="promoBanner"
                class="text-coast-muted mt-3 flex items-start justify-center gap-2 text-sm lg:px-4"
            >
                <Gift
                    class="text-coast-blue mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />
                {{ promoBanner }}
            </p>
        </div>
    </section>
</template>

<style scoped>
.panorama {
    --focus: var(--mobile-focus, 50% 50%);
    --zoom: var(--mobile-zoom, 1);
    object-position: var(--focus);
    transform-origin: var(--focus);
    transform: scale(var(--zoom));
}
@media (min-width: 40rem) {
    .panorama {
        --focus: var(--tablet-focus, 50% 50%);
        --zoom: var(--tablet-zoom, 1);
    }
}
@media (min-width: 64rem) {
    .panorama {
        --focus: var(--desktop-focus, 50% 32%);
        --zoom: var(--desktop-zoom, 1);
    }
}
</style>
