<script setup lang="ts">
import { Star, SlidersHorizontal, X, ChevronRight } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import { useEventListener } from '@vueuse/core';
import { localized, useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { cellPrice, isPriceOverride } from '@/composables/usePricingDisplay';
import type { Room, PricingTable } from '@/types/landing';
import CoastAction from './CoastAction.vue';

const props = defineProps<{ rooms: Room[]; pricing: PricingTable }>();
const emit = defineEmits<{
    choose: [number, number?];
    compare: [number[], number?];
}>();
const favourites = defineModel<number[]>({ required: true });
const { t, locale } = useLocale();
const { convert, format, selected } = useCurrency();
const key = 'afalina.room-favourites.v1';
const temporary = ref(false);
function read() {
    try {
        const ids: unknown = JSON.parse(localStorage.getItem(key) ?? '[]');
        favourites.value = props.rooms
            .filter((r) => Array.isArray(ids) && ids.includes(r.id))
            .map((r) => r.id);
    } catch {
        temporary.value = true;
    }
}
onMounted(read);
useEventListener('storage', (e) => {
    if (e.key === key || !e.key) read();
});
function toggle(id: number) {
    const next = favourites.value.includes(id)
        ? favourites.value.filter((n) => n !== id)
        : [...favourites.value, id];
    favourites.value = next;
    try {
        localStorage.setItem(key, JSON.stringify(next));
        temporary.value = false;
    } catch {
        temporary.value = true;
    }
}
defineExpose({ toggle });
const dialog = ref<HTMLDialogElement>();
const saved = ref(false);
const guests = ref(1);
const bed = ref('');
const balcony = ref(false);
const hasBalcony = computed(() =>
    props.rooms.some((room) => room.units.some((unit) => unit.has_balcony)),
);
const budget = ref<number | string>('');
const period = ref(props.pricing.columns[0]?.id);
const maxGuests = computed(() =>
    Math.max(1, ...props.rooms.map((r) => r.amenities.capacity)),
);
watch(
    () => selected.value.code,
    () => (budget.value = ''),
);
function reset() {
    guests.value = 1;
    bed.value = '';
    balcony.value = false;
    budget.value = '';
}
function show(list: boolean) {
    saved.value = list;
    dialog.value?.showModal();
    dialog.value?.scrollTo(0, 0);
}
const results = computed(() => {
    const col = props.pricing.columns.find((c) => c.id === period.value);
    return props.rooms
        .flatMap((room) => {
            const row = props.pricing.rows.find((r) => r.room_id === room.id);
            const price = !col
                ? Number(room.base_price)
                : !row || isPriceOverride(row, col)
                  ? null
                  : cellPrice(row, col);
            const unit = room.units.find(
                (u) =>
                    (!balcony.value || u.has_balcony) &&
                    (!bed.value || u.amenities.includes(bed.value)),
            );
            if (saved.value) {
                if (!favourites.value.includes(room.id)) return [];
            } else {
                if (
                    room.amenities.capacity < guests.value ||
                    (balcony.value && !unit)
                )
                    return [];
                if (
                    bed.value &&
                    !unit &&
                    (room.units.length ||
                        !room.amenities.tags.includes(bed.value))
                )
                    return [];
                if (
                    Number(budget.value) > 0 &&
                    (price === null || convert(price) > Number(budget.value))
                )
                    return [];
            }
            const match =
                !saved.value && (balcony.value || bed.value) ? unit : undefined;
            return [
                {
                    room,
                    match,
                    price,
                    label:
                        price === null
                            ? col && row
                                ? row.prices[col.id]
                                : '—'
                            : format(price),
                    image:
                        match?.images[0] ??
                        room.images[0] ??
                        room.units[0]?.images[0],
                },
            ];
        })
        .sort((a, b) => (a.price ?? Infinity) - (b.price ?? Infinity));
});
function compare() {
    dialog.value?.close();
    emit(
        'compare',
        results.value.map((x) => x.room.id),
        period.value,
    );
}
</script>
<template>
    <button type="button" class="tool" @click="show(false)">
        <SlidersHorizontal class="size-4" />{{ t('roomFinder') }}
    </button>
    <button type="button" class="tool" @click="show(true)">
        <Star
            :fill="favourites.length ? 'currentColor' : 'none'"
            class="size-4"
        />{{ t('savedRooms') }} · {{ favourites.length }}
    </button>
    <dialog
        ref="dialog"
        class="coast-panel m-auto max-h-[90dvh] w-[min(94vw,42rem)] max-w-none overflow-auto overscroll-contain rounded-3xl p-4 sm:p-7"
        aria-labelledby="finder-title"
    >
        <div class="mb-4 flex items-center justify-between gap-2">
            <h2
                id="finder-title"
                class="font-coastal-heading text-2xl sm:text-4xl"
            >
                {{ t(saved ? 'savedRooms' : 'roomFinder') }}
            </h2>
            <button
                class="coast-icon size-11 shrink-0"
                type="button"
                :aria-label="t('close')"
                @click="dialog?.close()"
            >
                <X class="size-5" />
            </button>
        </div>
        <p class="text-coast-muted mb-4 text-sm">
            {{ t(saved ? 'savedHint' : 'findHint') }}
        </p>
        <p v-if="temporary" role="status">{{ t('savedTemporary') }}</p>
        <div class="grid gap-3 text-sm sm:grid-cols-2">
            <label
                v-if="pricing.columns.length && (!saved || favourites.length)"
                :class="{ 'sm:col-span-2': saved }"
                >{{ t('selectPeriodLabel')
                }}<select v-model="period" class="coast-field">
                    <option
                        v-for="col in pricing.columns"
                        :key="col.id"
                        :value="col.id"
                    >
                        {{ col.label }}
                    </option>
                </select></label
            >
            <template v-if="!saved">
                <label
                    >{{ t('findGuests')
                    }}<select v-model="guests" class="coast-field">
                        <option v-for="n in maxGuests" :key="n" :value="n">
                            {{ n }}
                        </option>
                    </select></label
                >
                <label
                    >{{ t('bed')
                    }}<select v-model="bed" class="coast-field">
                        <option value="">{{ t('findAny') }}</option>
                        <option value="double_bed">
                            {{ t('amenityDoubleBed') }}
                        </option>
                        <option value="twin_beds">
                            {{ t('amenityTwinBeds') }}
                        </option>
                    </select></label
                >
                <label
                    >{{ t('findBudget') }} · {{ selected.symbol
                    }}<input
                        v-model.number="budget"
                        class="coast-field"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        :placeholder="t('findAny')"
                /></label>
                <div class="flex items-center justify-between sm:col-span-2">
                    <label
                        v-if="hasBalcony"
                        class="flex min-h-11 items-center gap-2"
                        ><input
                            v-model="balcony"
                            type="checkbox"
                            class="size-5 accent-[var(--room-accent)]"
                        />{{ t('findBalcony') }}</label
                    >
                    <button
                        type="button"
                        class="text-coast-blue ml-auto min-h-11 underline underline-offset-4"
                        @click="reset"
                    >
                        {{ t('findReset') }}
                    </button>
                </div>
            </template>
        </div>
        <p v-if="!saved" class="my-2 text-sm" role="status">
            {{
                results.length
                    ? t('findCount', { n: results.length })
                    : t('findNone')
            }}
        </p>
        <div
            v-for="{ room, match, label, image } in results"
            :key="room.id"
            class="border-coast-line mt-2 flex items-center gap-1 rounded-2xl border bg-white/70 p-2 sm:gap-3"
        >
            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-3 text-left"
                @click="
                    dialog?.close();
                    emit('choose', room.id, match?.id);
                "
            >
                <img
                    v-if="image"
                    :src="image"
                    alt=""
                    class="hidden size-20 shrink-0 rounded-xl object-cover sm:block"
                />
                <span class="flex-1 text-sm"
                    ><strong>{{ localized(room.name, locale) }}</strong>
                    <span class="text-coast-muted mt-1 block text-xs"
                        >{{ t('guestLimit', { n: room.amenities.capacity }) }}
                        <template v-if="match"
                            >·
                            {{
                                t('roomNumberOption', { number: match.number })
                            }}</template
                        ></span
                    >
                    <span class="text-coast-blue block font-semibold"
                        >{{ t('nightlyRate') }} · {{ label }}</span
                    ></span
                ><ChevronRight class="size-4 shrink-0" />
            </button>
            <button
                type="button"
                class="coast-icon size-11 shrink-0"
                :aria-pressed="favourites.includes(room.id)"
                :aria-label="
                    t(favourites.includes(room.id) ? 'unsaveRoom' : 'saveRoom')
                "
                @click="toggle(room.id)"
            >
                <Star
                    class="size-5"
                    :fill="
                        favourites.includes(room.id) ? 'currentColor' : 'none'
                    "
                />
            </button>
        </div>
        <div class="mt-4 flex flex-wrap justify-center gap-2 text-sm">
            <CoastAction
                v-if="results.length >= 2 && results.length <= 3"
                @click="compare"
                >{{ t('compareSaved') }}</CoastAction
            >
            <button type="button" class="tool" @click="show(!saved)">
                {{ t(saved ? 'roomFinder' : 'savedRooms') }}
            </button>
        </div>
    </dialog>
</template>
<style scoped>
.tool {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    min-height: 2.75rem;
    padding: 0 1rem;
    border-radius: 99rem;
    font-size: 0.875rem;
    font-weight: 600;
    background: #ffffffb3;
    color: var(--coast-blue);
    border: 1px solid color-mix(in srgb, var(--coast-blue) 30%, transparent);
}
.tool:hover {
    background: white;
}
.coast-field {
    display: block;
    width: 100%;
    margin-top: 0.25rem;
    min-height: 44px;
    font-size: 1rem;
}
dialog::backdrop {
    backdrop-filter: blur(14px);
    background: #19364a1a;
}
@media (prefers-reduced-motion: no-preference) {
    dialog[open] {
        animation: rise 0.22s ease-out;
    }
    @keyframes rise {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
    }
}
</style>
