<script setup lang="ts">
import { Minus, Plus } from '@lucide/vue';
import { computed } from 'vue';
import CoastAction from '@/components/landing/CoastAction.vue';
import { useBookingBasket } from '@/composables/useBookingBasket';
import { useCurrency } from '@/composables/useCurrency';
import { localized, useLocale } from '@/composables/useLocale';
import {
    cellPrice,
    isDeal,
    isPriceOverride,
    percentOffBase,
} from '@/composables/usePricingDisplay';
import type { PricingColumn, PricingRow } from '@/types/landing';

const props = defineProps<{ row: PricingRow; column: PricingColumn }>();
const { t, locale } = useLocale();
const { format } = useCurrency();
const { quantityFor, add, decrement } = useBookingBasket();
const quantity = computed(() =>
    quantityFor(props.row.room_id, props.column.label),
);
const price = computed(() => cellPrice(props.row, props.column));
const name = computed(() => localized(props.row.room_name, locale.value));
function selectRate() {
    add(
        props.row.room_id,
        props.row.room_name,
        props.column.label,
        price.value,
    );
}
</script>

<template>
    <span
        v-if="isPriceOverride(row, column)"
        class="block text-sm wrap-anywhere"
        >{{ row.prices[column.id] }}</span
    >
    <div
        v-else
        class="flex flex-wrap items-center justify-between gap-2 tabular-nums lg:flex-col lg:justify-center lg:gap-1.5"
    >
        <div class="rate-value flex flex-col lg:items-center">
            <div
                v-if="isDeal(row, column)"
                class="flex flex-wrap items-center gap-1.5 text-xs lg:justify-center"
            >
                <s class="text-coast-muted">{{
                    format(Number(row.base_price))
                }}</s>
                <span
                    class="bg-coast-blue rounded-full px-1.5 text-white"
                    :title="
                        t('percentOff', { pct: percentOffBase(row, column) })
                    "
                    >−{{ percentOffBase(row, column) }}%</span
                >
            </div>
            <span class="text-base leading-5 font-semibold whitespace-nowrap">{{
                format(price)
            }}</span>
        </div>
        <CoastAction
            v-if="!quantity"
            compact
            @click="selectRate"
            :aria-label="
                [t('select'), name, column.label, format(price)].join(', ')
            "
            >{{ t('select') }}</CoastAction
        >
        <div
            v-else
            class="flex h-11 min-w-[6.5rem] items-center justify-between gap-1 rounded-full bg-[var(--room-tint)] p-1 text-[var(--room-ink)] lg:h-[2.125rem]"
        >
            <button
                type="button"
                class="grid size-9 place-items-center rounded-full bg-white lg:size-6"
                :aria-label="t('removeOne')"
                @click="decrement(row.room_id, column.label)"
            >
                <Minus class="size-3.5" />
            </button>
            <span
                class="text-center text-sm font-semibold"
                aria-live="polite"
                >{{ quantity }}</span
            >
            <button
                type="button"
                class="grid size-9 place-items-center rounded-full bg-white disabled:opacity-50 lg:size-6"
                :aria-label="t('addOneMore')"
                :disabled="quantity >= 10"
                @click="selectRate"
            >
                <Plus class="size-3.5" />
            </button>
        </div>
    </div>
</template>

<style scoped>
@media (min-width: 64rem) {
    .has-offer .rate-value {
        min-height: 2.25rem;
        justify-content: flex-end;
    }
}
</style>
