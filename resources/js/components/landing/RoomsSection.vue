<script setup lang="ts">
import { usePhotoSwipe } from '@/composables/usePhotoSwipe';
import {
    Star,
    BedDouble,
    Layers,
    Maximize2,
    ChevronLeft,
    ChevronRight,
    Percent,
    Users,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CoastAction from '@/components/landing/CoastAction.vue';
import RoomFinder from './RoomFinder.vue';
import RoomComparison from './RoomComparison.vue';
import RoomUnitModal from '@/components/landing/RoomUnitModal.vue';
import { useAmenityTags } from '@/composables/useAmenityTags';
import { useCurrency } from '@/composables/useCurrency';
import { localized, useLocale } from '@/composables/useLocale';
import {
    cellPrice,
    cheapestColumn,
    isDeal,
    percentOffBase,
} from '@/composables/usePricingDisplay';
import type {
    HotelSettings,
    PricingTable,
    Room,
    RoomPhotoCrop,
    RoomUnit,
} from '@/types/landing';

const emit = defineEmits<{ book: [] }>();
const props = defineProps<{
    hotel: HotelSettings;
    rooms: Room[];
    pricing: PricingTable;
    /** A room's slug, when this page was opened through its own `/rooms/{slug}` URL. */
    focusSlug?: string | null;
}>();

const { format } = useCurrency();
const { t, locale } = useLocale();

// Opens directly on the room this URL is about, instead of always the first
// one — the deep link from sitemap.xml would otherwise land on the wrong room.
const initialIndex = props.focusSlug
    ? Math.max(
          props.rooms.findIndex((room) => room.slug === props.focusSlug),
          0,
      )
    : 0;
const activeIndex = ref(initialIndex);
const imageIndex = ref(0);
const activeRoom = computed(() => props.rooms[activeIndex.value]);

// A target-sized, varied gallery for this room type's own card — not just
// its single type-level photo, and not any one specific room's whole
// gallery either. Round-robins one photo at a time across every specific
// numbered room of this type (never a bathroom shot, matched by "bath" in
// the path, e.g. a source file literally named bath.jpg) until it has
// GALLERY_TARGET photos or every room's pool is exhausted. A type with
// several numbered rooms ends up with real variety from each of them; a
// type with only one keeps drawing from that single room until the target
// is met (or it runs out).
const GALLERY_TARGET = 5;

function photosOf(room: Room | RoomUnit) {
    return room.images.map((src, index) => ({
        src,
        crop: room.image_crops?.[index],
    }));
}

function frameStyle(crop?: RoomPhotoCrop | null) {
    const style: Record<string, string> = {};
    for (const mode of ['desktop', 'mobile'] as const) {
        const frame = crop?.[mode];
        if (!frame) continue;
        style[`--${mode}-focus`] = `${frame.x}% ${frame.y}%`;
        style[`--${mode}-zoom`] = String(frame.zoom);
    }
    return style;
}

const showcaseImages = computed(() => {
    const room = activeRoom.value;
    const category = photosOf(room);
    if (room.use_category_photos && category.length) return category;
    const suitable = (photo: { src: string }) =>
        !photo.src.toLowerCase().includes('bath');
    const groups = room.units.map((unit) => photosOf(unit).filter(suitable));
    const pool: typeof category = [];
    for (
        let i = 0;
        pool.length < GALLERY_TARGET &&
        groups.some((group) => group.length > i);
        i++
    ) {
        for (const group of groups) {
            const photo = group[i];
            if (photo && !pool.some((p) => p.src === photo.src))
                pool.push(photo);
            if (pool.length === GALLERY_TARGET) break;
        }
    }
    return pool.length ? pool : category.filter(suitable);
});
const activeRoomName = computed(() =>
    localized(activeRoom.value.name, locale.value),
);
const activeRoomDescription = computed(() =>
    localized(activeRoom.value.description, locale.value),
);
const activeRoomAmenityTags = computed(() =>
    useAmenityTags(activeRoom.value.amenities.tags, t),
);

const unitModalOpen = ref(false);
const comparison = ref<InstanceType<typeof RoomComparison>>();
const initialUnitId = ref<number>();
const favourites = ref<number[]>([]);
const finder = ref<InstanceType<typeof RoomFinder>>();
function chooseRoom(id: number, unitId?: number) {
    activeIndex.value = props.rooms.findIndex((r) => r.id === id);
    initialUnitId.value = unitId;
    if (unitId) unitModalOpen.value = true;
    else document.getElementById('rooms')?.scrollIntoView({ block: 'start' });
}

// The cheapest active month for this room, shown as the card's teaser price.
// Falls back to the plain base price if there is no matching pricing row
// (e.g. a mock room with no seasonal data).
const activeRoomPricingRow = computed(() =>
    props.pricing.rows.find((row) => row.room_id === activeRoom.value.id),
);
const bestColumn = computed(() => {
    const row = activeRoomPricingRow.value;

    return row ? cheapestColumn(row, props.pricing.columns) : undefined;
});
const bestPrice = computed(() => {
    const row = activeRoomPricingRow.value;
    const column = bestColumn.value;

    return row && column
        ? cellPrice(row, column)
        : Number(activeRoom.value.base_price);
});
const bestIsDeal = computed(() => {
    const row = activeRoomPricingRow.value;
    const column = bestColumn.value;

    return Boolean(row && column && isDeal(row, column));
});
const bestPercentOff = computed(() => {
    const row = activeRoomPricingRow.value;
    const column = bestColumn.value;

    return row && column ? percentOffBase(row, column) : 0;
});

// Prices and discounts live only in the Pricing section now, so booking
// always starts there.
const goToPricing = (): void => {
    document.getElementById('pricing')?.scrollIntoView({ behavior: 'smooth' });
};

watch(activeIndex, () => {
    imageIndex.value = 0;
});

const amenityItems = computed(() => {
    const { amenities } = activeRoom.value;

    return [
        {
            icon: Users,
            label: t('capacity'),
            value: t('guestLimit', { n: amenities.capacity }),
        },
        {
            icon: BedDouble,
            label: t('bed'),
            value: localized(amenities.bed_type, locale.value),
        },
        ...(amenities.area_m2
            ? [
                  {
                      icon: Maximize2,
                      label: t('area'),
                      value: String(amenities.area_m2),
                  },
              ]
            : []),
        ...(amenities.floors
            ? [{ icon: Layers, label: t('floors'), value: amenities.floors }]
            : []),
    ];
});

const stepRoom = (direction: 1 | -1): void => {
    const total = props.rooms.length;
    activeIndex.value = (activeIndex.value + direction + total) % total;
};

const stepImage = (direction: 1 | -1): void => {
    const total = showcaseImages.value.length;

    if (total === 0) {
        return;
    }

    imageIndex.value = (imageIndex.value + direction + total) % total;
};
const swipe = usePhotoSwipe(stepImage);
</script>

<template>
    <section
        id="rooms"
        class="landing-screen text-coast-ink flex scroll-mt-14 flex-col justify-center sm:scroll-mt-16"
    >
        <div class="max-w-landing mx-auto w-full px-4 sm:px-6 lg:px-8">
            <div class="py-8 sm:py-12 lg:px-4">
                <div
                    class="mb-5 flex flex-wrap items-center justify-between gap-3"
                >
                    <h2
                        class="font-coastal-heading text-3xl leading-tight font-medium sm:text-5xl"
                    >
                        {{ localized(hotel.section_headings.rooms, locale) }}
                    </h2>
                    <div class="room-tools flex flex-wrap gap-2">
                        <RoomFinder
                            ref="finder"
                            v-model="favourites"
                            :rooms="rooms"
                            :pricing="pricing"
                            @choose="chooseRoom"
                            @compare="
                                (ids, period) =>
                                    comparison?.compare(ids, period)
                            "
                        />
                        <RoomComparison
                            ref="comparison"
                            v-if="rooms.length > 1"
                            :current="activeRoom"
                            :rooms="rooms"
                            :pricing="pricing"
                            @choose="chooseRoom"
                        />
                    </div>
                </div>
                <div
                    class="grid items-start gap-5 sm:gap-8 lg:grid-cols-[1.5fr_1fr] lg:items-center 2xl:items-start"
                >
                    <div v-if="showcaseImages.length" class="min-w-0">
                        <div
                            v-on="swipe"
                            class="photo-surface bg-coast-line relative aspect-video overflow-hidden rounded-xl lg:aspect-auto lg:h-[clamp(19rem,calc(100svh-17rem),min(37rem,42vw))]"
                        >
                            <Transition
                                enter-active-class="transition-opacity duration-300 motion-reduce:transition-none"
                                enter-from-class="opacity-0"
                                leave-active-class="transition-opacity duration-300 motion-reduce:transition-none"
                                leave-to-class="opacity-0"
                            >
                                <img
                                    v-if="showcaseImages[imageIndex]"
                                    :key="`${activeRoom.id}-${imageIndex}`"
                                    :src="showcaseImages[imageIndex].src"
                                    :style="
                                        frameStyle(
                                            showcaseImages[imageIndex].crop,
                                        )
                                    "
                                    :alt="`${activeRoomName} photo ${imageIndex + 1}`"
                                    class="room-frame absolute inset-0 h-full w-full object-cover"
                                    decoding="async"
                                />
                            </Transition>
                            <template v-if="showcaseImages.length > 1">
                                <button
                                    type="button"
                                    class="absolute top-1/2 left-2 -translate-y-1/2 rounded-full border border-white/90 bg-black/20 p-3 text-white backdrop-blur-md hover:bg-black/40 sm:left-4 sm:p-3"
                                    :aria-label="t('previousPhoto')"
                                    @click="stepImage(-1)"
                                >
                                    <ChevronLeft class="size-4 sm:size-5" />
                                </button>
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded-full border border-white/90 bg-black/20 p-3 text-white backdrop-blur-md hover:bg-black/40 sm:right-4 sm:p-3"
                                    :aria-label="t('nextPhoto')"
                                    @click="stepImage(1)"
                                >
                                    <ChevronRight class="size-4 sm:size-5" />
                                </button>
                            </template>
                        </div>
                        <div
                            v-if="showcaseImages.length > 1"
                            class="mt-2 flex [scrollbar-width:none] gap-1.5 overflow-x-auto pb-1 sm:gap-2"
                        >
                            <button
                                v-for="({ src, crop }, index) in showcaseImages"
                                :key="src + index"
                                type="button"
                                class="h-11 w-16 shrink-0 overflow-hidden rounded-md border-2 transition sm:h-14 sm:w-20"
                                :class="
                                    index === imageIndex
                                        ? 'border-coast-blue'
                                        : 'border-transparent opacity-60 hover:opacity-100'
                                "
                                :aria-label="t('showPhoto', { n: index + 1 })"
                                @click="imageIndex = index"
                            >
                                <img
                                    :src="src"
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                                    :style="frameStyle(crop)"
                                    class="room-frame h-full w-full object-cover"
                                />
                            </button>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-col gap-5">
                        <div>
                            <div class="mt-1 flex items-center justify-between">
                                <p
                                    class="text-coast-blue text-xs tracking-widest uppercase sm:text-sm"
                                >
                                    {{
                                        t('roomCounter', {
                                            n: activeIndex + 1,
                                            total: rooms.length,
                                        })
                                    }}
                                </p>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        class="coast-icon size-11"
                                        :aria-pressed="
                                            favourites.includes(activeRoom.id)
                                        "
                                        :aria-label="
                                            t(
                                                favourites.includes(
                                                    activeRoom.id,
                                                )
                                                    ? 'unsaveRoom'
                                                    : 'saveRoom',
                                            )
                                        "
                                        @click="finder?.toggle(activeRoom.id)"
                                    >
                                        <Star
                                            class="size-5 transition-transform motion-safe:active:scale-125"
                                            :fill="
                                                favourites.includes(
                                                    activeRoom.id,
                                                )
                                                    ? 'currentColor'
                                                    : 'none'
                                            "
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        class="coast-icon size-11"
                                        :aria-label="t('previousRoom')"
                                        @click="stepRoom(-1)"
                                    >
                                        <ChevronLeft class="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="coast-icon size-10"
                                        :aria-label="t('nextRoom')"
                                        @click="stepRoom(1)"
                                    >
                                        <ChevronRight class="size-4" />
                                    </button>
                                </div>
                            </div>
                            <h3
                                class="font-coastal-heading mt-2 text-2xl font-medium sm:text-3xl lg:text-3xl"
                            >
                                {{ activeRoomName }}
                            </h3>
                            <!-- Amenity tags: a fixed vocabulary, each one icon + a
                bilingual label, right under the room title. -->
                            <ul
                                v-if="activeRoomAmenityTags.length"
                                class="mt-2 flex flex-wrap gap-1.5"
                            >
                                <li
                                    v-for="item in activeRoomAmenityTags"
                                    :key="item.tag"
                                    :title="item.label"
                                    :aria-label="item.label"
                                    class="bg-coast-mist text-coast-blue flex size-8 items-center justify-center rounded-full sm:size-9"
                                >
                                    <component
                                        :is="item.icon"
                                        class="size-4 sm:size-4.5"
                                    />
                                </li>
                            </ul>

                            <p
                                class="text-coast-muted mt-2 min-h-[2.5rem] text-sm sm:mt-3 sm:min-h-[3rem] sm:text-base"
                            >
                                {{ activeRoomDescription }}
                            </p>
                            <div
                                class="mt-3 flex flex-wrap items-center justify-between gap-3 sm:mt-4 lg:mt-3"
                            >
                                <p
                                    v-if="bestIsDeal"
                                    class="flex flex-wrap items-baseline gap-1.5 text-lg sm:text-xl"
                                >
                                    {{ t('from') }}
                                    <span
                                        class="text-coast-muted text-sm line-through"
                                        >{{
                                            format(
                                                Number(activeRoom.base_price),
                                            )
                                        }}</span
                                    >
                                    <span
                                        class="text-coast-blue font-semibold"
                                        >{{ format(bestPrice) }}</span
                                    >
                                    <span
                                        class="bg-coast-blue inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[10px] font-bold text-white"
                                        :title="
                                            t('percentOff', {
                                                pct: bestPercentOff,
                                            })
                                        "
                                    >
                                        <Percent class="size-2.5" />{{
                                            bestPercentOff
                                        }}
                                    </span>
                                    {{ t('perNight') }}
                                </p>
                                <!--
                        Case A (flat): the cheapest available month is still at or
                        above the base price (a peak-season rate), so no strikethrough
                        or "markup" is shown — just the plain final price.
                    -->
                                <p v-else class="text-lg sm:text-xl">
                                    {{ t('from') }}
                                    <span class="font-semibold">{{
                                        format(bestPrice)
                                    }}</span>
                                    {{ t('perNight') }}
                                </p>
                                <CoastAction
                                    v-if="pricing.columns.length"
                                    class="text-sm"
                                    @click="goToPricing"
                                    >{{
                                        t('viewPricesAvailability')
                                    }}</CoastAction
                                >
                            </div>
                            <!-- Opens the modal below, listing this room type's own
                specific numbered rooms. -->
                            <CoastAction
                                v-if="activeRoom.units.length"
                                secondary
                                class="mt-3 w-full text-sm sm:w-auto"
                                @click="
                                    initialUnitId = undefined;
                                    unitModalOpen = true;
                                "
                                >{{ t('viewAvailableRooms') }}</CoastAction
                            >
                        </div>

                        <div class="border-coast-line border-t pt-4">
                            <p
                                class="text-coast-blue mb-3 text-xs tracking-widest uppercase"
                            >
                                {{ t('roomDetailsHeading') }}
                            </p>
                            <ul class="grid grid-cols-2 gap-3">
                                <li
                                    v-for="item in amenityItems"
                                    :key="item.label"
                                    class="flex items-center gap-2.5 rounded-lg bg-white/65 p-2.5 sm:gap-3 sm:p-3"
                                >
                                    <component
                                        :is="item.icon"
                                        class="text-coast-blue size-5 shrink-0 sm:size-6"
                                    />
                                    <div>
                                        <p
                                            class="text-coast-muted text-[11px] sm:text-xs"
                                        >
                                            {{ item.label }}
                                        </p>
                                        <p class="text-xs sm:text-sm">
                                            {{ item.value }}
                                        </p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <RoomUnitModal
            @book="emit('book')"
            v-model="unitModalOpen"
            :initial-room="activeRoom"
            :initial-unit-id="initialUnitId"
            :rooms="rooms"
        />
    </section>
</template>

<style scoped>
@media (max-width: 40rem) {
    .room-tools {
        width: 100%;
    }
    .room-tools :deep(button.tool),
    .room-tools :deep(.compare-trigger) {
        flex: 1 1 auto;
        justify-content: center;
        padding-inline: 0.7rem;
        font-size: 0.81rem;
    }
}

.room-frame {
    --focus: var(--mobile-focus, 50% 50%);
    --zoom: var(--mobile-zoom, 1);
    object-position: var(--focus);
    transform-origin: var(--focus);
    transform: scale(var(--zoom));
}
@media (min-width: 64rem) {
    .room-frame {
        --focus: var(--desktop-focus, 50% 50%);
        --zoom: var(--desktop-zoom, 1);
    }
}
</style>
