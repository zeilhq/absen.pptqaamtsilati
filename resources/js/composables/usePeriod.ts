import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { MONTHS } from '@/lib/format';

export interface PeriodInfo {
    mode: 'monthly' | 'yearly';
    month: number;
    year: number;
    label: string;
}

export function usePeriod() {
    const page = usePage();
    const period = computed<PeriodInfo>(
        () =>
            (page.props.period as PeriodInfo | undefined) ?? {
                mode: 'monthly',
                month: new Date().getMonth() + 1,
                year: new Date().getFullYear(),
                label: '',
            },
    );

    const currentYear = new Date().getFullYear();
    const years = Array.from({ length: 7 }, (_, i) => currentYear + 2 - i);

    /**
     * Terapkan periode baru ke query URL (mempertahankan filter lain seperti date/group).
     */
    function apply(next: Partial<PeriodInfo>) {
        const merged: PeriodInfo = { ...period.value, ...next };
        const params = new URLSearchParams(window.location.search);
        params.set('period', merged.mode);
        params.set('month', String(merged.month));
        params.set('year', String(merged.year));

        router.get(`${window.location.pathname}?${params.toString()}`, {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function setMode(mode: 'monthly' | 'yearly') {
        if (mode !== period.value.mode) {
            apply({ mode });
        }
    }

    function setMonth(month: number) {
        apply({ month });
    }

    function setYear(year: number) {
        apply({ year });
    }

    return { period, years, months: MONTHS, apply, setMode, setMonth, setYear };
}
