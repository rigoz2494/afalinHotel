<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePreloader } from '@/composables/usePreloader';
import { useHotelSettings } from '@/composables/useHotelSettings';
import { useLocale } from '@/composables/useLocale';

const { t, locale } = useLocale();
const hotel = useHotelSettings();
const { isLoading, releaseInput } = usePreloader(hotel.value.preloader_preview);
const style = computed(() => hotel.value.preloader_style ?? 'sea');

// Witty, premium micro-copy — purely decorative, never a real progress
// report — cycled underneath the logo while the preloader is up. Admin-
// managed (Site Settings → Preloader Loading Phrases), not hardcoded.
const microCopy = computed(() => hotel.value.preloader_phrases);
const COPY_INTERVAL_MS = 1800;

// A random index, never the same one twice in a row — so a reload doesn't
// always greet guests with the same opening phrase, and the loop doesn't
// visibly repeat itself every cycle.
const randomCopyIndex = (exclude?: number): number => {
    if (microCopy.value.length <= 1) {
        return 0;
    }

    let next = Math.floor(Math.random() * microCopy.value.length);

    while (next === exclude) {
        next = Math.floor(Math.random() * microCopy.value.length);
    }

    return next;
};

const copyIndex = ref(0);
const currentCopy = computed(
    () => microCopy.value[copyIndex.value]?.[locale.value] ?? '',
);

let copyTimer: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    copyIndex.value = randomCopyIndex();
    // A guest who asked for less motion gets one calm phrase, not a cycle.
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    copyTimer = setInterval(() => {
        copyIndex.value = randomCopyIndex(copyIndex.value);
    }, COPY_INTERVAL_MS);
});

function finish() {
    releaseInput();
    clearInterval(copyTimer);
}
onBeforeUnmount(finish);
</script>

<template>
    <Transition
        leave-active-class="transition-opacity duration-700 ease-out"
        leave-to-class="opacity-0"
        @after-leave="finish"
    >
        <div
            v-if="isLoading"
            role="status"
            :aria-label="t('loading')"
            :data-preloader="style"
            class="loader fixed inset-0 z-[100] flex touch-none items-center justify-center overflow-hidden"
        >
            <!-- On dark backgrounds turn the white details into cutouts. -->
            <svg
                v-if="style === 'premium'"
                width="0"
                height="0"
                class="absolute"
                aria-hidden="true"
            >
                <defs>
                    <filter id="loader-logo" color-interpolation-filters="sRGB">
                        <feColorMatrix
                            values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  -1 0 0 1.06 -0.06"
                        />
                    </filter>
                </defs>
            </svg>
            <svg
                v-if="style === 'sea'"
                aria-hidden="true"
                class="surf"
                viewBox="0 0 1600 260"
                preserveAspectRatio="none"
            >
                <path
                    d="M0 72 Q200 4 400 72 T800 72 T1200 72 T1600 72 V260 H0Z"
                />
                <path
                    d="M0 118 Q200 186 400 118 T800 118 T1200 118 T1600 118 V260 H0Z"
                />
                <path
                    d="M0 176 Q200 118 400 176 T800 176 T1200 176 T1600 176 V260 H0Z"
                />
            </svg>
            <div class="relative flex w-full flex-col items-center">
                <div class="logo" aria-hidden="true">
                    <img
                        v-if="style !== 'signature'"
                        class="hotel-logo"
                        src="/images/afalina-logo.webp"
                        alt=""
                        fetchpriority="high"
                    />
                    <template v-else>
                        <img
                            v-for="layer in ['dolphin', 'letters', 'swell']"
                            :key="layer"
                            class="hotel-logo"
                            :class="layer"
                            src="/images/afalina-logo.webp"
                            alt=""
                            fetchpriority="high"
                        />
                    </template>
                </div>
                <svg
                    v-if="style === 'premium'"
                    aria-hidden="true"
                    class="ripple"
                    viewBox="0 0 260 16"
                    fill="none"
                >
                    <path
                        pathLength="1"
                        d="M1 8 Q32 8 64 5 T130 8 T196 11 T259 8"
                    />
                </svg>
                <Transition
                    mode="out-in"
                    enter-active-class="transition-opacity duration-300"
                    enter-from-class="opacity-0"
                    leave-active-class="transition-opacity duration-300"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="currentCopy"
                        :key="copyIndex"
                        class="phrase text-center text-sm font-medium tracking-wide sm:text-base"
                    >
                        {{ currentCopy }}
                    </p>
                </Transition>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.loader {
    color: var(--coast-muted);
    background: radial-gradient(
        ellipse at 50% 40%,
        white,
        var(--coast-paper) 44%,
        var(--coast-mist)
    );
}
.logo {
    position: relative;
    width: clamp(13rem, 55vw, 21rem);
    aspect-ratio: 800/297;
}
[data-preloader='premium'] .logo img {
    filter: url('#loader-logo');
}
.logo img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}
.phrase {
    position: absolute;
    top: calc(100% + 1.65rem);
    width: min(90%, 36rem);
    text-wrap: balance;
}
.surf {
    position: absolute;
    bottom: -1px;
    left: 0;
    width: 200%;
    height: min(24svh, 18rem);
    fill: var(--coast-tide);
}
.surf path {
    opacity: 0.25;
    animation: drift 10s linear infinite;
}
.surf path:nth-child(2) {
    animation: drift 8s linear infinite reverse;
    opacity: 0.38;
}
.surf path:nth-child(3) {
    animation-duration: 6s;
    opacity: 0.54;
}
[data-preloader='sea'] .logo {
    animation: arrive 0.55s ease-out both;
}
[data-preloader='premium'] {
    color: #e4f2fa;
    background: radial-gradient(
        ellipse at 50% 40%,
        #174b66 0%,
        #082e49 48%,
        #03192d 100%
    );
}
[data-preloader='premium'] img {
    animation: arrive 0.45s ease-out both;
}
[data-preloader='premium'] .phrase {
    top: calc(100% + 3.25rem);
    font-weight: 400;
    letter-spacing: 0.065em;
}
.ripple {
    width: min(44vw, 15rem);
    position: absolute;
    top: calc(100% + 1.1rem);
    stroke: #a8e7f6;
    stroke-width: 1.35;
    stroke-linecap: round;
}
.ripple path {
    stroke-dasharray: 1;
    animation:
        trace 0.65s ease-out both,
        shimmer 2.4s ease-in-out infinite alternate;
}
[data-preloader='signature'] {
    background: radial-gradient(
        ellipse at 50% 46%,
        var(--coast-paper) 25%,
        var(--coast-mist) 90%
    );
}
[data-preloader='signature'] .logo {
    width: clamp(14rem, 62vw, 24rem);
}
/* All three masks use the same transparent 800 × 297 artwork. */
.dolphin {
    clip-path: polygon(
        63% 0,
        100% 0,
        100% 77%,
        94% 79%,
        90% 68%,
        83% 47%,
        63% 47%
    );
    animation: arrive 0.28s ease-out both;
}
.letters {
    clip-path: polygon(
        0 0,
        63% 0,
        63% 47%,
        83% 47%,
        86% 68%,
        80% 71%,
        35% 72%,
        29% 82%,
        26% 100%,
        0 100%
    );
    animation: write 0.42s 0.13s ease-out both;
}
.swell {
    clip-path: polygon(
        26% 100%,
        29% 82%,
        35% 72%,
        80% 71%,
        86% 68%,
        90% 68%,
        94% 79%,
        100% 77%,
        100% 100%
    );
    animation: write 0.32s 0.39s ease-out both;
}
@keyframes arrive {
    from {
        opacity: 0;
        transform: translateY(0.5rem);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes write {
    from {
        mask-size: 0% 100%;
    }
    to {
        mask-size: 100% 100%;
    }
}
.letters,
.swell {
    mask: linear-gradient(black, black) left center / 100% 100% no-repeat;
}
@keyframes trace {
    from {
        stroke-dashoffset: 1;
    }
    to {
        stroke-dashoffset: 0;
    }
}
@keyframes shimmer {
    from {
        opacity: 0.65;
    }
    to {
        opacity: 1;
    }
}
@keyframes drift {
    to {
        transform: translateX(-50%);
    }
}
@media (max-height: 480px) {
    .loader > div {
        transform: translateY(-1.5rem);
    }
    .logo,
    [data-preloader='signature'] .logo {
        width: 11rem;
    }
    .surf {
        height: 13svh;
    }
}
@media (prefers-reduced-motion: reduce) {
    .loader,
    .loader * {
        animation: none !important;
        transition: none !important;
    }
}
</style>
