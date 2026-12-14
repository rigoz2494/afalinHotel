<script setup lang="ts">
import CoastAction from './CoastAction.vue';
import { CheckCircle2 } from '@lucide/vue';
import ClientOnly from '@/components/ClientOnly.vue';
import { useLocale } from '@/composables/useLocale';

const open = defineModel<boolean>({ required: true });

const { t } = useLocale();

const close = (): void => {
    open.value = false;
};
</script>

<template>
    <ClientOnly>
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-500 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-400 ease-in"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="open"
                    class="coast-veil fixed inset-0 z-[90] flex items-center justify-center overflow-hidden px-4 text-center"
                    role="status"
                    :aria-label="t('bookingReceivedTitle')"
                    @click.self="close"
                >
                    <div
                        class="coast-panel relative flex max-h-[90svh] flex-col items-center overflow-y-auto rounded-3xl p-7 sm:p-12"
                    >
                        <img
                            src="/images/afalina-logo.webp"
                            alt=""
                            class="hotel-logo success-logo mb-6 h-11 w-auto sm:h-17"
                        />
                        <span
                            class="success-check bg-coast-tide/15 ring-coast-tide/40 mb-5 flex size-16 items-center justify-center rounded-full ring-1 sm:size-20"
                        >
                            <CheckCircle2
                                :stroke-width="1.5"
                                class="text-coast-blue size-9 sm:size-11"
                            />
                        </span>
                        <h2
                            class="success-text font-coastal-heading text-2xl font-semibold sm:text-3xl"
                        >
                            {{ t('bookingReceivedTitle') }}
                        </h2>
                        <p
                            class="success-text text-coast-muted mt-3 max-w-sm text-sm sm:text-base"
                        >
                            {{ t('bookingReceivedMessage') }}
                        </p>
                        <CoastAction
                            type="button"
                            class="success-text mt-8"
                            @click="close"
                        >
                            {{ t('close') }}
                        </CoastAction>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </ClientOnly>
</template>

<style scoped>
.success-logo {
    animation: success-fade-in 1s ease-out both;
}

.success-check {
    animation: success-pop 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) 0.2s both;
}

.success-text {
    animation: success-fade-in 0.6s ease-out 0.35s both;
}

@keyframes success-fade-in {
    from {
        opacity: 0;
        transform: translateY(8px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes success-pop {
    from {
        opacity: 0;
        transform: scale(0.5);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .success-logo,
    .success-check,
    .success-text {
        animation: none;
    }
}
</style>
