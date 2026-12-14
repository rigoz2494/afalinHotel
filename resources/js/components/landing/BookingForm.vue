<script setup lang="ts">
import { Minus, Plus, Trash2 } from '@lucide/vue';
import CustomCheckbox from '@/components/landing/CustomCheckbox.vue';
import { useBookingBasket } from '@/composables/useBookingBasket';
import { useBookingSubmission } from '@/composables/useBookingSubmission';
import { useCurrency } from '@/composables/useCurrency';
import { localized, useLocale } from '@/composables/useLocale';

defineProps<{ formId: string }>();
const today = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Europe/Moscow',
}).format(new Date());
const { items, add, decrement, removeItem } = useBookingBasket();
const { format } = useCurrency();
const { t, locale } = useLocale();
const {
    form,
    stayNights,
    dateError,
    wantsBalcony,
    specialRequests,
    phoneError,
    onPhoneInput,
    submit,
} = useBookingSubmission();

const inputClass = 'coast-field w-full min-w-0 placeholder-coast-muted';
</script>

<template>
    <div class="space-y-3 sm:space-y-4">
        <div>
            <p
                class="text-coast-blue mb-1.5 text-xs tracking-widest uppercase sm:mb-2"
            >
                {{ t('selectedRooms') }}
            </p>

            <ul v-if="items.length" class="space-y-1.5 sm:space-y-2">
                <li
                    v-for="item in items"
                    :key="item.key"
                    class="bg-coast-mist flex flex-wrap items-center justify-between gap-2 rounded-xl px-2.5 py-1.5 sm:px-3 sm:py-2"
                >
                    <div class="min-w-0 flex-[1_1_11rem]">
                        <p class="text-sm font-medium break-words">
                            {{ localized(item.roomName, locale) }}
                        </p>
                        <p
                            v-if="!stayNights"
                            class="text-coast-muted mt-1 text-xs tabular-nums"
                        >
                            <span v-if="item.period">{{ item.period }} · </span>
                            <span class="whitespace-nowrap"
                                >{{ format(item.basePrice) }}
                                {{ t('perNight') }}</span
                            >
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button
                            type="button"
                            :aria-label="t('decreaseQuantity')"
                            class="coast-icon size-8 sm:size-9"
                            @click="decrement(item.roomId, item.period)"
                        >
                            <Minus class="size-3" />
                        </button>
                        <span class="w-5 text-center text-sm font-semibold">{{
                            item.quantity
                        }}</span>
                        <button
                            type="button"
                            :aria-label="t('increaseQuantity')"
                            class="coast-icon size-8 sm:size-9"
                            @click="
                                add(
                                    item.roomId,
                                    item.roomName,
                                    item.period,
                                    item.basePrice,
                                )
                            "
                        >
                            <Plus class="size-3" />
                        </button>
                        <button
                            type="button"
                            :aria-label="t('removeRoom')"
                            class="text-coast-muted p-1.5 transition hover:text-red-700"
                            @click="removeItem(item.key)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                </li>
            </ul>
            <p
                v-else
                class="border-coast-line text-coast-muted rounded-xl border border-dashed px-3 py-2.5 text-center text-xs sm:py-4 sm:text-sm"
            >
                {{ t('noRoomsSelected') }}
            </p>
        </div>

        <form
            :id="formId"
            class="space-y-2.5 sm:space-y-3"
            @submit.prevent="submit"
        >
            <div class="grid gap-2 sm:grid-cols-2">
                <label class="min-w-0 space-y-1 text-sm">
                    <span>{{ t('checkInDate') }}</span>
                    <input
                        v-model="form.check_in"
                        :min="today"
                        type="date"
                        :class="inputClass"
                        @input="dateError = false"
                    />
                </label>
                <label class="min-w-0 space-y-1 text-sm">
                    <span>{{ t('checkOutDate') }}</span>
                    <input
                        v-model="form.check_out"
                        type="date"
                        :min="form.check_in || undefined"
                        :class="inputClass"
                        @input="dateError = false"
                    />
                </label>
            </div>
            <p v-if="dateError" role="alert" class="text-sm text-red-700">
                {{ t('bookingDateError') }}
            </p>
            <input
                v-model="form.name"
                required
                maxlength="100"
                :placeholder="t('namePlaceholder')"
                :aria-label="t('namePlaceholder')"
                :class="inputClass"
            />
            <input
                :value="form.phone"
                type="tel"
                inputmode="tel"
                required
                :placeholder="t('phonePlaceholder')"
                :aria-label="t('phonePlaceholder')"
                :class="inputClass"
                @input="onPhoneInput"
            />
            <p v-if="phoneError" class="text-xs text-red-700">
                {{ phoneError }}
            </p>
            <textarea
                v-model="form.message"
                rows="2"
                :placeholder="t('messagePlaceholder')"
                :aria-label="t('messagePlaceholder')"
                :class="inputClass"
            ></textarea>
            <label
                class="text-coast-muted flex items-center gap-2 text-xs select-none sm:gap-2.5 sm:text-sm"
            >
                <CustomCheckbox v-model="wantsBalcony" />
                {{ t('balconyPreference') }}
            </label>
            <textarea
                v-model="specialRequests"
                rows="2"
                maxlength="2000"
                :placeholder="t('specialRequestsPlaceholder')"
                :aria-label="t('specialRequestsLabel')"
                :class="inputClass"
            ></textarea>
        </form>
    </div>
</template>
