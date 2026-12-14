<script setup lang="ts">
import { ArrowRight, Plus } from '@lucide/vue';

defineProps<{
    compact?: boolean;
    secondary?: boolean;
    href?: string;
    type?: 'button' | 'submit';
}>();
</script>

<template>
    <component
        :is="href ? 'a' : 'button'"
        :type="href ? undefined : (type ?? 'button')"
        :href="href"
        class="wave-action"
        :class="{ compact, secondary }"
    >
        <svg
            aria-hidden="true"
            class="crest"
            viewBox="0 0 240 22"
            preserveAspectRatio="none"
        >
            <path
                d="M0 19Q41 4 92 14T185 8 Q210 0 240 11V23H0Z"
                fill="currentColor"
                opacity=".12"
            />
            <path
                d="M0 21Q58 6 94 15T178 10T240 9"
                stroke="white"
                fill="none"
                opacity=".78"
            />
        </svg>
        <span class="relative"><slot /></span>
        <span class="action-icon" aria-hidden="true">
            <Plus v-if="compact" class="size-3.5" />
            <ArrowRight v-else class="size-[1.15em]" />
        </span>
    </component>
</template>

<style scoped>
.wave-action {
    position: relative;
    isolation: isolate;
    display: inline-flex;
    max-width: 100%;
    text-align: center;
    align-items: center;
    justify-content: space-between;
    gap: 0.7em;
    overflow: hidden;
    min-height: 2.75rem;
    padding: 0.3em 0.4em 0.3em 1.15em;
    border-radius: 999px;
    color: var(--room-ink);
    border: 1px solid color-mix(in srgb, var(--room-accent) 32%, white);
    background-color: color-mix(in srgb, var(--room-tint) 75%, white);
    font-weight: 600;
    line-height: 1.2;
    transition:
        background-color 0.25s,
        border-color 0.25s;
}
.wave-action[type='submit'] {
    display: grid;
    grid-template-columns: 2.15em minmax(0, 1fr) 2.15em;
    padding-inline: 0.4em;
    gap: 0.25em;
}
.wave-action[type='submit'] > span:first-of-type {
    grid-column: 2;
}
.wave-action.secondary {
    background-color: color-mix(in srgb, var(--room-tint) 26%, white);
}
.wave-action.compact {
    font-size: 0.8125rem;
    min-height: 2.125rem;
    padding: 0.25rem 0.3rem 0.25rem 0.8rem;
    gap: 0.55rem;
}
.crest {
    position: absolute;
    bottom: -1px;
    left: 8%;
    color: var(--room-accent);
    height: 34%;
    width: 112%;
    transition: transform 0.55s ease-out;
    pointer-events: none;
}
.action-icon {
    display: grid;
    place-items: center;
    position: relative;
    flex-shrink: 0;
    border-radius: 50%;
    background: white;
    color: var(--room-accent);
    width: 2.15em;
    height: 2.15em;
}
.compact .action-icon {
    height: 1.4rem;
    width: 1.4rem;
}
.action-icon svg {
    transition: transform 0.25s;
}
.wave-action:disabled {
    opacity: 0.6;
    cursor: wait;
}
.wave-action:not(:disabled):hover,
.wave-action:focus-visible {
    background-color: var(--room-tint);
    border-color: var(--room-accent);
}
.wave-action:focus-visible {
    outline: 2px solid var(--room-accent);
    outline-offset: 2px;
}
@media (prefers-reduced-motion: no-preference) {
    .wave-action:hover .crest {
        transform: translateX(-22%);
    }
    .wave-action:hover:not(.compact) .action-icon svg {
        transform: translateX(2px);
    }
}
@media (max-width: 63.99rem) {
    .wave-action.compact {
        min-height: 2.75rem;
        padding-inline: 0.9rem 0.55rem;
    }
}
</style>
