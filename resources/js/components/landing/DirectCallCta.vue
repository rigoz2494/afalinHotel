<script setup lang="ts">
import { Phone } from '@lucide/vue';
import { computed } from 'vue';
import { useHotelSettings } from '@/composables/useHotelSettings';
import { useLocale } from '@/composables/useLocale';

const { t } = useLocale();
const hotel = useHotelSettings();

// Hidden if the admin hasn't set a phone number in Site Settings yet,
// rather than showing a broken link.
const hotelPhoneNumber = computed(() => hotel.value.contacts.phone ?? null);
const hotelPhoneHref = computed(() =>
    hotelPhoneNumber.value
        ? `tel:${hotelPhoneNumber.value.replace(/[^+\d]/g, '')}`
        : null,
);
</script>

<template>
    <div v-if="hotelPhoneNumber">
        <div class="flex items-center gap-3">
            <div class="bg-coast-line h-px flex-1"></div>
            <span class="text-coast-muted text-xs tracking-widest uppercase">{{
                t('orDivider')
            }}</span>
            <div class="bg-coast-line h-px flex-1"></div>
        </div>
        <a
            :href="hotelPhoneHref!"
            class="coast-panel hover:border-coast-blue mt-3 flex flex-col items-center gap-1 rounded-2xl border px-3.5 py-3 text-center transition sm:mt-4 sm:px-5 sm:py-4"
        >
            <span class="text-coast-ink block text-xs font-medium sm:text-sm">{{
                t('directCallPrefix')
            }}</span>
            <span
                class="text-coast-ink flex max-w-full items-center justify-center gap-2 text-lg font-bold sm:text-xl"
                ><Phone
                    aria-hidden="true"
                    class="size-4 shrink-0 text-[var(--room-accent)] sm:size-5"
                /><span class="wrap-anywhere">{{
                    hotelPhoneNumber
                }}</span></span
            >
            <span class="text-coast-muted text-xs sm:text-sm">{{
                t('directCallSuffix')
            }}</span>
        </a>
    </div>
</template>
