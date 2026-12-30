<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Calendar, Search, TrendingDown, TrendingUp } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import SlidingTabs from '@/components/SlidingTabs.vue';
import StatusChip from '@/components/StatusChip.vue';
import { formatDate, formatPercent } from '@/lib/format';

interface DailyPoint {
    date: string;
    hadir: number;
    izin: number;
    alfa: number;
    total: number;
    hadir_percentage: number;
}

interface HistoryRow {
    id: number;
    date: string | null;
    time: string | null;
    status: string;
    status_label: string;
    reason: string | null;
    class_notes?: string | null;
}

interface TeacherRow {
    id: number;
    name: string;
    phone: string | null;
    groups: string[];
    hadir: number;
    izin: number;
    alfa: number;
    total: number;
    hadir_percentage: number;
    calendarDays: Record<string, 'hadir' | 'izin' | 'alfa'>;
    history: HistoryRow[];
}

const props = defineProps<{
    month: string;
    startDate: string;
    endDate: string;
    academics: Array<{ id: number; name: string }>;
    selectedAcademicId: number | null;
    dailyTrend: DailyPoint[];
    summary: {
        teachers: number;
        hadir: number;
        izin: number;
        alfa: number;
        total: number;
        hadir_percentage: number;
    };
    rows: TeacherRow[];
}>();

const selectedMonth = ref(props.month);
const searchQuery = ref('');
const selectedDayIndex = ref<number | null>(null);
const detailModal = ref<{
    teacher: TeacherRow;
    filterDate: string | null;
} | null>(null);

const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const SHORT_MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

function formatShortDate(dateStr: string): string {
    const [, m, d] = dateStr.split('-');
    const monthLabel = SHORT_MONTHS[Number(m) - 1] ?? m;
    return `${Number(d)} ${monthLabel}`;
}

function applyFilters(academicId: number | null = props.selectedAcademicId) {
    const query: Record<string, string | number> = {
        month: selectedMonth.value,
    };
    if (academicId) {
        query.academic_group_id = academicId;
    }
    router.get('/akademik/teacher-monitoring', query, {
        preserveState: true,
        preserveScroll: true,
    });
}

/* Trading chart geometry (matching admin/Groups.vue) */
const CHART_W = 560;
const CHART_H = 160;
const CHART_PAD_X = 24;
const CHART_PAD_Y = 18;

const analysisDaily = computed(() =>
    props.dailyTrend.map((item, idx) => {
        const prev = idx > 0 ? props.dailyTrend[idx - 1] : null;
        const delta = prev ? Number((item.hadir_percentage - prev.hadir_percentage).toFixed(1)) : 0;
        return {
            ...item,
            label: formatShortDate(item.date),
            delta,
            isUp: delta >= 0,
        };
    }),
);

const tradingPoints = computed(() => {
    const rows = analysisDaily.value;
    if (rows.length === 0) {
        return [];
    }
    const plotW = CHART_W - CHART_PAD_X * 2;
    const plotH = CHART_H - CHART_PAD_Y * 2;
    return rows.map((item, idx) => {
        const x = rows.length === 1 ? CHART_W / 2 : CHART_PAD_X + (idx / (rows.length - 1)) * plotW;
        const y = CHART_PAD_Y + ((100 - item.hadir_percentage) / 100) * plotH;
        return { ...item, idx, x, y };
    });
});

const tradingLinePath = computed(() =>
    tradingPoints.value
        .map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
        .join(' '),
);

const tradingAreaPath = computed(() => {
    const pts = tradingPoints.value;
    if (pts.length === 0) {
        return '';
    }
    const baseY = CHART_H - CHART_PAD_Y;
    const line = tradingLinePath.value;
    if (pts.length === 1) {
        return `M ${pts[0].x.toFixed(1)} ${baseY} L ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)} Z`;
    }
    return `${line} L ${pts[pts.length - 1].x.toFixed(1)} ${baseY} L ${pts[0].x.toFixed(1)} ${baseY} Z`;
});

const tradingOverallUp = computed(() => {
    const pts = tradingPoints.value;
    if (pts.length < 2) {
        return true;
    }
    return pts[pts.length - 1].hadir_percentage >= pts[0].hadir_percentage;
});

const activeDayPoint = computed(() => {
    const pts = tradingPoints.value;
    if (pts.length === 0) {
        return null;
    }
    if (selectedDayIndex.value !== null && pts[selectedDayIndex.value]) {
        return pts[selectedDayIndex.value];
    }
    return pts[pts.length - 1];
});

/* Monthly calendar cells skeleton for the selected month */
const monthSkeleton = computed(() => {
    const match = /^(\d{4})-(\d{2})$/.exec(props.month);
    if (!match) {
        return [];
    }
    const year = Number(match[1]);
    const month = Number(match[2]);
    const daysInMonth = new Date(year, month, 0).getDate();
    const firstWeekday = (new Date(year, month - 1, 1).getDay() + 6) % 7;

    const cells: Array<{ key: string; date: string | null; day: number | null }> = [];
    for (let i = 0; i < firstWeekday; i++) {
        cells.push({ key: `pad-${i}`, date: null, day: null });
    }
    for (let day = 1; day <= daysInMonth; day++) {
        const dateKey = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        cells.push({ key: dateKey, date: dateKey, day });
    }
    return cells;
});

const filteredRows = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) {
        return props.rows;
    }
    return props.rows.filter(
        (row) =>
            row.name.toLowerCase().includes(q) ||
            row.groups.some((g) => g.toLowerCase().includes(q)),
    );
});

const modalHistory = computed(() => {
    if (!detailModal.value) {
        return [];
    }
    const { teacher, filterDate } = detailModal.value;
    return filterDate ? teacher.history.filter((h) => h.date === filterDate) : teacher.history;
});

function dayBoxClass(status: 'hadir' | 'izin' | 'alfa' | undefined): string {
    if (status === 'hadir') {
        return 'bg-hadir text-[#0a0a0a] border-transparent font-bold';
    }
    if (status === 'izin') {
        return 'bg-izin text-[#0a0a0a] border-transparent font-bold';
    }
    if (status === 'alfa') {
        return 'bg-alfa text-white border-transparent font-bold';
    }
    return 'border-line bg-[color:var(--surface-2)]/50 text-muted';
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');
}
</script>

<template>
    <AppShell
        title="Evaluasi Absen Pengajar"
        :subtitle="`Statistik trading & kalender kehadiran pengajar (${formatDate(startDate)} – ${formatDate(endDate)})`"
    >
        <template #actions>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Calendar
                        class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-muted"
                    />
                    <input
                        v-model="selectedMonth"
                        type="month"
                        class="input !h-[38px] !w-auto !pl-8 text-xs"
                        aria-label="Pilih bulan evaluasi"
                        @change="applyFilters()"
                    />
                </div>
            </div>
        </template>

        <div class="space-y-4">
            <SlidingTabs
                v-if="academics.length > 1"
                aria-label="Filter akademik"
                :items="[
                    {
                        key: 'all',
                        label: 'Semua Akademik',
                        active: selectedAcademicId === null,
                    },
                    ...academics.map((a) => ({
                        key: a.id,
                        label: a.name,
                        active: selectedAcademicId === a.id,
                    })),
                ]"
                @select="(k) => applyFilters(k === 'all' ? null : Number(k))"
            />

            <!-- Top Trading-style Chart (matching admin/Groups.vue) -->
            <section class="card card-pad space-y-4">
                <header class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold tracking-wider text-muted uppercase">
                            Statistik Kehadiran Pengajar (Trading Harian)
                        </p>
                        <div class="mt-1 flex flex-wrap items-baseline gap-2.5">
                            <span
                                class="font-display text-2xl font-bold text-ink"
                                :class="tradingOverallUp ? 'text-hadir-ink' : 'text-alfa-ink'"
                            >
                                {{ formatPercent(summary.hadir_percentage) }}
                            </span>
                            <span class="chip chip-hadir mono !px-2 !py-0.5 !text-[10px]">
                                {{ summary.hadir }} Hadir
                            </span>
                            <span class="chip chip-izin mono !px-2 !py-0.5 !text-[10px]">
                                {{ summary.izin }} Izin
                            </span>
                            <span class="chip chip-alfa mono !px-2 !py-0.5 !text-[10px]">
                                {{ summary.alfa }} Alfa
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="activeDayPoint"
                        class="rounded-xl border border-line bg-[color:var(--surface-2)]/50 px-3 py-2 text-right text-xs"
                    >
                        <p class="font-bold text-ink">{{ formatDate(activeDayPoint.date) }}</p>
                        <p class="mono mt-0.5 flex items-center justify-end gap-1 text-[11px]">
                            <TrendingUp
                                v-if="activeDayPoint.isUp"
                                class="h-3.5 w-3.5 text-hadir-ink"
                            />
                            <TrendingDown v-else class="h-3.5 w-3.5 text-alfa-ink" />
                            <span>{{ formatPercent(activeDayPoint.hadir_percentage) }}</span>
                            <span class="text-muted">
                                ({{ activeDayPoint.hadir }}H · {{ activeDayPoint.izin }}I ·
                                {{ activeDayPoint.alfa }}A)
                            </span>
                        </p>
                    </div>
                </header>

                <div
                    v-if="tradingPoints.length === 0"
                    class="rounded-xl border border-dashed border-line py-10 text-center text-xs text-muted"
                >
                    Belum ada data absensi pengajar pada bulan ini.
                </div>

                <template v-else>
                    <div class="w-full overflow-hidden">
                        <svg
                            :viewBox="`0 0 ${CHART_W} ${CHART_H}`"
                            class="h-[160px] w-full overflow-visible"
                            role="img"
                            aria-label="Grafik trading kehadiran pengajar harian"
                        >
                            <defs>
                                <linearGradient id="teacherTradingGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop
                                        offset="0%"
                                        :stop-color="
                                            tradingOverallUp ? 'var(--hadir)' : 'var(--alfa)'
                                        "
                                        stop-opacity="0.28"
                                    />
                                    <stop
                                        offset="100%"
                                        :stop-color="
                                            tradingOverallUp ? 'var(--hadir)' : 'var(--alfa)'
                                        "
                                        stop-opacity="0.02"
                                    />
                                </linearGradient>
                            </defs>

                            <g v-for="level in [0, 50, 100]" :key="level">
                                <line
                                    :x1="CHART_PAD_X"
                                    :x2="CHART_W - CHART_PAD_X"
                                    :y1="
                                        CHART_PAD_Y +
                                        ((100 - level) / 100) * (CHART_H - CHART_PAD_Y * 2)
                                    "
                                    :y2="
                                        CHART_PAD_Y +
                                        ((100 - level) / 100) * (CHART_H - CHART_PAD_Y * 2)
                                    "
                                    stroke="var(--line)"
                                    stroke-dasharray="3 3"
                                />
                                <text
                                    x="2"
                                    :y="
                                        CHART_PAD_Y +
                                        ((100 - level) / 100) * (CHART_H - CHART_PAD_Y * 2) +
                                        3
                                    "
                                    class="mono fill-[var(--muted)] text-[9px]"
                                >
                                    {{ level }}%
                                </text>
                            </g>

                            <path :d="tradingAreaPath" fill="url(#teacherTradingGrad)" />
                            <path
                                :d="tradingLinePath"
                                fill="none"
                                :stroke="tradingOverallUp ? 'var(--hadir)' : 'var(--alfa)'"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                            <g
                                v-for="pt in tradingPoints"
                                :key="pt.date"
                                class="cursor-pointer"
                                @click="selectedDayIndex = pt.idx"
                            >
                                <circle
                                    :cx="pt.x"
                                    :cy="pt.y"
                                    :r="activeDayPoint?.idx === pt.idx ? 6 : 4"
                                    :fill="pt.isUp ? 'var(--hadir)' : 'var(--alfa)'"
                                    stroke="var(--surface)"
                                    stroke-width="2"
                                />
                            </g>
                        </svg>
                    </div>

                    <div class="flex gap-2 overflow-x-auto pb-1">
                        <button
                            v-for="pt in tradingPoints"
                            :key="`box-${pt.date}`"
                            type="button"
                            class="min-w-[88px] shrink-0 cursor-pointer rounded-xl border px-3 py-2 text-left transition-colors"
                            :class="
                                activeDayPoint?.idx === pt.idx
                                    ? 'border-[color:var(--accent)] bg-[color:var(--surface)]'
                                    : 'border-line bg-[color:var(--surface)]/60 hover:border-[color:var(--ink)]/25'
                            "
                            @click="selectedDayIndex = pt.idx"
                        >
                            <p class="mono text-[10px] text-muted">{{ pt.label }}</p>
                            <p class="mono mt-0.5 text-xs font-bold text-ink">
                                {{ formatPercent(pt.hadir_percentage) }}
                            </p>
                            <p
                                class="mono text-[10px] font-semibold"
                                :class="pt.isUp ? 'text-hadir-ink' : 'text-alfa-ink'"
                            >
                                {{ pt.delta >= 0 ? `+${pt.delta}` : pt.delta }}%
                            </p>
                        </button>
                    </div>
                </template>
            </section>

            <!-- Search + Legend -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded bg-hadir" /> Hadir
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded bg-izin" /> Izin
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded bg-alfa" /> Alfa
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-muted">
                        <span
                            class="h-3 w-3 rounded border border-line bg-[color:var(--surface-2)]"
                        />
                        Kosong
                    </span>
                </div>

                <div class="relative w-full sm:w-64">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-muted"
                    />
                    <input
                        v-model="searchQuery"
                        type="text"
                        class="input !h-9 !pl-8 text-xs"
                        placeholder="Cari nama pengajar / kelompok…"
                    />
                </div>
            </div>

            <!-- Teacher cards with colored calendar boxes -->
            <div
                v-if="filteredRows.length === 0"
                class="card card-pad py-10 text-center text-xs text-muted"
            >
                Tidak ada pengajar ditemukan.
            </div>

            <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <section v-for="row in filteredRows" :key="row.id" class="card card-pad space-y-3">
                    <button
                        type="button"
                        class="flex w-full cursor-pointer items-center justify-between gap-3 text-left"
                        @click="detailModal = { teacher: row, filterDate: null }"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="mono flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[color:var(--surface-2)] text-[11px] font-bold text-ink"
                            >
                                {{ initials(row.name) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-display text-sm font-bold text-ink">
                                    {{ row.name }}
                                </p>
                                <p class="truncate text-[11px] text-muted">
                                    {{ row.groups.length ? row.groups.join(' · ') : 'Pengajar' }}
                                </p>
                            </div>
                        </div>
                        <span
                            class="chip chip-neutral mono shrink-0 !px-2 !py-0.5 !text-[10.5px] font-bold"
                        >
                            {{ row.total > 0 ? formatPercent(row.hadir_percentage) : '—' }}
                        </span>
                    </button>

                    <!-- Colored calendar boxes -->
                    <div class="space-y-1">
                        <div
                            class="grid grid-cols-7 gap-1 text-center text-[9.5px] font-bold text-muted"
                        >
                            <span v-for="d in WEEKDAYS" :key="d">{{ d }}</span>
                        </div>
                        <div class="grid grid-cols-7 gap-1">
                            <template v-for="cell in monthSkeleton" :key="`${row.id}-${cell.key}`">
                                <div v-if="!cell.date" class="aspect-square" />
                                <button
                                    v-else
                                    type="button"
                                    class="mono flex aspect-square cursor-pointer items-center justify-center rounded-md border text-[10.5px] transition-transform hover:scale-105"
                                    :class="dayBoxClass(row.calendarDays[cell.date])"
                                    :title="`${formatDate(cell.date)}${row.calendarDays[cell.date] ? ` · ${row.calendarDays[cell.date].toUpperCase()}` : ''}`"
                                    @click="detailModal = { teacher: row, filterDate: cell.date }"
                                >
                                    {{ cell.day }}
                                </button>
                            </template>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between border-t border-line pt-2 text-[11px]"
                    >
                        <span class="mono text-hadir-ink font-semibold">{{ row.hadir }}H</span>
                        <span class="mono text-izin-ink font-semibold">{{ row.izin }}I</span>
                        <span class="mono text-alfa-ink font-semibold">{{ row.alfa }}A</span>
                        <button
                            type="button"
                            class="cursor-pointer font-semibold text-muted hover:text-ink"
                            @click="detailModal = { teacher: row, filterDate: null }"
                        >
                            Riwayat →
                        </button>
                    </div>
                </section>
            </div>
        </div>

        <Modal
            :open="detailModal !== null"
            :title="
                detailModal
                    ? `${detailModal.teacher.name}${detailModal.filterDate ? ` — ${formatDate(detailModal.filterDate)}` : ''}`
                    : ''
            "
            max-width="max-w-lg"
            @close="detailModal = null"
        >
            <div v-if="detailModal" class="space-y-3">
                <div v-if="modalHistory.length === 0" class="py-8 text-center text-xs text-muted">
                    Belum ada catatan absensi pada tanggal tersebut.
                </div>
                <ul
                    v-else
                    class="max-h-72 divide-y divide-[color:var(--line)] overflow-y-auto pr-1"
                >
                    <li
                        v-for="item in modalHistory"
                        :key="item.id"
                        class="flex items-start justify-between gap-3 py-2.5"
                    >
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-ink">
                                {{ formatDate(item.date) }}
                                <span v-if="item.time" class="mono text-muted">
                                    · {{ item.time }} WIB
                                </span>
                            </p>
                            <p v-if="item.class_notes" class="mt-1 rounded-lg bg-[color:var(--surface-2)] px-2.5 py-1.5 text-[11px] leading-relaxed text-ink">
                                <span class="font-semibold text-muted">Kondisi kelas:</span>
                                {{ item.class_notes }}
                            </p>
                            <p v-if="item.reason" class="mt-0.5 text-[11px] text-muted">
                                {{ item.status === 'izin' ? 'Alasan izin:' : 'Keterangan:' }}
                                {{ item.reason }}
                            </p>
                        </div>
                        <StatusChip :status="item.status" />
                    </li>
                </ul>
            </div>
        </Modal>
    </AppShell>
</template>
