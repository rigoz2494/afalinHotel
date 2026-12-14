<script setup lang="ts">
import { useEventListener } from '@vueuse/core';
import { ChevronLeft, ChevronRight, X } from '@lucide/vue';
import { computed } from 'vue';
import ClientOnly from '@/components/ClientOnly.vue';
import { useLocale } from '@/composables/useLocale';

const props = defineProps<{
    images: { src: string; alt: string }[];
}>();
const { t } = useLocale();

const index = defineModel<number | null>({ required: true });

const current = computed(() =>
    index.value === null ? null : props.images[index.value],
);

const close = (): void => {
    index.value = null;
};

const step = (direction: 1 | -1): void => {
    if (index.value === null) {
        return;
    }

    const total = props.images.length;
    index.value = (index.value + direction + total) % total;
};

// No explicit `window` target: see the comment in SiteHeader.vue.
useEventListener('keydown', (event: KeyboardEvent) => {
    if (index.value === null) {
        return;
    }

    if (event.key === 'Escape') {
        close();
    } else if (event.key === 'ArrowLeft') {
        step(-1);
    } else if (event.key === 'ArrowRight') {
        step(1);
    }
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
                    v-if="current"
                    class="coast-veil fixed inset-0 z-[60] flex items-center justify-center p-4"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="current.alt"
                    @click.self="close"
                >
                    <button
                        type="button"
                        class="coast-icon absolute top-5 right-5 z-10 size-10 shadow-md sm:size-12"
                        :aria-label="t('close')"
                        @click="close"
                    >
                        <X class="size-6" />
                    </button>
                    <button
                        type="button"
                        class="coast-icon absolute left-4 z-10 size-10 shadow-md sm:size-12 md:left-8"
                        :aria-label="t('previousPhoto')"
                        @click="step(-1)"
                    >
                        <ChevronLeft class="size-7" />
                    </button>

                    <figure
                        class="flex max-h-full max-w-6xl flex-col items-center"
                    >
                        <Transition
                            mode="out-in"
                            enter-active-class="transition duration-200"
                            enter-from-class="opacity-0"
                            leave-active-class="transition duration-150"
                            leave-to-class="opacity-0"
                        >
                            <img
                                :key="current.src"
                                :src="current.src"
                                :alt="current.alt"
                                loading="lazy"
                                decoding="async"
                                class="max-h-[75dvh] rounded-2xl object-contain shadow-2xl"
                            />
                        </Transition>
                        <figcaption
                            class="text-coast-ink mt-4 rounded-2xl bg-white/95 px-4 py-2 text-center"
                        >
                            {{ current.alt }}
                            <span class="text-coast-muted ml-2 text-sm">
                                {{ (index ?? 0) + 1 }} / {{ images.length }}
                            </span>
                        </figcaption>
                    </figure>

                    <button
                        type="button"
                        class="coast-icon absolute right-4 z-10 size-10 shadow-md sm:size-12 md:right-8"
                        :aria-label="t('nextPhoto')"
                        @click="step(1)"
                    >
                        <ChevronRight class="size-7" />
                    </button>
                </div>
            </Transition>
        </Teleport>
    </ClientOnly>
</template>
