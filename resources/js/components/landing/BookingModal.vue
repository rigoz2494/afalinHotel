<script setup lang="ts">
import { useEventListener } from '@vueuse/core';
import { X } from '@lucide/vue';
import { onBeforeUnmount, watch } from 'vue';
import ClientOnly from '@/components/ClientOnly.vue';
import BookingExtras from '@/components/landing/BookingExtras.vue';
import BookingForm from '@/components/landing/BookingForm.vue';
import BookingSubmit from '@/components/landing/BookingSubmit.vue';
import DirectCallCta from '@/components/landing/DirectCallCta.vue';
import {
    useBookingSubmission,
    useStayQuote,
} from '@/composables/useBookingSubmission';
import { useLocale } from '@/composables/useLocale';

useStayQuote();
const open = defineModel<boolean>({ required: true });
const { t } = useLocale();
const { successOverlayOpen } = useBookingSubmission();

const close = (): void => {
    open.value = false;
};

// Fires once the success overlay's own lifetime is over (its ~4s auto-hide,
// or the guest closing it by hand) — so this modal never disappears out
// from under that message while it's still showing. The short extra wait
// lets the overlay's own 400ms fade-out finish first, instead of this
// modal unmounting underneath it mid-transition.
watch(successOverlayOpen, (isOpen, wasOpen) => {
    if (wasOpen && !isOpen) {
        setTimeout(close, 400);
    }
});

// No explicit `window` target: see the comment in SiteHeader.vue.
useEventListener('keydown', (event: KeyboardEvent) => {
    if (open.value && event.key === 'Escape') {
        close();
    }
});

// Below `lg`, <main> no longer owns all page scrolling (see app.css) — the
// document itself scrolls there, so without this a touch-drag that starts
// inside the modal's own scrollable content can "leak" past its edges and
// scroll the background page underneath it too, jittering both at once.
watch(open, (isOpen) => {
    document.body.style.overflow = isOpen ? 'hidden' : '';
});

onBeforeUnmount(() => {
    document.body.style.overflow = '';
});
</script>

<template>
    <ClientOnly>
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-200 ease-in"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="open"
                    class="coast-veil fixed inset-0 z-[70] flex items-center justify-center p-3 sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="t('completeBookingRequestAria')"
                    @click.self="close"
                >
                    <div
                        class="coast-panel relative max-h-[94dvh] w-full max-w-xl overflow-y-auto rounded-3xl p-5 sm:p-8"
                    >
                        <button
                            type="button"
                            :aria-label="t('close')"
                            class="coast-icon absolute top-3 right-3 size-10 sm:top-4 sm:right-4"
                            @click="close"
                        >
                            <X class="size-5" />
                        </button>
                        <h2
                            class="font-coastal-heading pr-10 text-2xl font-semibold sm:text-3xl"
                        >
                            {{ t('completeYourBooking') }}
                        </h2>
                        <p class="text-coast-muted mt-1 text-sm">
                            {{ t('reviewSelectedRooms') }}
                        </p>
                        <BookingForm
                            form-id="modal-booking-form"
                            class="mt-6"
                        />
                        <BookingExtras class="mt-4" />
                        <BookingSubmit
                            form-id="modal-booking-form"
                            class="mt-4"
                        />
                        <DirectCallCta class="mt-4" />
                    </div>
                </div>
            </Transition>
        </Teleport>
    </ClientOnly>
</template>
