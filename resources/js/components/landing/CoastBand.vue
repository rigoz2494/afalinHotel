<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
const band = ref<HTMLElement>();
const revealed = ref(false);
let observer: IntersectionObserver | undefined;
onMounted(() => {
    if (
        !band.value ||
        !('IntersectionObserver' in window) ||
        matchMedia('(prefers-reduced-motion: reduce)').matches
    )
        return;
    observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            revealed.value = true;
            observer?.disconnect();
        }
    });
    observer.observe(band.value);
});
onUnmounted(() => observer?.disconnect());
defineProps<{ position: number; paired?: boolean }>();

// Keep the first shoreline identical to the hero. The other curves vary the
// length and position of the crest while keeping the same quiet amplitude.
const curves = [
    'M0 29C240 29 296 6 528 6S882 39 1114 39C1252 39 1332 24 1440 15V48H0Z',
    'M0 14C162 21 265 41 454 41C717 41 816 8 1032 8S1298 26 1440 28V48H0Z',
    'M0 31C164 31 228 9 398 9C581 9 779 40 968 40S1278 11 1440 11V48H0Z',
];
</script>

<template>
    <div
        ref="band"
        class="coast-band"
        :class="[
            position % 2 ? 'bg-coast-mist' : 'bg-coast-paper',
            { 'lg:contents': paired, revealed },
        ]"
    >
        <svg
            aria-hidden="true"
            focusable="false"
            viewBox="0 0 1440 48"
            preserveAspectRatio="none"
            class="pointer-events-none block h-6 w-full sm:h-9"
            :class="[
                position % 2
                    ? 'bg-coast-paper fill-coast-mist'
                    : 'bg-coast-mist fill-coast-paper',
                {
                    'lg:hidden': paired,
                    '-scale-x-100': position > 3 && position <= 6,
                },
            ]"
        >
            <path :d="curves[(position - 1) % curves.length]" />
        </svg>
        <slot />
    </div>
</template>

<style scoped>
/* Place the curve within the existing padding between sections. */
.coast-band + .coast-band > svg {
    position: relative;
    margin-bottom: -0.75rem;
    top: -0.75rem;
}
@media (min-width: 40rem) {
    .coast-band + .coast-band > svg {
        margin-bottom: -1.125rem;
        top: -1.125rem;
    }
}
@media (prefers-reduced-motion: no-preference) {
    .revealed > :deep(section > div:first-child) {
        animation: rise 0.52s ease-out;
    }
    @keyframes rise {
        from {
            opacity: 0.55;
            translate: 0 12px;
        }
        to {
            opacity: 1;
            translate: 0 0;
        }
    }
}
</style>
