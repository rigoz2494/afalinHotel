<script setup lang="ts">
import CoastAction from './CoastAction.vue';
import { useEventListener } from '@vueuse/core';
import { ChevronDown, Sparkles, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import ClientOnly from '@/components/ClientOnly.vue';
import RoomRate from '@/components/landing/RoomRate.vue';
import { useCurrency } from '@/composables/useCurrency';
import { localized, useLocale } from '@/composables/useLocale';
import { isDeal } from '@/composables/usePricingDisplay';
import type {
    AdditionalService,
    HotelSettings,
    PricingTable,
} from '@/types/landing';

const props = defineProps<{
    hotel: HotelSettings;
    pricing: PricingTable;
    additionalServices: AdditionalService[];
}>();

const hoverColumn = ref<number | null>(null);
const focusColumn = ref<number | null>(null);
const litColumn = computed(() => hoverColumn.value ?? focusColumn.value);
const { format } = useCurrency();
const { t, locale } = useLocale();

const servicesOpen = ref(false);

// Mobile/tablet (below lg) show one season at a time, picked here, instead
// of every column squeezed into the same cramped row — `selectedColumn`
// falls back to the first season whenever nothing's been picked yet.
const selectedPeriodId = ref<number | null>(null);
const selectedColumn = computed(
    () =>
        props.pricing.columns.find(
            (column) => column.id === selectedPeriodId.value,
        ) ?? props.pricing.columns[0],
);

useEventListener('keydown', (event: KeyboardEvent) => {
    if (servicesOpen.value && event.key === 'Escape') {
        servicesOpen.value = false;
    }
});
</script>

<template>
    <section
        id="pricing"
        class="landing-screen text-coast-ink relative flex scroll-mt-14 items-center justify-center px-4 py-10 sm:scroll-mt-16 sm:px-6 sm:py-14 lg:px-12"
    >
        <div
            class="max-w-landing relative mx-auto flex w-full min-w-0 flex-col gap-4 sm:gap-6"
        >
            <div>
                <Sparkles class="text-coast-blue size-5 sm:size-7 lg:size-6" />
                <h2
                    class="font-coastal-heading mt-1.5 text-xl leading-tight font-medium sm:mt-3 sm:text-3xl md:text-5xl lg:mt-1 lg:text-3xl"
                >
                    {{ localized(hotel.section_headings.pricing, locale) }}
                </h2>
                <p
                    class="text-coast-muted mt-1 text-xs sm:mt-3 sm:text-base lg:mt-1 lg:text-sm"
                >
                    {{ t('pricingIntro') }}
                </p>
            </div>

            <div class="min-w-0">
                <!--
                    Mobile/tablet (below lg): no horizontal multi-column
                    table at all — a single period picked here, and one
                    compact card per room type below, each with exactly
                    that period's price. Forcing every season and every
                    room into one cramped grid is what made this unreadable
                    on a phone; one season at a time, one card per room,
                    is the fix.
                -->
                <div v-if="selectedColumn" class="lg:hidden">
                    <label
                        class="text-coast-blue block text-xs tracking-widest uppercase"
                    >
                        {{ t('selectPeriodLabel') }}
                        <div class="relative mt-1.5">
                            <select
                                :value="selectedColumn?.id ?? ''"
                                class="coast-light-select border-coast-line text-coast-ink hover:border-coast-blue/50 focus:border-coast-blue block w-full appearance-none rounded-lg border bg-white px-3 py-2 pr-9 text-sm font-normal tracking-normal normal-case transition outline-none"
                                @change="
                                    selectedPeriodId =
                                        Number(
                                            ($event.target as HTMLSelectElement)
                                                .value,
                                        ) || null
                                "
                            >
                                <option
                                    v-for="column in pricing.columns"
                                    :key="column.id"
                                    :value="column.id"
                                >
                                    {{ column.label }}
                                </option>
                            </select>
                            <ChevronDown
                                class="text-coast-blue pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2"
                                aria-hidden="true"
                            />
                        </div>
                    </label>

                    <ul class="mt-3 space-y-2">
                        <li
                            v-for="row in pricing.rows"
                            :key="row.room_id"
                            class="border-coast-line rounded-xl border bg-white p-3"
                        >
                            <p class="text-sm font-semibold">
                                {{ localized(row.room_name, locale) }}
                            </p>

                            <div class="mt-2">
                                <RoomRate :row="row" :column="selectedColumn" />
                            </div>
                        </li>
                    </ul>
                </div>

                <div
                    class="border-coast-line hidden overflow-x-auto rounded-2xl border bg-white shadow-sm lg:block"
                >
                    <table
                        @mouseleave="hoverColumn = null"
                        class="w-full table-fixed text-center"
                        :style="{
                            minWidth: 18 + pricing.columns.length * 9 + 'rem',
                        }"
                    >
                        <thead class="bg-coast-mist/80 text-coast-blue text-sm">
                            <tr class="border-coast-line border-b">
                                <th
                                    scope="col"
                                    @mouseenter="hoverColumn = null"
                                    class="w-[31%] px-5 py-3 text-left font-semibold"
                                >
                                    {{ t('roomColumn') }}
                                </th>
                                <th
                                    scope="col"
                                    v-for="column in pricing.columns"
                                    @mouseenter="hoverColumn = column.id"
                                    :class="{
                                        'lit-col': litColumn === column.id,
                                    }"
                                    :key="column.id"
                                    class="border-coast-line/65 border-l px-2 py-3 font-semibold wrap-anywhere tabular-nums"
                                >
                                    {{ column.label }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-coast-line divide-y">
                            <tr
                                v-for="row in pricing.rows"
                                :key="row.room_id"
                                class="rate-row transition"
                                :class="{
                                    'has-offer': pricing.columns.some((c) =>
                                        isDeal(row, c),
                                    ),
                                }"
                            >
                                <th
                                    scope="row"
                                    @mouseenter="hoverColumn = null"
                                    class="px-5 py-3 text-left align-middle text-sm leading-snug font-medium wrap-anywhere xl:text-base"
                                >
                                    {{ localized(row.room_name, locale) }}
                                </th>
                                <td
                                    @mouseenter="hoverColumn = column.id"
                                    @focusin="focusColumn = column.id"
                                    @focusout="focusColumn = null"
                                    :class="{
                                        'lit-col': litColumn === column.id,
                                    }"
                                    v-for="column in pricing.columns"
                                    :key="column.id"
                                    class="border-coast-line/65 border-l px-2 py-2.5 align-middle"
                                >
                                    <RoomRate :row="row" :column="column" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Below lg: still a button opening the drawer (not much
                room to spare on a phone/tablet). At lg and up: there's no
                need to hide this behind a click at all, so the same list
                shows inline instead - it also gives the section real
                content to fill out that space with, rather than a mostly
                empty screen below the table on a wide monitor. -->
                <div
                    v-if="additionalServices.length"
                    class="mt-3 hidden lg:block"
                >
                    <h3
                        class="text-coast-blue text-xs font-semibold tracking-widest uppercase"
                    >
                        {{ t('additionalServicesTitle') }}
                    </h3>
                    <ul
                        class="divide-coast-line border-coast-line mt-2 divide-y rounded-xl border bg-white"
                    >
                        <li
                            v-for="service in additionalServices"
                            :key="service.id"
                            class="flex items-center justify-between gap-4 px-4 py-2 text-sm"
                        >
                            <span class="text-coast-ink">{{
                                localized(service.name, locale)
                            }}</span>
                            <span
                                class="text-coast-blue font-semibold whitespace-nowrap tabular-nums"
                                >{{ format(service.price) }}</span
                            >
                        </li>
                    </ul>
                </div>

                <!-- Directly beneath the grid/cards, centered — a sibling
                inside this same scrollable area rather than a separate flex
                item of the outer column, so its position tracks the
                table/cards' own height instead of always sitting pinned to
                the section's bottom edge regardless of how tall they are. -->
                <div class="mt-3 flex justify-center lg:hidden">
                    <CoastAction
                        secondary
                        type="button"
                        class="text-sm"
                        @click="servicesOpen = true"
                    >
                        <Sparkles class="size-3.5 sm:size-4" />
                        {{ t('additionalServicesButton') }}
                    </CoastAction>
                </div>
            </div>
        </div>

        <ClientOnly>
            <Teleport to="body">
                <!-- A uniform, full-viewport dim — a separate element from
                the drawer panel below, not a flex wrapper around it, so the
                dimming never reads as a floating box with empty space
                around it. -->
                <Transition
                    enter-active-class="transition-opacity duration-500 ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition-opacity duration-500 ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="servicesOpen"
                        class="coast-veil fixed inset-0 z-[70]"
                        @click="servicesOpen = false"
                    ></div>
                </Transition>

                <!-- The drawer itself: full height, flush to the right
                edge — a true slide-over, not a card floating near the
                edge — gliding in with a soft fade and scale so it carries
                some visual weight instead of just snapping into place. -->
                <Transition
                    enter-active-class="transition-all duration-500 ease-in-out"
                    enter-from-class="translate-x-full scale-95 opacity-0"
                    leave-active-class="transition-all duration-500 ease-in-out"
                    leave-to-class="translate-x-full scale-95 opacity-0"
                >
                    <div
                        v-if="servicesOpen"
                        class="coast-panel fixed inset-y-0 right-0 z-[71] flex h-full w-full max-w-md flex-col overflow-y-auto p-6 sm:p-8"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="t('additionalServicesTitle')"
                    >
                        <button
                            type="button"
                            :aria-label="t('closeAdditionalServices')"
                            class="coast-icon absolute top-4 right-4 size-10"
                            @click="servicesOpen = false"
                        >
                            <X class="size-5" />
                        </button>
                        <h3
                            class="font-coastal-heading pr-10 text-xl font-semibold sm:text-2xl"
                        >
                            {{ t('additionalServicesTitle') }}
                        </h3>
                        <p class="text-coast-muted mt-2 text-sm">
                            {{ t('additionalServicesIntro') }}
                        </p>

                        <ul class="divide-coast-line mt-5 divide-y">
                            <li
                                v-for="service in additionalServices"
                                :key="service.id"
                                class="flex items-center justify-between gap-4 py-3"
                            >
                                <span class="text-coast-ink text-sm">
                                    {{ localized(service.name, locale) }}
                                </span>
                                <span
                                    class="text-coast-blue shrink-0 text-sm font-semibold tabular-nums"
                                >
                                    {{ format(service.price) }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </Transition>
            </Teleport>
        </ClientOnly>
    </section>
</template>

<style scoped>
.rate-row:hover,
table:not(:hover) .rate-row:focus-within,
.lit-col {
    background-color: color-mix(in srgb, var(--room-tint) 27%, transparent);
}
.rate-row:hover th,
table:not(:hover) .rate-row:focus-within th,
thead .lit-col {
    color: var(--room-accent);
    font-weight: 700;
}
.rate-row td:hover,
table:not(:hover) .rate-row td:focus-within {
    background-color: color-mix(in srgb, var(--room-tint) 45%, transparent);
    box-shadow: inset 0 0 0 1px var(--room-accent);
    border-radius: 0.7rem;
}
</style>
