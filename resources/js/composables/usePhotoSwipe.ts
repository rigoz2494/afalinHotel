export function usePhotoSwipe(step: (direction: 1 | -1) => void) {
    let start: Touch | undefined;
    return {
        touchstart(event: TouchEvent) {
            start =
                event.touches.length === 1 &&
                !(event.target instanceof HTMLVideoElement)
                    ? event.touches[0]
                    : undefined;
        },
        touchcancel() {
            start = undefined;
        },
        touchend(event: TouchEvent) {
            const origin = start;
            start = undefined;
            if (!origin || event.touches.length) return;
            const end = event.changedTouches[0];
            const dx = end.clientX - origin.clientX;
            if (
                Math.abs(dx) > 48 &&
                Math.abs(dx) > 1.6 * Math.abs(end.clientY - origin.clientY)
            )
                step(dx < 0 ? 1 : -1);
        },
    };
}
