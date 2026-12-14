<script setup lang="ts">
import { useHotelSettings } from '@/composables/useHotelSettings';
import CoastAction from './CoastAction.vue';
import { computed } from 'vue';
import BookingSuccessOverlay from '@/components/landing/BookingSuccessOverlay.vue';
import { useBookingBasket } from '@/composables/useBookingBasket';
import { useBookingSubmission } from '@/composables/useBookingSubmission';
import { useCurrency } from '@/composables/useCurrency';
import { localized, useLocale } from '@/composables/useLocale';
import { useRoomSelection } from '@/composables/useRoomSelection';
import { useServiceBasket } from '@/composables/useServiceBasket';

defineProps<{ formId: string }>();
const { status, successOverlayOpen, stayNights, stayPrice, calculating } =
    useBookingSubmission();
const { items: rooms } = useBookingBasket();
const { items: services } = useServiceBasket();
const { selectedRoomNumber, clearPreference } = useRoomSelection();
const { convert, formatConverted } = useCurrency();
const hotel = useHotelSettings();
const { t, locale } = useLocale();

const roomsPerNight = computed(() =>
    rooms.value.reduce(
        (sum, room) => sum + convert(room.basePrice) * room.quantity,
        0,
    ),
);
const servicesTotal = computed(() =>
    services.value.reduce(
        (sum, service) => sum + convert(service.basePrice) * service.quantity,
        0,
    ),
);
</script>

<template>
    <div>
        <div
            v-if="rooms.length || services.length || selectedRoomNumber"
            class="border-coast-line bg-coast-mist mb-3 space-y-2 rounded-xl border p-3 text-sm sm:p-4"
        >
            <p class="text-coast-ink font-semibold">
                {{ t('bookingSummary') }}
            </p>
            <ul
                v-if="rooms.length || services.length"
                class="text-coast-muted space-y-1"
            >
                <li
                    v-for="room in rooms"
                    :key="room.key"
                    class="flex justify-between gap-3"
                >
                    <span>
                        {{ localized(room.roomName, locale) }}
                        <template v-if="room.period && !stayNights">
                            ({{ room.period }})</template
                        >
                    </span>
                    <span class="shrink-0">× {{ room.quantity }}</span>
                </li>
                <li
                    v-for="service in services"
                    :key="`service-${service.serviceId}`"
                    class="flex justify-between gap-3"
                >
                    <span>{{ localized(service.name, locale) }}</span>
                    <span class="shrink-0">× {{ service.quantity }}</span>
                </li>
            </ul>
            <p v-if="selectedRoomNumber" class="text-coast-muted">
                {{ t('bookingRequestedRoom') }} № {{ selectedRoomNumber }}
                <button
                    type="button"
                    class="text-coast-blue ml-2 font-semibold underline underline-offset-4"
                    @click="clearPreference"
                >
                    {{ t('clearRoomChoice') }}
                </button>
            </p>
            <dl
                v-if="rooms.length || services.length"
                class="border-coast-line text-coast-ink space-y-1 border-t pt-2"
            >
                <div
                    v-if="rooms.length && !stayNights"
                    class="flex justify-between gap-3"
                >
                    <dt>{{ t('bookingRoomsPerNight') }}</dt>
                    <dd class="shrink-0 font-semibold">
                        {{ formatConverted(roomsPerNight) }}
                    </dd>
                </div>
                <div v-if="services.length" class="flex justify-between gap-3">
                    <dt>{{ t('bookingServicesTotal') }}</dt>
                    <dd class="shrink-0 font-semibold">
                        {{ formatConverted(servicesTotal) }}
                    </dd>
                </div>
                <div
                    v-if="stayNights && rooms.length && stayPrice !== null"
                    class="flex justify-between gap-3"
                >
                    <dt>
                        {{ t('bookingStayEstimate') }} ({{
                            t('bookingNumberOfNights')
                        }}
                        {{ stayNights }})
                    </dt>
                    <dd class="shrink-0 font-semibold">
                        {{ formatConverted(stayPrice + servicesTotal) }}
                    </dd>
                </div>
                <div
                    v-if="stayNights && rooms.length && stayPrice === null"
                    aria-live="polite"
                >
                    {{ calculating ? t('calculatingStay') : t('confirmPrice') }}
                </div>
            </dl>
        </div>
        <div class="flex flex-col items-center gap-3 text-center">
            <p class="text-coast-muted text-xs sm:text-sm">
                {{ t('bookingConfirmationNote') }}
            </p>
            <CoastAction
                type="submit"
                :form="formId"
                :disabled="hotel.settings_preview || status === 'sending'"
                class="w-full sm:w-72"
            >
                {{
                    hotel.settings_preview
                        ? t('previewDisabled')
                        : status === 'sending'
                          ? t('sending')
                          : t('sendRequest')
                }}
            </CoastAction>
            <p
                v-if="status === 'error'"
                role="alert"
                class="text-sm text-red-700"
            >
                {{ t('sendError') }}
            </p>
        </div>

        <BookingSuccessOverlay
            v-if="formId === 'booking-form'"
            v-model="successOverlayOpen"
        />
    </div>
</template>
