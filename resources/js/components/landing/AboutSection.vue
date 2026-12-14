<script setup lang="ts">
import { Waves, Sun, Trees, Images } from '@lucide/vue';
import { computed, ref } from 'vue';
import GalleryLightbox from '@/components/landing/GalleryLightbox.vue';
import { localized, useLocale } from '@/composables/useLocale';
import type { GalleryCrop, GalleryImage, HotelSettings } from '@/types/landing';

const props = defineProps<{ hotel: HotelSettings; images: GalleryImage[] }>();
const { t, locale } = useLocale();

const album = ref<'allAlbums' | 'pool' | 'grounds' | 'beach'>('allAlbums');
const albums = [
    { id: 'allAlbums', icon: Images },
    { id: 'pool', icon: Waves },
    { id: 'grounds', icon: Trees },
    { id: 'beach', icon: Sun },
] as const;
const photos = computed<GalleryImage[]>(() => {
    const src = props.hotel.hero_images.find((url) =>
        url.includes('/01-hotel-and-seafront-'),
    );
    if (
        !src ||
        !props.images.length ||
        props.images.some((img) => img.src === src)
    )
        return props.images;
    return [
        ...props.images,
        {
            src,
            category: 'beach',
            alt: { ru: t('seafrontView'), en: t('seafrontView') },
            tall: false,
        },
    ];
});
const visibleAlbums = computed(() =>
    albums.filter(
        (a) =>
            a.id === 'allAlbums' ||
            photos.value.some((p) => p.category === a.id),
    ),
);
const displayImages = computed(() =>
    photos.value
        .filter(
            (p) => album.value === 'allAlbums' || p.category === album.value,
        )
        .map((image) => ({
            src: image.src,
            desktop: image.crops?.desktop,
            mobile: image.crops?.mobile ?? image.crops?.desktop,
            alt: caption(image),
        })),
);

function caption(image: GalleryImage) {
    const label = localized(image.alt, locale.value);
    if (
        label &&
        !/^(dsc |basseyn |afalina feodosia|00 afalina facade)/i.test(label)
    )
        return label;
    return image.category && image.category !== 'general'
        ? t(image.category)
        : localized(props.hotel.hotel_name, locale.value);
}

function photoStyle(frame?: GalleryCrop, mobile = false) {
    const focus = frame ? `${frame.x}% ${frame.y}%` : '50% 50%';
    return {
        aspectRatio: mobile ? '4 / 5' : String(frame?.ratio ?? 'auto'),
        objectPosition: focus,
        transformOrigin: focus,
        transform: frame ? `scale(${frame.zoom})` : undefined,
    };
}

const lightboxIndex = ref<number | null>(null);

// The three marketing badges (e.g. "20+ Years") — label and value are both
// bilingual, set from Site Settings, not hardcoded on the page.
const stats = computed(() =>
    (['years', 'rooms', 'guests'] as const)
        .map((key) => ({
            key,
            label: localized(props.hotel.about_stats[key].label, locale.value),
            value: localized(props.hotel.about_stats[key].value, locale.value),
        }))
        .filter((stat) => stat.value),
);

// A blank line in the admin's free-text story field starts a new <p> on
// the page, the same way the old hardcoded two-paragraph bio read.
const storyParagraphs = computed(() =>
    localized(props.hotel.about_story, locale.value)
        .split(/\n\s*\n/)
        .map((paragraph) => paragraph.trim())
        .filter(Boolean),
);
</script>

<template>
    <section
        id="about"
        class="landing-screen text-coast-ink max-w-landing relative mx-auto grid scroll-mt-14 gap-6 px-4 py-10 sm:scroll-mt-16 sm:gap-8 sm:px-6 sm:py-14 lg:grid-cols-5 lg:items-center lg:px-12 2xl:grid-cols-[minmax(20rem,35rem)_minmax(0,1fr)]"
    >
        <div
            class="relative z-10 flex flex-col justify-center lg:col-span-2 2xl:col-span-1"
        >
            <p class="text-coast-blue text-sm tracking-widest uppercase">
                {{ t('navAbout') }}
            </p>
            <h2
                class="font-coastal-heading mt-3 text-3xl leading-tight font-medium sm:text-4xl md:text-5xl"
            >
                {{ localized(hotel.section_headings.about, locale) }}
            </h2>
            <p
                v-for="(paragraph, index) in storyParagraphs"
                :key="index"
                class="text-coast-muted text-sm sm:text-base"
                :class="index === 0 ? 'mt-4 sm:mt-5' : 'mt-3 sm:mt-4'"
            >
                {{ paragraph }}
            </p>
            <dl
                v-if="stats.length"
                class="mt-6 grid grid-cols-3 gap-3 text-center sm:mt-8 sm:gap-4"
            >
                <div
                    v-for="stat in stats"
                    :key="stat.key"
                    class="border-coast-line rounded-xl border bg-white p-3 sm:p-4"
                >
                    <dt class="text-coast-muted text-xs">{{ stat.label }}</dt>
                    <dd
                        class="text-coast-blue text-xl font-semibold sm:text-2xl"
                    >
                        {{ stat.value }}
                    </dd>
                </div>
            </dl>
        </div>

        <div
            v-if="photos.length"
            class="relative z-10 min-w-0 lg:col-span-3 2xl:col-span-1"
        >
            <div
                v-if="visibleAlbums.length > 1"
                role="group"
                :aria-label="t('allAlbums')"
                class="mb-5 flex flex-wrap gap-2"
            >
                <button
                    v-for="group in visibleAlbums"
                    :key="group.id"
                    type="button"
                    class="album border-coast-line hover:border-coast-blue flex min-h-10 items-center gap-2 rounded-full border bg-white/80 px-3 text-sm font-medium sm:px-4"
                    :aria-pressed="album === group.id"
                    @click="album = group.id"
                >
                    <component
                        :is="group.icon"
                        class="text-coast-blue size-4"
                        aria-hidden="true"
                    />{{ t(group.id) }}
                </button>
            </div>
            <!--
            Below `lg`: a horizontal touch-swipe carousel, one photo mostly
            filling the viewport with a peek of the next — multi-column CSS
            masonry fills top-to-bottom per column, not in visual swipe
            order, which made scrolling past the first few photos feel like
            the layout was jumping around under the user's finger.
        -->
            <div
                :key="album"
                class="relative z-10 -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 sm:-mx-6 sm:px-6 lg:hidden"
            >
                <button
                    v-for="(image, index) in displayImages"
                    :key="image.src"
                    type="button"
                    class="group block w-[78%] flex-none shrink-0 cursor-zoom-in snap-center overflow-hidden rounded-xl sm:w-[55%]"
                    :aria-label="t('openPhoto', { alt: image.alt })"
                    @click="lightboxIndex = index"
                >
                    <img
                        :src="image.src"
                        :alt="image.alt"
                        loading="lazy"
                        decoding="async"
                        :style="photoStyle(image.mobile, true)"
                        class="block h-auto w-full object-cover"
                    />
                </button>
            </div>

            <div
                :key="'mosaic-' + album"
                class="hidden gap-4 lg:block"
                :class="
                    displayImages.length === 1
                        ? 'columns-1'
                        : displayImages.length <= 4
                          ? 'columns-2'
                          : 'columns-3 2xl:columns-4'
                "
            >
                <button
                    v-for="(image, index) in displayImages"
                    :key="image.src"
                    type="button"
                    class="group mb-4 block w-full cursor-zoom-in break-inside-avoid overflow-hidden rounded-xl"
                    :aria-label="t('openPhoto', { alt: image.alt })"
                    @click="lightboxIndex = index"
                >
                    <img
                        :src="image.src"
                        :alt="image.alt"
                        loading="lazy"
                        decoding="async"
                        :style="photoStyle(image.desktop)"
                        class="block h-auto w-full object-cover"
                    />
                </button>
            </div>
        </div>
        <GalleryLightbox v-model="lightboxIndex" :images="displayImages" />
    </section>
</template>

<style scoped>
.album[aria-pressed='true'] {
    color: var(--room-ink);
    background: color-mix(in srgb, var(--room-tint) 62%, white);
    border-color: color-mix(in srgb, var(--room-accent) 42%, white);
}
@media (prefers-reduced-motion: no-preference) {
    button img {
        animation: appear 0.38s ease-out;
        transition: scale 0.4s;
    }
    button:hover img {
        scale: 1.035;
    }
    @keyframes appear {
        from {
            opacity: 0.5;
        }
        to {
            opacity: 1;
        }
    }
}
</style>
