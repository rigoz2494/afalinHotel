<script setup lang="ts">
import BookingExtras from '@/components/landing/BookingExtras.vue';
import BookingForm from '@/components/landing/BookingForm.vue';
import BookingSubmit from '@/components/landing/BookingSubmit.vue';
import DirectCallCta from '@/components/landing/DirectCallCta.vue';
import { localized, useLocale } from '@/composables/useLocale';
import type { HotelSettings } from '@/types/landing';

defineProps<{ hotel: HotelSettings }>();
const { t, locale } = useLocale();
const contactLabel = (key: string) => {
    if (key === 'phone') return t('contactPhone');
    if (key === 'email') return t('contactEmail');
    if (key === 'address') return t('contactAddress');
    return key;
};
</script>

<template>
    <section
        id="contact"
        class="landing-screen text-coast-ink relative flex scroll-mt-14 flex-col items-center justify-center overflow-hidden px-4 py-10 sm:scroll-mt-16 sm:px-6 sm:py-14 lg:py-8"
    >
        <div
            class="relative z-10 mx-auto w-full max-w-6xl space-y-3 sm:space-y-6 2xl:max-w-[104rem]"
        >
            <div class="text-center">
                <h2
                    class="font-coastal-heading text-3xl font-medium sm:text-4xl md:text-5xl"
                >
                    {{ localized(hotel.section_headings.contact, locale) }}
                </h2>
                <p class="text-coast-muted mt-1.5 text-sm sm:mt-2 sm:text-base">
                    {{ t('contactIntro') }}
                </p>
            </div>

            <div
                class="coast-panel flex w-full flex-col gap-3 rounded-3xl p-4 sm:p-7 md:grid md:grid-cols-2 md:items-start md:gap-x-8 md:gap-y-6"
            >
                <div
                    class="contents md:col-start-2 md:row-start-1 md:flex md:flex-col md:gap-5"
                >
                    <BookingForm form-id="booking-form" />
                    <BookingSubmit form-id="booking-form" class="order-3" />
                </div>
                <div
                    class="contents md:col-start-1 md:row-start-1 md:flex md:flex-col md:gap-5"
                >
                    <BookingExtras class="order-2" />
                    <DirectCallCta class="order-4" />
                </div>
            </div>

            <div
                v-if="Object.keys(hotel.contacts).length"
                class="border-coast-line flex flex-col items-center gap-2.5 border-t pt-3 text-center sm:gap-5 sm:pt-6 lg:flex-row lg:justify-between lg:text-left"
            >
                <ul
                    class="text-coast-muted space-y-1 text-xs sm:text-sm lg:flex lg:flex-wrap lg:space-y-0 lg:gap-x-5 lg:gap-y-1"
                >
                    <li v-for="(value, key) in hotel.contacts" :key="key">
                        <span class="font-medium">{{
                            contactLabel(String(key))
                        }}</span
                        >:
                        <a
                            v-if="key === 'phone'"
                            :href="`tel:${value.replace(/[^+\d]/g, '')}`"
                            class="underline-offset-2 hover:underline"
                            >{{ value }}</a
                        >
                        <a
                            v-else-if="key === 'email'"
                            :href="'mailto:' + value"
                            class="underline-offset-2 hover:underline"
                            >{{ value }}</a
                        ><template v-else>{{ value }}</template>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
