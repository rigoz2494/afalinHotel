<script setup lang="ts">
import { usePhotoSwipe } from '@/composables/usePhotoSwipe';
import { useEventListener } from '@vueuse/core';
import {
    Ban,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import CoastAction from '@/components/landing/CoastAction.vue';
import ClientOnly from '@/components/ClientOnly.vue';
import { useAmenityTags } from '@/composables/useAmenityTags';
import { localized, useLocale } from '@/composables/useLocale';
import { useBookingBasket } from '@/composables/useBookingBasket';
import { useRoomSelection } from '@/composables/useRoomSelection';
import type { Room } from '@/types/landing';

const props = defineProps<{
    initialRoom: Room;
    initialUnitId?: number;
    rooms: Room[];
}>();
const open = defineModel<boolean>({ required: true });
const { t, locale } = useLocale();
const { preferred } = useRoomSelection();
const { items, add } = useBookingBasket();
const emit = defineEmits<{ book: [] }>();
function chooseUnit() {
    const unit = selectedUnit.value;
    if (!unit) return;
    if (!items.value.some((item) => item.roomId === room.value.id)) {
        add(
            room.value.id,
            room.value.name,
            null,
            Number(room.value.base_price),
        );
    }
    preferred.value = { roomId: room.value.id, number: unit.number };
    close();
    emit('book');
}

const roomTypes = computed(() =>
    props.rooms.filter((room) => room.units.length),
);
const selectedRoomId = ref(props.initialRoom.id);
const room = computed(
    () =>
        roomTypes.value.find((type) => type.id === selectedRoomId.value) ??
        props.initialRoom,
);
const selectedUnitId = ref<number | null>(null);
const slideIndex = ref(0);
const videoPlayer = useTemplateRef<HTMLVideoElement>('videoPlayer');
// A deliberate, brief pause before swapping in the new room's photos/tags —
// not real loading (the data is already on the page), but switching units
// instantly would flash the new content in jarringly. The skeleton below
// fills that gap instead of a blank or half-updated frame.
const isLoading = ref(false);
let loadingTimer: ReturnType<typeof setTimeout> | undefined;

const selectedUnit = computed(
    () =>
        room.value.units.find((unit) => unit.id === selectedUnitId.value) ??
        null,
);
const amenityTags = computed(() =>
    selectedUnit.value ? useAmenityTags(selectedUnit.value.amenities, t) : [],
);
const photoCount = computed(() => selectedUnit.value?.images.length ?? 0);
const videoUrl = computed(() => selectedUnit.value?.video_url);
const slideCount = computed(() => photoCount.value + (videoUrl.value ? 1 : 0));
const isVideoSlide = computed(
    () => Boolean(videoUrl.value) && slideIndex.value === photoCount.value,
);

const selectUnit = (id: number | null): void => {
    selectedUnitId.value = id;
    slideIndex.value = 0;

    clearTimeout(loadingTimer);
    isLoading.value = true;
    loadingTimer = setTimeout(() => {
        isLoading.value = false;
    }, 350);
};

const selectRoomType = (id: number): void => {
    selectedRoomId.value = id;
    selectUnit(room.value.units[0]?.id ?? null);
};

// The finder can request a matching unit. Otherwise start with the first room.
watch(open, (isOpen) => {
    if (isOpen) {
        selectRoomType(props.initialRoom.id);
        if (
            props.initialUnitId &&
            room.value.units.some((u) => u.id === props.initialUnitId)
        )
            selectUnit(props.initialUnitId);
    } else {
        clearTimeout(loadingTimer);
        videoPlayer.value?.pause();
    }
});

watch(videoPlayer, (_, previousPlayer) => previousPlayer?.pause(), {
    flush: 'sync',
});

onBeforeUnmount(() => {
    clearTimeout(loadingTimer);
    videoPlayer.value?.pause();
});

const stepSlide = (direction: 1 | -1): void => {
    const total = slideCount.value;

    if (total === 0) {
        return;
    }

    slideIndex.value = (slideIndex.value + direction + total) % total;
};

const close = (): void => {
    open.value = false;
};

useEventListener('keydown', (event: KeyboardEvent) => {
    if (open.value && event.key === 'Escape') {
        close();
    }
});
const swipe = usePhotoSwipe(stepSlide);
</script>

<template>
    <ClientOnly>
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-200 ease-in"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="open"
                    class="fixed inset-0 z-[70] flex items-center justify-center bg-black/10 p-3 backdrop-blur-md sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="t('availableRoomsModalTitle')"
                    @click.self="close"
                >
                    <div
                        class="room-dialog relative isolate max-h-[94dvh] w-full max-w-[108rem] overflow-y-auto rounded-2xl border border-white/80 p-4 shadow-2xl sm:p-7"
                    >
                        <svg
                            aria-hidden="true"
                            class="pointer-events-none absolute top-0 right-0 -z-10 h-16 w-[55%] sm:h-24"
                            viewBox="0 0 640 100"
                            preserveAspectRatio="none"
                        >
                            <path
                                fill="var(--room-tint)"
                                opacity=".55"
                                d="M0 33C140 100 245 12 360 17S543 102 640 47C468 151 383 19 245 57S66 54 0 33Z"
                            />
                            <path
                                fill="none"
                                stroke="white"
                                stroke-width="1.5"
                                d="M0 33C140 100 245 12 360 17S543 102 640 47"
                            />
                        </svg>
                        <button
                            type="button"
                            :aria-label="t('close')"
                            class="room-icon absolute top-4 right-4 rounded-full p-2 transition hover:brightness-95"
                            @click="close"
                        >
                            <X class="size-5" />
                        </button>
                        <h2
                            class="font-coastal-heading pr-10 text-2xl font-semibold sm:text-4xl"
                        >
                            {{ t('availableRoomsModalTitle') }}
                        </h2>

                        <div
                            class="room-columns mt-2 grid gap-1.5 sm:mt-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] sm:gap-3"
                        >
                            <label
                                class="block min-w-0 text-sm font-medium text-[var(--room-accent)]"
                            >
                                {{ t('roomTypeSelectLabel') }}
                                <div class="relative mt-1 sm:mt-2">
                                    <select
                                        :value="room.id"
                                        class="block w-full appearance-none rounded-lg border bg-white/80 px-3 py-2.5 pr-9 text-sm font-normal transition outline-none"
                                        @change="
                                            selectRoomType(
                                                Number(
                                                    (
                                                        $event.target as HTMLSelectElement
                                                    ).value,
                                                ),
                                            )
                                        "
                                    >
                                        <option
                                            v-for="type in roomTypes"
                                            :key="type.id"
                                            :value="type.id"
                                        >
                                            {{ localized(type.name, locale) }}
                                        </option>
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-[var(--room-accent)]"
                                        aria-hidden="true"
                                    />
                                </div>
                            </label>
                            <label
                                class="block text-sm font-medium text-[var(--room-accent)]"
                            >
                                {{ t('roomNumberSelectLabel') }}
                                <div class="relative mt-1 sm:mt-2">
                                    <select
                                        :value="selectedUnitId ?? ''"
                                        class="block w-full appearance-none rounded-lg border bg-white/80 px-3 py-2.5 pr-9 text-sm font-normal transition outline-none"
                                        @change="
                                            selectUnit(
                                                Number(
                                                    (
                                                        $event.target as HTMLSelectElement
                                                    ).value,
                                                ) || null,
                                            )
                                        "
                                    >
                                        <option
                                            v-for="unit in room.units"
                                            :key="unit.id"
                                            :value="unit.id"
                                        >
                                            {{
                                                t('roomNumberOption', {
                                                    number: unit.number,
                                                })
                                            }}
                                        </option>
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-[var(--room-accent)]"
                                        aria-hidden="true"
                                    />
                                </div>
                            </label>
                        </div>

                        <div
                            class="room-columns mt-2 grid gap-2 sm:mt-4 sm:gap-4"
                        >
                            <!-- Wide, luxury-sized photo column. -->
                            <div class="min-w-0">
                                <div
                                    v-if="isLoading"
                                    class="aspect-video w-full animate-pulse rounded-xl bg-[var(--room-tint)]/40 lg:aspect-auto lg:h-full lg:min-h-[clamp(24rem,calc(94dvh-13rem),52rem)]"
                                ></div>
                                <Transition
                                    v-else
                                    enter-active-class="transition duration-300 ease-out"
                                    enter-from-class="opacity-0"
                                >
                                    <div
                                        v-if="selectedUnit"
                                        v-on="swipe"
                                        class="photo-surface relative aspect-video w-full overflow-hidden rounded-xl bg-[var(--room-tint)]/30 lg:aspect-auto lg:h-full lg:min-h-[clamp(24rem,calc(94dvh-13rem),52rem)]"
                                    >
                                        <!--
                                            A room photo is landscape, but a
                                            bathroom shot is often tall and
                                            narrow — forcing it to `object-cover`
                                            inside this fixed-ratio frame crops
                                            off its most important structural
                                            edges. A blurred copy of the same
                                            photo fills the frame behind an
                                            `object-contain` foreground copy
                                            instead, so the whole photo always
                                            stays visible, whatever its shape.
                                        -->
                                        <video
                                            v-if="isVideoSlide"
                                            ref="videoPlayer"
                                            :src="videoUrl ?? undefined"
                                            :aria-label="t('roomVideo')"
                                            class="absolute inset-0 h-full w-full object-contain"
                                            controls
                                            playsinline
                                            preload="metadata"
                                        ></video>
                                        <template v-else-if="photoCount">
                                            <img
                                                :src="
                                                    selectedUnit.images[
                                                        slideIndex
                                                    ]
                                                "
                                                alt=""
                                                aria-hidden="true"
                                                loading="lazy"
                                                decoding="async"
                                                class="absolute inset-0 h-full w-full scale-110 object-cover opacity-40 blur-2xl"
                                            />
                                            <img
                                                :key="
                                                    selectedUnit.images[
                                                        slideIndex
                                                    ]
                                                "
                                                :src="
                                                    selectedUnit.images[
                                                        slideIndex
                                                    ]
                                                "
                                                :alt="
                                                    t('roomNumberOption', {
                                                        number: selectedUnit.number,
                                                    })
                                                "
                                                class="photo-in absolute inset-0 h-full w-full object-contain"
                                                loading="lazy"
                                                decoding="async"
                                            />
                                        </template>
                                        <button
                                            v-if="videoUrl && !isVideoSlide"
                                            type="button"
                                            class="absolute top-3 right-3 rounded-full bg-[#092a44]/80 px-3 py-1.5 text-sm text-white backdrop-blur hover:bg-[#092a44]"
                                            @click="slideIndex = photoCount"
                                        >
                                            {{ t('roomVideo') }}
                                        </button>
                                        <template v-if="slideCount > 1">
                                            <button
                                                type="button"
                                                class="absolute top-1/2 left-3 -translate-y-1/2 rounded-full border border-white/90 bg-black/20 p-2 text-white shadow-sm backdrop-blur-md transition hover:bg-black/40 sm:p-3"
                                                :aria-label="t('previousSlide')"
                                                @click="stepSlide(-1)"
                                            >
                                                <ChevronLeft class="size-5" />
                                            </button>
                                            <button
                                                type="button"
                                                class="absolute top-1/2 right-3 -translate-y-1/2 rounded-full border border-white/90 bg-black/20 p-2 text-white shadow-sm backdrop-blur-md transition hover:bg-black/40 sm:p-3"
                                                :aria-label="t('nextSlide')"
                                                @click="stepSlide(1)"
                                            >
                                                <ChevronRight class="size-5" />
                                            </button>
                                        </template>
                                    </div>
                                </Transition>
                            </div>

                            <aside
                                class="room-info relative isolate flex min-w-0 flex-col overflow-hidden rounded-2xl border border-white p-3 pb-8 sm:p-5 sm:pb-14"
                            >
                                <svg
                                    class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-8 w-full sm:h-12"
                                    aria-hidden="true"
                                    viewBox="0 0 400 48"
                                    preserveAspectRatio="none"
                                >
                                    <path
                                        fill="var(--room-tint)"
                                        opacity=".8"
                                        d="M0 29Q70 0 149 22T298 20T400 10V25Q374 12 310 25T149 24T0 29Z"
                                    />
                                    <path
                                        d="M0 35C107 -23 186 75 295 22Q351 -5 400 6"
                                        fill="none"
                                        stroke="var(--room-accent)"
                                        opacity=".27"
                                    />
                                </svg>
                                <template v-if="selectedUnit">
                                    <h3
                                        class="font-coastal-heading text-2xl font-semibold lg:text-3xl"
                                    >
                                        {{
                                            t('roomNumberOption', {
                                                number: selectedUnit.number,
                                            })
                                        }}
                                    </h3>
                                    <ul
                                        v-if="amenityTags.length"
                                        class="amenities mt-2 grid gap-2 sm:mt-4"
                                        :class="{
                                            many: amenityTags.length > 8,
                                        }"
                                    >
                                        <li
                                            v-for="item in amenityTags"
                                            :key="item.tag"
                                            class="flex items-center gap-2.5 text-sm leading-tight xl:text-base"
                                        >
                                            <span
                                                class="room-icon flex h-8 w-10 shrink-0 items-center justify-center rounded-full"
                                                ><component
                                                    :is="item.icon"
                                                    class="size-[1.15rem]"
                                                    aria-hidden="true"
                                            /></span>
                                            {{ item.label }}
                                        </li>
                                    </ul>
                                    <p
                                        class="balcony mt-2 flex items-center gap-2 border-t pt-1.5 text-sm sm:mt-4 sm:pt-3"
                                    >
                                        <component
                                            :is="
                                                selectedUnit.has_balcony
                                                    ? CheckCircle2
                                                    : Ban
                                            "
                                            class="size-4 shrink-0"
                                            aria-hidden="true"
                                        />
                                        {{
                                            selectedUnit.has_balcony
                                                ? t('hasBalcony')
                                                : t('noBalconyUnit')
                                        }}
                                    </p>
                                    <div class="mt-auto pt-2 sm:pt-5">
                                        <CoastAction
                                            class="font-coastal-heading w-full text-sm sm:text-base lg:text-sm xl:text-lg"
                                            @click="chooseUnit"
                                            >{{ t('chooseRoom') }}</CoastAction
                                        >
                                    </div>
                                </template>
                            </aside>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </ClientOnly>
</template>

<style scoped>
.room-dialog {
    color: var(--room-ink);
    background-color: color-mix(in srgb, var(--room-tint) 11%, white);
}
.room-info {
    background: linear-gradient(
        145deg,
        color-mix(in srgb, var(--room-tint) 33%, white),
        color-mix(in srgb, var(--room-tint) 16%, white)
    );
}
.room-icon {
    color: var(--room-accent);
    background-color: color-mix(in srgb, var(--room-tint) 54%, white);
}
.room-dialog select,
.balcony {
    color: var(--room-ink);
    border-color: color-mix(in srgb, var(--room-accent) 28%, white);
}
.room-dialog select:hover,
.room-dialog select:focus {
    border-color: var(--room-accent);
}
.room-dialog select:focus-visible {
    box-shadow: 0 0 0 3px var(--room-tint);
}
@media (min-width: 64rem) {
    .room-columns {
        grid-template-columns: minmax(0, 1fr) clamp(18rem, 31%, 29rem);
        column-gap: 1.25rem;
    }
}
@media (max-width: 63.99rem), (max-height: 885px) {
    .amenities.many {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.5rem;
    }
    .amenities.many li {
        font-size: 0.875rem;
        gap: 0.45rem;
        overflow-wrap: anywhere;
    }
    .amenities.many .room-icon {
        width: 1.65rem;
        height: 1.65rem;
    }
}
@media (max-width: 399px),
    (min-width: 64rem) and (max-width: 76rem) and (max-height: 885px) {
    .amenities.many li {
        font-size: 0.8rem;
    }
    .amenities.many .room-icon {
        width: 1.25rem;
        background: none;
    }
}
@media (min-width: 64rem) and (min-height: 886px) and (max-height: 1060px) {
    .amenities.many {
        gap: 0.35rem;
    }
    .amenities.many .room-icon {
        height: 1.55rem;
        width: 2.1rem;
    }
    .amenities.many li {
        font-size: 0.9375rem;
    }
}
@media (max-width: 39.99rem) {
    .amenities.many {
        row-gap: 0.3rem;
    }
    .room-dialog select {
        padding-block: 0.45rem;
    }
}
</style>
