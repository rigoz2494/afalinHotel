<script setup lang="ts">
import { ArrowUp, KeyRound } from '@lucide/vue';
import { useBookingBasket } from '@/composables/useBookingBasket';
import { useLocale } from '@/composables/useLocale';

defineProps<{ visible: boolean }>();

defineEmits<{ top: []; openBooking: [] }>();

const { totalCount } = useBookingBasket();
const { t } = useLocale();
</script>

<template>
    <div class="flex shrink-0 items-center gap-2 empty:hidden">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 translate-y-2"
            leave-active-class="transition duration-200 ease-in"
            leave-to-class="opacity-0 translate-y-2"
        >
            <button
                v-if="visible"
                type="button"
                :aria-label="t('backToTop')"
                class="coast-icon size-10"
                @click="$emit('top')"
            >
                <ArrowUp class="size-5" />
            </button>
        </Transition>

        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 scale-75"
            leave-active-class="transition duration-200 ease-in"
            leave-to-class="opacity-0 scale-75"
        >
            <button
                v-if="totalCount > 0"
                type="button"
                :aria-label="t('completeBooking')"
                class="coast-icon relative size-10"
                @click="$emit('openBooking')"
            >
                <KeyRound class="size-5" />
                <span
                    class="absolute -top-1 -right-1 flex size-5 items-center justify-center rounded-full bg-[var(--room-accent)] text-[11px] font-bold text-white ring-2 ring-white/80"
                >
                    {{ totalCount }}
                </span>
            </button>
        </Transition>
    </div>
</template>
