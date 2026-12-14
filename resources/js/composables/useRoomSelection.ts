import { computed, ref, watch } from 'vue';
import { useBookingBasket } from '@/composables/useBookingBasket';

const preferred = ref<{ roomId: number; number: string } | null>(null);
const selectedRoomNumber = computed(() => preferred.value?.number ?? null);

export function useRoomSelection() {
    const { items } = useBookingBasket();
    const clearPreference = () => {
        preferred.value = null;
    };

    watch(
        () => items.value.map((item) => item.roomId),
        (ids) => {
            if (preferred.value && !ids.includes(preferred.value.roomId))
                clearPreference();
        },
    );

    return { selectedRoomNumber, preferred, clearPreference };
}
