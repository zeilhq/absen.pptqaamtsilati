import { computed, type ComputedRef } from 'vue';

/**
 * Indikator aktif yang meluncur di sidebar/tab. Tinggi item & jarak harus sama
 * dengan item navigasi (mis. h-10 = 40px, gap-1 = 4px).
 */
export function useActiveIndicator(activeIndex: ComputedRef<number>, itemHeight = 40, gap = 4) {
    const indicatorStyle = computed(() => ({
        transform: `translateY(${Math.max(0, activeIndex.value) * (itemHeight + gap)}px)`,
        height: `${itemHeight}px`,
        opacity: activeIndex.value < 0 ? '0' : '1',
    }));

    return { indicatorStyle };
}
