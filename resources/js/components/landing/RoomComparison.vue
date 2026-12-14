<script setup lang="ts">
import { Columns3, Plus, X, ChevronDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import { localized, useLocale } from '@/composables/useLocale';
import { useCurrency } from '@/composables/useCurrency';
import { useAmenityTags } from '@/composables/useAmenityTags';
import { cellPrice, isPriceOverride } from '@/composables/usePricingDisplay';
import type { Room, PricingTable } from '@/types/landing';
import CoastAction from './CoastAction.vue';

const props = defineProps<{
    rooms: Room[];
    current: Room;
    pricing: PricingTable;
}>();
const emit = defineEmits<{ choose: [number] }>();
const { locale, t } = useLocale();
const { format } = useCurrency();
const dialog = ref<HTMLDialogElement>();
const ids = ref<number[]>([]);
const selected = computed(() =>
    ids.value.map((id) => props.rooms.find((room) => room.id === id)!),
);
const periodId = ref(props.pricing.columns[0]?.id);
const nextRoom = computed(() =>
    props.rooms.find((r) => !ids.value.includes(r.id)),
);
function compare(roomIds: number[], period?: number) {
    ids.value = roomIds.slice(0, 3);
    if (period !== undefined) periodId.value = period;
    dialog.value?.showModal();
    dialog.value?.scrollTo(0, 0);
}
defineExpose({ compare });
function open() {
    if (!ids.value.includes(props.current.id)) {
        ids.value = [
            props.current.id,
            ...ids.value.slice(1).filter((id) => id !== props.current.id),
        ];
        if (ids.value.length < 2 && nextRoom.value)
            ids.value.push(nextRoom.value.id);
    }
    dialog.value?.showModal();
    dialog.value?.scrollTo(0, 0);
}
function price(room: Room) {
    const row = props.pricing.rows.find((r) => r.room_id === room.id);
    const col = props.pricing.columns.find((c) => c.id === periodId.value);
    if (!col) return format(Number(room.base_price));
    if (!row) return '—';
    return isPriceOverride(row, col)
        ? row.prices[col.id]
        : format(cellPrice(row, col));
}
const specs = computed(() => {
    const rooms = selected.value;
    const details = [
        { label: t('nightlyRate'), values: rooms.map(price) },
        {
            label: t('capacity'),
            values: rooms.map((r) => r.amenities.capacity),
        },
        {
            label: t('bed'),
            values: rooms.map((r) =>
                localized(r.amenities.bed_type, locale.value),
            ),
        },
        { label: t('area'), values: rooms.map((r) => r.amenities.area_m2) },
        { label: t('floors'), values: rooms.map((r) => r.amenities.floors) },
        {
            label: t('balcony'),
            values: rooms.map((r) =>
                !r.units.length
                    ? null
                    : r.units.every((u) => u.has_balcony)
                      ? t('yesAvailable')
                      : r.units.some((u) => u.has_balcony)
                        ? t('someUnits')
                        : t('noAvailable'),
            ),
        },
    ];
    const tags = useAmenityTags(
        rooms.flatMap((r) => r.amenities.tags),
        t,
    );
    return [
        ...details.filter((row) =>
            row.values.some(
                (value) =>
                    value !== null && value !== undefined && value !== '',
            ),
        ),
        ...tags
            .filter((tag) => !['double_bed', 'twin_beds'].includes(tag.tag))
            .map((tag) => ({
                label: tag.label,
                values: rooms.map((r) =>
                    r.amenities.tags.includes(tag.tag)
                        ? t('yesAvailable')
                        : '—',
                ),
            })),
    ];
});
</script>
<template>
    <button
        type="button"
        class="compare-trigger border-coast-blue/30 text-coast-blue inline-flex min-h-11 items-center gap-2 rounded-full border bg-white/70 px-4 text-sm font-semibold transition hover:bg-white"
        @click="open"
    >
        <Columns3 class="size-4" />{{ t('compareRooms') }}
    </button>
    <dialog
        ref="dialog"
        aria-labelledby="compare-title"
        class="coast-panel m-auto max-h-[90dvh] w-[min(96vw,72rem)] max-w-none overflow-auto overscroll-contain rounded-3xl p-3 sm:p-6"
    >
        <div class="flex items-center justify-between gap-2">
            <h2
                id="compare-title"
                class="font-coastal-heading text-xl font-medium sm:text-3xl"
            >
                {{ t('compareTitle') }}
            </h2>
            <button
                type="button"
                class="coast-icon size-10"
                :aria-label="t('close')"
                @click="dialog?.close()"
            >
                <X class="size-5" />
            </button>
        </div>
        <div
            class="my-4 flex flex-wrap items-center justify-between gap-3 text-sm"
        >
            <label
                v-if="pricing.columns.length"
                class="flex flex-wrap items-center gap-2"
                >{{ t('selectPeriodLabel') }}
                <select v-model="periodId" class="coast-field">
                    <option
                        v-for="col in pricing.columns"
                        :key="col.id"
                        :value="col.id"
                    >
                        {{ col.label }}
                    </option>
                </select>
            </label>
            <button
                v-if="ids.length < 3 && nextRoom"
                type="button"
                class="text-coast-blue flex min-h-10 items-center gap-2 font-semibold"
                @click="ids.push(nextRoom.id)"
            >
                <Plus class="size-4" />{{ t('addThird') }}
            </button>
            <button
                v-else-if="ids.length === 3"
                type="button"
                class="text-coast-blue flex min-h-10 items-center gap-2 font-semibold"
                @click="ids.pop()"
            >
                <X class="size-4" />{{ t('removeThird') }}
            </button>
        </div>
        <div
            v-if="ids.length"
            class="comparison"
            :style="{ '--count': ids.length }"
        >
            <div class="row photos">
                <div class="label hidden sm:block">
                    {{ t('roomTypeSelectLabel') }}
                </div>
                <div v-for="(room, i) in selected" :key="i" class="min-w-0">
                    <img
                        v-if="room.images[0] || room.units[0]?.images[0]"
                        :src="room.images[0] || room.units[0]?.images[0]"
                        alt=""
                        class="aspect-[1.8] max-h-[20dvh] w-full rounded-xl object-cover"
                    />
                    <div class="picker">
                        <span>{{ localized(room.name, locale) }}</span
                        ><ChevronDown class="text-coast-blue size-4 shrink-0" />
                        <select
                            v-model="ids[i]"
                            :aria-label="
                                t('roomTypeSelectLabel') + ' ' + (i + 1)
                            "
                            class="absolute inset-0 h-full w-full opacity-0"
                        >
                            <option
                                v-for="option in rooms"
                                :key="option.id"
                                :value="option.id"
                                :disabled="
                                    option.id !== room.id &&
                                    ids.includes(option.id)
                                "
                            >
                                {{ localized(option.name, locale) }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>
            <div
                v-for="spec in specs"
                :key="spec.label"
                class="row border-coast-line border-t"
                :class="{ different: new Set(spec.values).size > 1 }"
            >
                <div class="label">{{ spec.label }}</div>
                <div
                    v-for="(value, i) in spec.values"
                    :key="i"
                    class="wrap-anywhere"
                >
                    {{ value ?? '—' }}
                </div>
            </div>
            <div class="row actions border-coast-line border-t">
                <span class="hidden sm:block"></span>
                <CoastAction
                    v-for="room in selected"
                    :key="room.id"
                    class="justify-self-center text-sm"
                    :aria-label="
                        t('viewRoom') + ' · ' + localized(room.name, locale)
                    "
                    @click="
                        dialog?.close();
                        emit('choose', room.id);
                    "
                    >{{ t('viewRoom') }}</CoastAction
                >
            </div>
        </div>
    </dialog>
</template>
<style scoped>
.row.photos {
    align-items: stretch;
}
.photos > div {
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.picker {
    position: relative;
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    text-align: left;
    background: white;
    border-radius: 0.75rem;
    border: 1px solid var(--coast-line);
    margin-top: 0.5rem;
    min-height: 2.75rem;
    padding: 0.5rem 0.75rem;
    line-height: 1.35;
    font-weight: 600;
    overflow-wrap: anywhere;
}
.picker:is(:hover, :focus-within) {
    border-color: var(--room-accent);
    outline: 1px solid var(--room-accent);
}
.actions {
    position: sticky;
    bottom: -1.5rem;
    background: var(--coast-paper);
    border-radius: 1rem;
}
@media (max-width: 48rem) {
    .picker {
        flex-direction: column;
        text-align: center;
        padding: 0.45rem 0.2rem;
        font-size: 0.75rem;
        gap: 0.25rem;
    }
    .actions {
        bottom: -0.75rem;
    }
}
dialog::backdrop {
    background: rgb(16 32 42 / 10%);
    backdrop-filter: blur(14px);
}
.row {
    display: grid;
    grid-template-columns: minmax(7rem, 17%) repeat(
            var(--count),
            minmax(0, 1fr)
        );
    align-items: center;
    text-align: center;
    gap: 0.8rem;
    padding: 0.7rem;
    font-size: 0.925rem;
}
.label {
    text-align: left;
    color: var(--coast-muted);
    font-weight: 500;
}
.different {
    background: color-mix(in srgb, var(--room-tint) 24%, transparent);
    font-weight: 600;
}
@media (max-width: 48rem) {
    .row {
        grid-template-columns: repeat(var(--count), minmax(0, 1fr));
        gap: 0.45rem;
        padding: 0.65rem 0.15rem;
        font-size: 0.8rem;
    }
    .label {
        grid-column: 1/-1;
        text-align: center;
        font-size: 0.75rem;
        display: block;
    }
    .row > span {
        display: none;
    }
    .row :deep(.wave-action) {
        font-size: 0.75rem;
        justify-content: center;
        padding: 0.5rem;
    }
    .row :deep(.action-icon) {
        display: none;
    }
}
</style>
