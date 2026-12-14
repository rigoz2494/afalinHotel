import { useHotelSettings } from '@/composables/useHotelSettings';
import { computed, reactive, ref, watch } from 'vue';
import { store } from '@/actions/App/Http/Controllers/Api/V1/CallbackRequestController';
import { useBookingBasket } from '@/composables/useBookingBasket';
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { formatPhoneInput, isPhoneComplete } from '@/composables/usePhoneMask';
import { useRoomSelection } from '@/composables/useRoomSelection';
import { useServiceBasket } from '@/composables/useServiceBasket';

/**
 * Module-level (singleton) state, the same pattern as useBookingBasket: the
 * checkout form's own fields and submission status, shared across several
 * independent components (the input fields, the submit button, possibly
 * more) so each can live wherever the responsive layout needs it — stacked
 * in one strict order on mobile, split across two columns on desktop —
 * without prop drilling a shared form object between them.
 */
const form = reactive({
    name: '',
    phone: '',
    message: '',
    check_in: '',
    check_out: '',
});
const stayNights = computed(() => {
    const days =
        (Date.parse(form.check_out) - Date.parse(form.check_in)) / 86_400_000;

    return days > 0 ? days : 0;
});
const wantsBalcony = ref(false);
const specialRequests = ref('');
const status = ref<'idle' | 'sending' | 'sent' | 'error'>('idle');
const phoneError = ref<string | null>(null);
const dateError = ref(false);
const successOverlayOpen = ref(false);
const stayPrice = ref<number | null>(null);
const calculating = ref(false);
let requestId = '';
let previousPayload = '';

export function useStayQuote() {
    const { items } = useBookingBasket();
    const { selected } = useCurrency();
    watch(
        () =>
            JSON.stringify({
                check_in: form.check_in,
                check_out: form.check_out,
                currency: selected.value.code,
                rooms: items.value.map((item) => ({
                    room_id: item.roomId,
                    quantity: item.quantity,
                    period: item.period,
                })),
            }),
        (body, _, onCleanup) => {
            stayPrice.value = null;
            calculating.value = false;
            if (!stayNights.value || !items.value.length) return;
            calculating.value = true;
            const controller = new AbortController();
            const timer = setTimeout(async () => {
                try {
                    const response = await fetch('/api/v1/pricing/quote', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                        },
                        body,
                        signal: controller.signal,
                    });
                    if (response.ok) {
                        const data = await response.json();
                        if (!controller.signal.aborted)
                            stayPrice.value = data.total;
                    }
                } catch {
                    if (!controller.signal.aborted) stayPrice.value = null;
                } finally {
                    if (!controller.signal.aborted) calculating.value = false;
                }
            }, 250);
            onCleanup(() => {
                clearTimeout(timer);
                controller.abort();
            });
        },
        { immediate: true },
    );
}

let successOverlayTimer: ReturnType<typeof setTimeout> | undefined;

export function useBookingSubmission() {
    const hotel = useHotelSettings();
    const { items, clear } = useBookingBasket();
    const { items: serviceItems, clear: clearServices } = useServiceBasket();
    const { selected } = useCurrency();
    const { t, locale } = useLocale();
    const { selectedRoomNumber, clearPreference } = useRoomSelection();

    const onPhoneInput = (event: Event): void => {
        form.phone = formatPhoneInput(
            (event.target as HTMLInputElement).value,
            locale.value,
        );
        phoneError.value = null;
    };

    const submit = async (): Promise<void> => {
        if (hotel.value.settings_preview || status.value === 'sending') return;
        dateError.value =
            Boolean(form.check_in || form.check_out) && !stayNights.value;

        if (dateError.value) {
            return;
        }

        if (!isPhoneComplete(form.phone)) {
            phoneError.value = t('invalidPhone');

            return;
        }

        status.value = 'sending';

        try {
            const payload = {
                ...form,
                wants_balcony: wantsBalcony.value,
                special_requests: specialRequests.value || null,
                room_number: selectedRoomNumber.value,
                // Only an ID and a quantity for each line — no price travels
                // in this payload at all, so there is nothing here for a
                // tampered request to lie about. The server looks up every
                // price itself from the room/service and the active season.
                currency: selected.value.code,
                rooms: items.value.map((item) => ({
                    room_id: item.roomId,
                    period: item.period,
                    quantity: item.quantity,
                })),
                services: serviceItems.value.map((item) => ({
                    service_id: item.serviceId,
                    quantity: item.quantity,
                })),
            };
            const serialized = JSON.stringify(payload);
            if (previousPayload !== serialized || !requestId) {
                requestId = crypto.randomUUID?.() ?? '';
                previousPayload = serialized;
            }
            const response = await fetch(store.url(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    ...payload,
                    request_id: requestId || null,
                }),
            });
            if (response.status === 422) {
                const { errors } = await response.json();
                if (errors?.check_in || errors?.check_out) {
                    dateError.value = true;
                    status.value = 'idle';
                    return;
                }
            }
            if (!response.ok) {
                throw new Error(String(response.status));
            }

            requestId = '';
            previousPayload = '';
            Object.assign(form, {
                name: '',
                phone: '',
                message: '',
                check_in: '',
                check_out: '',
            });
            wantsBalcony.value = false;
            specialRequests.value = '';
            clear();
            clearServices();
            clearPreference();
            status.value = 'sent';

            clearTimeout(successOverlayTimer);
            successOverlayOpen.value = true;
            successOverlayTimer = setTimeout(() => {
                successOverlayOpen.value = false;
            }, 4000);
        } catch {
            status.value = 'error';
        }
    };

    return {
        form,
        stayNights,
        stayPrice,
        calculating,
        dateError,
        wantsBalcony,
        specialRequests,
        status,
        phoneError,
        successOverlayOpen,
        onPhoneInput,
        submit,
    };
}
