<script setup lang="ts">
import { computed, ref, type Component } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CalendarClock,
    CalendarOff,
    ChevronRight,
    ClipboardCheck,
    ClipboardList,
    FileText,
    GraduationCap,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import { formatNumber, formatPercent } from '@/lib/format';
import type { AttendanceStats as Stats, TrendBucket } from '@/lib/types';
import adminRoutes from '@/routes/admin';

interface AlfaRow {
    student_id: number;
    name: string;
    nis: string;
    total: number;
}
interface TeacherAlfaRow {
    teacher_id: number;
    name: string;
    username: string;
    total: number;
}

const props = defineProps<{
    period: { mode: string; month: number; year: number; label: string };
    trendFilter?: { mode: 'yearly' | 'monthly'; year: number; month: number };
    studentStats: Stats;
    teacherStats: Stats;
    todayStudentStats?: { hadir: number; total: number; hadir_percentage: number };
    todayTeacherStats?: { hadir: number; total: number; hadir_percentage: number };
    yearlyStudentTrend: TrendBucket[];
    yearlyTeacherTrend: TrendBucket[];
    counts: {
        teachers: number;
        students: number;
        academic_groups: number;
        teaching_groups: number;
        pending_leaves: number;
        schedules: number;
        holidays?: number;
    };
    topAlfa: AlfaRow[];
    teacherAlfa: TeacherAlfaRow[];
    scheduleSummary: Array<{
        id: number;
        name: string;
        slots: Array<{ id: number; day: string; time: string }>;
    }>;
    groupsSummary: Array<{
        id: number;
        name: string;
        teacher?: string | null;
        students_count: number;
    }>;
}>();

const chartMode = ref<'all' | 'student' | 'teacher'>('all');

const MONTH_OPTIONS = [
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
];

const trendMode = computed(() => props.trendFilter?.mode ?? 'yearly');
const trendYear = computed(() => props.trendFilter?.year ?? props.period.year);
const trendMonth = computed(() => props.trendFilter?.month ?? props.period.month);
const trendYears = computed(() => {
    const base = new Date().getFullYear();
    return [base - 2, base - 1, base, base + 1];
});

function updateTrendFilter(nextMode: 'yearly' | 'monthly', nextYear: number, nextMonth: number) {
    const params = new URLSearchParams(window.location.search);
    params.set('trend_mode', nextMode);
    params.set('trend_year', String(nextYear));
    params.set('trend_month', String(nextMonth));
    router.get(
        `${window.location.pathname}?${params.toString()}`,
        {},
        {
            preserveState: true,
            preserveScroll: true,
        },
    );
}

function onTrendYearChange(event: Event) {
    const y = Number((event.target as HTMLSelectElement).value);
    updateTrendFilter(trendMode.value, y, trendMonth.value);
}

function onTrendMonthChange(event: Event) {
    const raw = (event.target as HTMLSelectElement).value;
    if (raw === 'yearly') {
        updateTrendFilter('yearly', trendYear.value, trendMonth.value);
    } else {
        updateTrendFilter('monthly', trendYear.value, Number(raw));
    }
}

const shortcuts = computed<
    Array<{
        label: string;
        value: string;
        suffix?: string;
        hint: string;
        pill?: string;
        pillTone: 'ok' | 'info' | 'neutral';
        icon: Component;
        href: string;
    }>
>(() => [
    {
        label: 'Kehadiran Santri',
        value: formatPercent(props.todayStudentStats?.hadir_percentage ?? 0),
        hint: `${formatNumber(props.todayStudentStats?.hadir ?? 0)} hadir hari ini`,
        pill: `${formatNumber(props.todayStudentStats?.total ?? 0)} cat`,
        pillTone: 'ok',
        icon: GraduationCap,
        href: adminRoutes.attendance.index.url(),
    },
    {
        label: 'Kehadiran Pengajar',
        value: formatPercent(props.todayTeacherStats?.hadir_percentage ?? 0),
        hint: `${formatNumber(props.todayTeacherStats?.hadir ?? 0)} hadir hari ini`,
        pill: `${formatNumber(props.todayTeacherStats?.total ?? 0)} cat`,
        pillTone: 'ok',
        icon: UserCheck,
        href: adminRoutes.teachers.index.url(),
    },
    {
        label: 'Hari Libur',
        value: formatNumber(props.counts.holidays ?? 0),
        suffix: 'hari',
        hint: 'Dihitung per hari libur',
        pill: 'periode ini',
        pillTone: 'neutral',
        icon: CalendarOff,
        href: adminRoutes.attendance.index.url(),
    },
    {
        label: 'Santri Aktif',
        value: formatNumber(props.counts.students),
        suffix: 'santri',
        hint: 'Terdaftar di database',
        pill: `${props.counts.schedules} KBM`,
        pillTone: 'neutral',
        icon: ClipboardCheck,
        href: adminRoutes.students.index.url(),
    },
]);

const RADIUS = 54;
const CIRC = 2 * Math.PI * RADIUS;

function donutSegments(stats: Stats) {
    const s = stats.summary;
    const total = Math.max(s.total, 1);
    const hadir = (s.hadir / total) * CIRC;
    const alfa = (s.alfa / total) * CIRC;
    return [
        {
            value: hadir,
            color: 'var(--ink)',
            offset: 0,
            label: 'Hadir',
            count: s.hadir,
            pct: s.hadir_percentage,
        },
        {
            value: alfa,
            color: 'var(--alfa)',
            offset: -hadir,
            label: 'Alfa',
            count: s.alfa,
            pct: s.alfa_percentage,
        },
        {
            value: Math.max(CIRC - hadir - alfa, 0),
            color: 'var(--muted)',
            offset: -(hadir + alfa),
            label: 'Izin',
            count: s.izin,
            pct: s.izin_percentage,
        },
    ];
}

const teacherDonut = computed(() => donutSegments(props.teacherStats));

const activeTrend = computed(() => {
    if (chartMode.value === 'student') {
        return props.yearlyStudentTrend;
    }
    if (chartMode.value === 'teacher') {
        return props.yearlyTeacherTrend;
    }
    return props.yearlyStudentTrend.map((b, i) => {
        const t = props.yearlyTeacherTrend[i] ?? { hadir: 0, alfa: 0, izin: 0 };
        return {
            key: b.key,
            label: b.label,
            hadir: b.hadir + t.hadir,
            alfa: b.alfa + t.alfa,
            izin: b.izin + t.izin,
        };
    });
});

const trendTotals = computed(() =>
    activeTrend.value.reduce(
        (acc, b) => ({
            hadir: acc.hadir + b.hadir,
            alfa: acc.alfa + b.alfa,
            izin: acc.izin + b.izin,
        }),
        { hadir: 0, alfa: 0, izin: 0 },
    ),
);

const maxBar = computed(() =>
    Math.max(1, ...activeTrend.value.map((b) => b.hadir + b.alfa + b.izin)),
);
const barHeight = (bucket: TrendBucket) =>
    Math.round(((bucket.hadir + bucket.alfa + bucket.izin) / maxBar.value) * 100);

const maxGroupStudents = computed(() =>
    Math.max(1, ...props.groupsSummary.map((g) => g.students_count)),
);

const compactSchedules = computed(() =>
    props.scheduleSummary.map((academic) => {
        const times = Array.from(new Set(academic.slots.map((s) => s.time))).sort();
        return {
            id: academic.id,
            name: academic.name,
            times,
        };
    }),
);

function initials(name: string) {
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
        title="Dashboard Admin"
        :subtitle="`Ringkasan kehadiran & operasional • ${period.label} • ${counts.students} santri aktif`"
    >
        <template #actions>
            <Link :href="adminRoutes.reports.index.url()" class="btn btn-outline">
                <FileText class="h-4 w-4" /> Laporan Rekap
            </Link>
            <Link :href="adminRoutes.attendance.index.url()" class="btn btn-primary">
                <ClipboardList class="h-4 w-4" /> Input Absensi
            </Link>
        </template>

        <div :key="period.label" class="space-y-4">
            <!-- Row 1: 4 Horalo KPI cards -->
            <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <Link
                    v-for="(card, index) in shortcuts"
                    :key="card.label"
                    :href="card.href"
                    class="card card-enter flex flex-col gap-1.5 px-[18px] py-4 transition hover:-translate-y-0.5 hover:border-[color:var(--ink)]/20"
                    :style="{ '--delay': `${index * 45}ms` }"
                >
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted">
                        <component :is="card.icon" class="h-[15px] w-[15px] shrink-0" />
                        <span>{{ card.label }}</span>
                    </span>
                    <p
                        class="font-display text-[clamp(24px,2.4vw,30px)] leading-[1.1] font-bold tracking-[-0.03em] text-ink"
                    >
                        {{ card.value
                        }}<span
                            v-if="card.suffix"
                            class="ml-1 text-[13px] font-semibold tracking-normal text-muted"
                            >{{ card.suffix }}</span
                        >
                    </p>
                    <div class="mono flex items-center gap-2 text-[10.5px] text-muted">
                        <span
                            v-if="card.pill"
                            class="rounded-full px-2 py-0.5 font-bold"
                            :class="
                                card.pillTone === 'ok'
                                    ? 'chip-ok'
                                    : card.pillTone === 'info'
                                      ? 'chip-info'
                                      : 'chip-neutral'
                            "
                        >
                            {{ card.pill }}
                        </span>
                        <span class="truncate">{{ card.hint }}</span>
                    </div>
                </Link>
            </div>

            <!-- Row 2: Horalo asymmetric split (1.7fr chart + 1fr stacked invert card & donut) -->
            <div class="grid gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(320px,1fr)]">
                <!-- Left wide chart card -->
                <section
                    class="card card-pad card-enter flex flex-col justify-between"
                    style="--delay: 110ms"
                >
                    <header class="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display text-base font-bold tracking-tight text-ink">
                                Tren Kehadiran
                                {{
                                    trendMode === 'monthly'
                                        ? `${MONTH_OPTIONS.find((m) => m.value === trendMonth)?.label ?? ''} ${trendYear}`
                                        : trendYear
                                }}
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                {{
                                    trendMode === 'monthly'
                                        ? 'Catatan kehadiran santri & pengajar per hari'
                                        : 'Catatan kehadiran santri & pengajar per bulan'
                                }}
                            </p>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <div class="seg" role="group" aria-label="Dimensi grafik">
                                <button
                                    type="button"
                                    class="seg-btn"
                                    :class="{ 'seg-btn-active': chartMode === 'all' }"
                                    @click="chartMode = 'all'"
                                >
                                    Semua
                                </button>
                                <button
                                    type="button"
                                    class="seg-btn"
                                    :class="{ 'seg-btn-active': chartMode === 'student' }"
                                    @click="chartMode = 'student'"
                                >
                                    Santri
                                </button>
                                <button
                                    type="button"
                                    class="seg-btn"
                                    :class="{ 'seg-btn-active': chartMode === 'teacher' }"
                                    @click="chartMode = 'teacher'"
                                >
                                    Pengajar
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <select
                                    :value="trendYear"
                                    class="select !h-8 !w-[104px] !py-0 !pl-2.5 text-xs"
                                    aria-label="Pilih tahun tren"
                                    @change="onTrendYearChange"
                                >
                                    <option v-for="y in trendYears" :key="y" :value="y">
                                        {{ y }}
                                    </option>
                                </select>
                                <select
                                    v-if="trendMode === 'monthly'"
                                    :value="String(trendMonth)"
                                    class="select !h-8 !w-[120px] !py-0 text-xs"
                                    aria-label="Pilih bulan tren"
                                    @change="onTrendMonthChange"
                                >
                                    <option
                                        v-for="m in MONTH_OPTIONS"
                                        :key="m.value"
                                        :value="String(m.value)"
                                    >
                                        {{ m.label }}
                                    </option>
                                </select>
                                <div class="seg" role="tablist" aria-label="Periode tren">
                                    <button
                                        type="button"
                                        role="tab"
                                        class="seg-btn"
                                        :class="{ 'seg-btn-active': trendMode === 'yearly' }"
                                        @click="updateTrendFilter('yearly', trendYear, trendMonth)"
                                    >
                                        Tahunan
                                    </button>
                                    <button
                                        type="button"
                                        role="tab"
                                        class="seg-btn"
                                        :class="{ 'seg-btn-active': trendMode === 'monthly' }"
                                        @click="updateTrendFilter('monthly', trendYear, trendMonth)"
                                    >
                                        Bulanan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </header>

                    <div
                        class="relative flex h-60 items-end gap-1 border-b border-line pt-4 pb-2"
                        role="img"
                        aria-label="Grafik tren kehadiran"
                    >
                        <div
                            v-for="bucket in activeTrend"
                            :key="bucket.key"
                            class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5"
                            :title="`${bucket.label}: Hadir ${bucket.hadir} • Alfa ${bucket.alfa} • Izin ${bucket.izin}`"
                        >
                            <div
                                class="flex w-full max-w-[26px] flex-col-reverse overflow-hidden rounded-t-[4px] transition-[height,opacity] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:opacity-85"
                                :style="{ height: `${Math.max(barHeight(bucket), 3)}%` }"
                            >
                                <div
                                    class="transition-[height] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :style="{
                                        height: `${(bucket.hadir / Math.max(1, bucket.hadir + bucket.alfa + bucket.izin)) * 100}%`,
                                        background: 'var(--ink)',
                                    }"
                                />
                                <div
                                    class="transition-[height] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :style="{
                                        height: `${(bucket.alfa / Math.max(1, bucket.hadir + bucket.alfa + bucket.izin)) * 100}%`,
                                        background: 'var(--alfa)',
                                    }"
                                />
                                <div
                                    class="transition-[height] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :style="{
                                        height: `${(bucket.izin / Math.max(1, bucket.hadir + bucket.alfa + bucket.izin)) * 100}%`,
                                        background: 'var(--muted)',
                                    }"
                                />
                            </div>
                            <span class="mono truncate text-[9.5px] font-medium text-muted">{{
                                trendMode === 'monthly' ? bucket.label : bucket.label.slice(0, 3)
                            }}</span>
                        </div>
                    </div>

                    <div class="mt-3.5 flex flex-wrap items-center justify-between gap-3">
                        <ul class="flex flex-wrap items-center gap-4 text-xs text-muted">
                            <li class="flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" style="background: var(--ink)" />
                                <span
                                    ><strong class="text-ink">{{
                                        formatNumber(trendTotals.hadir)
                                    }}</strong>
                                    Hadir</span
                                >
                            </li>
                            <li class="flex items-center gap-1.5">
                                <span
                                    class="h-2 w-2 rounded-full"
                                    style="background: var(--alfa)"
                                />
                                <span
                                    ><strong class="text-ink">{{
                                        formatNumber(trendTotals.alfa)
                                    }}</strong>
                                    Alfa</span
                                >
                            </li>
                            <li class="flex items-center gap-1.5">
                                <span
                                    class="h-2 w-2 rounded-full"
                                    style="background: var(--muted)"
                                />
                                <span
                                    ><strong class="text-ink">{{
                                        formatNumber(trendTotals.izin)
                                    }}</strong>
                                    Izin</span
                                >
                            </li>
                        </ul>
                        <span class="mono text-xs text-muted">
                            Total
                            {{
                                formatNumber(
                                    trendTotals.hadir + trendTotals.alfa + trendTotals.izin,
                                )
                            }}
                            catatan
                        </span>
                    </div>
                </section>

                <!-- Right stacked cards -->
                <div class="flex flex-col gap-4">
                    <!-- Horalo Inverted Highlight Card -->
                    <section
                        class="card-enter flex flex-col gap-3 rounded-[16px] p-5"
                        style="
                            --delay: 145ms;
                            background: var(--invert-bg);
                            color: var(--invert-ink);
                            border: 1px solid var(--invert-line);
                        "
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2 class="font-display text-base font-bold tracking-tight">
                                    Ringkasan Santri
                                </h2>
                                <p
                                    class="mt-0.5 flex items-center gap-1.5 text-xs"
                                    style="color: var(--invert-muted)"
                                >
                                    <span class="h-2 w-2 rounded-full bg-emerald-500" />
                                    <span>{{ studentStats.label }}</span>
                                </p>
                            </div>
                            <span
                                class="mono text-xs font-semibold"
                                style="color: var(--invert-muted)"
                            >
                                {{ formatNumber(studentStats.summary.total) }} cat
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <span
                                class="mono text-[32px] leading-none font-bold tracking-[-0.02em]"
                            >
                                {{ formatPercent(studentStats.summary.hadir_percentage) }}
                            </span>
                            <div class="flex items-center gap-2">
                                <Link
                                    :href="adminRoutes.attendance.index.url()"
                                    class="inline-flex h-9 items-center rounded-[9px] px-3.5 text-xs font-bold transition-opacity hover:opacity-90"
                                    style="background: var(--invert-ink); color: var(--invert-bg)"
                                >
                                    Absensi
                                </Link>
                                <Link
                                    :href="adminRoutes.reports.index.url()"
                                    class="inline-flex h-9 items-center rounded-[9px] px-3 text-xs font-semibold transition-opacity hover:opacity-80"
                                    style="
                                        border: 1px solid var(--invert-line);
                                        color: var(--invert-ink);
                                    "
                                >
                                    Rekap
                                </Link>
                            </div>
                        </div>

                        <div
                            class="h-1.5 w-full overflow-hidden rounded-full"
                            style="background: var(--invert-line)"
                        >
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :style="{
                                    width: `${Math.min(studentStats.summary.hadir_percentage, 100)}%`,
                                    background: 'var(--invert-ink)',
                                }"
                            />
                        </div>

                        <div
                            class="mono flex items-center justify-between text-[11px]"
                            style="color: var(--invert-muted)"
                        >
                            <span
                                >Hadir {{ formatNumber(studentStats.summary.hadir) }} • Alfa
                                {{ formatNumber(studentStats.summary.alfa) }}</span
                            >
                            <span>Izin {{ formatNumber(studentStats.summary.izin) }}</span>
                        </div>
                    </section>

                    <!-- Horalo Donut Card -->
                    <section class="card card-pad card-enter" style="--delay: 185ms">
                        <header class="mb-4">
                            <h2 class="font-display text-base font-bold tracking-tight text-ink">
                                Kehadiran Pengajar
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ teacherStats.label }} •
                                {{ formatNumber(teacherStats.summary.total) }} catatan
                            </p>
                        </header>

                        <div class="flex items-center gap-5">
                            <div class="relative h-[142px] w-[142px] shrink-0">
                                <svg
                                    viewBox="0 0 140 140"
                                    class="h-full w-full -rotate-90"
                                    role="img"
                                    aria-label="Donat kehadiran pengajar"
                                >
                                    <circle
                                        cx="70"
                                        cy="70"
                                        :r="RADIUS"
                                        fill="none"
                                        stroke="var(--surface-2)"
                                        stroke-width="15"
                                    />
                                    <circle
                                        v-for="seg in teacherDonut"
                                        :key="seg.label"
                                        cx="70"
                                        cy="70"
                                        :r="RADIUS"
                                        fill="none"
                                        :stroke="seg.color"
                                        stroke-width="15"
                                        :stroke-dasharray="`${seg.value} ${CIRC}`"
                                        :stroke-dashoffset="seg.offset"
                                        stroke-linecap="butt"
                                    />
                                </svg>
                                <div
                                    class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center"
                                >
                                    <b
                                        class="font-display text-[26px] leading-none font-bold tracking-[-0.03em] text-ink"
                                    >
                                        {{ Math.round(teacherStats.summary.hadir_percentage) }}%
                                    </b>
                                    <small class="mt-0.5 text-[11px] text-muted">Hadir</small>
                                </div>
                            </div>

                            <ul class="min-w-0 flex-1 space-y-3">
                                <li
                                    v-for="seg in teacherDonut"
                                    :key="seg.label"
                                    class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-2.5 text-xs"
                                >
                                    <span
                                        class="h-2 w-2 rounded-full"
                                        :style="{ background: seg.color }"
                                    />
                                    <span class="min-w-0 leading-tight">
                                        <b class="block font-semibold text-ink">{{ seg.label }}</b>
                                        <small class="block text-[10.5px] text-muted"
                                            >{{ Math.round(seg.pct) }}% total</small
                                        >
                                    </span>
                                    <em
                                        class="mono text-[11px] font-semibold not-italic text-ink"
                                        >{{ formatNumber(seg.count) }}</em
                                    >
                                </li>
                            </ul>
                        </div>
                    </section>
                </div>
            </div>

            <!-- Row 3: Groups activity + Distribution bars -->
            <div class="grid gap-4 xl:grid-cols-2">
                <!-- Clean divider list -->
                <section class="card card-pad card-enter" style="--delay: 220ms">
                    <header class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display text-base font-bold tracking-tight text-ink">
                                Ringkasan Kelompok & Pengurus
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ counts.teachers }} pengurus •
                                {{ counts.academic_groups }} akademik •
                                {{ counts.teaching_groups }} kelompok
                            </p>
                        </div>
                        <Link :href="adminRoutes.groups.index.url()" class="btn btn-ghost btn-sm">
                            Lihat semua <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </header>

                    <div
                        v-if="groupsSummary.length === 0"
                        class="py-8 text-center text-xs text-muted"
                    >
                        Belum ada kelompok pengajar.
                    </div>
                    <div
                        v-else
                        class="max-h-72 divide-y divide-[color:var(--line)] overflow-y-auto pr-1"
                    >
                        <div
                            v-for="group in groupsSummary"
                            :key="group.id"
                            class="flex items-center gap-3 py-2.5"
                        >
                            <span
                                class="mono flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[color:var(--surface-2)] text-[10px] font-bold text-ink"
                            >
                                {{ initials(group.name) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-ink">
                                    {{ group.name }}
                                </p>
                                <p class="truncate text-[11px] text-muted">
                                    {{ group.teacher ?? 'Belum ada pengajar' }}
                                </p>
                            </div>
                            <span class="chip chip-ok mono">{{ group.students_count }} santri</span>
                        </div>
                    </div>
                </section>

                <!-- Horalo horizontal capsule bars -->
                <section class="card card-pad card-enter" style="--delay: 255ms">
                    <header class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display text-base font-bold tracking-tight text-ink">
                                Distribusi Santri per Kelompok
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ formatNumber(counts.students) }} santri di
                                {{ groupsSummary.length }} kelompok
                            </p>
                        </div>
                    </header>

                    <div
                        v-if="groupsSummary.length === 0"
                        class="py-8 text-center text-xs text-muted"
                    >
                        Belum ada data kelompok.
                    </div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="group in groupsSummary.slice(0, 6)"
                            :key="`bar-${group.id}`"
                            class="grid grid-cols-[minmax(100px,36%)_minmax(0,1fr)_auto] items-center gap-3"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-ink">
                                    {{ group.name }}
                                </p>
                                <p class="truncate text-[10px] text-muted">
                                    {{ group.teacher ?? 'Tanpa pengajar' }}
                                </p>
                            </div>
                            <div
                                class="h-2 overflow-hidden rounded-full bg-[color:var(--surface-2)]"
                            >
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :style="{
                                        width: `${Math.round((group.students_count / maxGroupStudents) * 100)}%`,
                                        background: 'var(--ink)',
                                    }"
                                />
                            </div>
                            <span class="mono text-[11px] font-semibold text-ink">{{
                                group.students_count
                            }}</span>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Row 4: Compact Schedule reminder -->
            <section class="card card-pad card-enter" style="--delay: 290ms">
                <header class="mb-3 flex items-start justify-between gap-3">
                    <div>
                        <h2
                            class="font-display flex items-center gap-2 text-base font-bold tracking-tight text-ink"
                        >
                            <CalendarClock class="h-4 w-4 text-izin" /> Pengingat Jam KBM
                        </h2>
                        <p class="mt-0.5 text-xs text-muted">
                            Ringkasan sesi waktu KBM • detail diatur di menu Jam KBM
                        </p>
                    </div>
                    <Link :href="adminRoutes.schedules.index.url()" class="btn btn-ghost btn-sm">
                        Atur KBM <ChevronRight class="h-3.5 w-3.5" />
                    </Link>
                </header>
                <div
                    v-if="compactSchedules.length === 0"
                    class="py-6 text-center text-xs text-muted"
                >
                    Belum ada akademik.
                </div>
                <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="academic in compactSchedules"
                        :key="academic.id"
                        class="flex items-center justify-between gap-3 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3.5 py-2.5"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-ink">{{ academic.name }}</p>
                            <p
                                v-if="academic.times.length"
                                class="mono mt-0.5 truncate text-[11px] text-muted"
                            >
                                {{ academic.times.join(' • ') }}
                            </p>
                            <p v-else class="mt-0.5 text-[11px] text-muted">Belum ada jam KBM.</p>
                        </div>
                        <span
                            class="chip mono shrink-0 !px-2 !py-0.5 !text-[10px]"
                            :class="academic.times.length ? 'chip-neutral' : 'chip-warn'"
                        >
                            {{ academic.times.length }} sesi
                        </span>
                    </div>
                </div>
            </section>

            <!-- Row 5: Bottom 2-column Sering Alfa -->
            <div class="grid gap-4 xl:grid-cols-2">
                <section class="card card-pad card-enter" style="--delay: 325ms">
                    <header class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h2
                                class="font-display flex items-center gap-2 text-base font-bold tracking-tight text-ink"
                            >
                                Santri Sering Alfa
                                <span class="chip chip-danger !py-0.5 !text-[10px]">min 3×</span>
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">Periode {{ period.label }}</p>
                        </div>
                        <Link :href="adminRoutes.students.index.url()" class="btn btn-ghost btn-sm">
                            Lihat semua <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </header>
                    <div v-if="topAlfa.length === 0" class="py-8 text-center text-xs text-muted">
                        Tidak ada santri dengan alfa ≥ 3× pada periode ini.
                    </div>
                    <ol
                        v-else
                        class="max-h-64 divide-y divide-[color:var(--line)] overflow-y-auto pr-1"
                    >
                        <li
                            v-for="(row, index) in topAlfa"
                            :key="row.student_id"
                            class="flex items-center gap-3 py-2.5"
                        >
                            <span
                                class="mono flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-alfa-soft text-[11px] font-bold text-alfa-ink"
                                >{{ index + 1 }}</span
                            >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-ink">
                                    {{ row.name }}
                                </p>
                                <p class="mono text-[11px] text-muted">{{ row.nis }}</p>
                            </div>
                            <span class="chip chip-danger mono">{{ row.total }}× alfa</span>
                        </li>
                    </ol>
                </section>

                <section class="card card-pad card-enter" style="--delay: 360ms">
                    <header class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h2
                                class="font-display flex items-center gap-2 text-base font-bold tracking-tight text-ink"
                            >
                                Pengajar Sering Alfa
                                <span class="chip chip-danger !py-0.5 !text-[10px]">min 3×</span>
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">Periode {{ period.label }}</p>
                        </div>
                        <Link :href="adminRoutes.teachers.index.url()" class="btn btn-ghost btn-sm">
                            Lihat semua <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </header>
                    <div
                        v-if="teacherAlfa.length === 0"
                        class="py-8 text-center text-xs text-muted"
                    >
                        Tidak ada pengajar dengan alfa ≥ 3× pada periode ini.
                    </div>
                    <ol
                        v-else
                        class="max-h-64 divide-y divide-[color:var(--line)] overflow-y-auto pr-1"
                    >
                        <li
                            v-for="(row, index) in teacherAlfa"
                            :key="row.teacher_id"
                            class="flex items-center gap-3 py-2.5"
                        >
                            <span
                                class="mono flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-alfa-soft text-[11px] font-bold text-alfa-ink"
                                >{{ index + 1 }}</span
                            >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-ink">
                                    {{ row.name }}
                                </p>
                                <p class="mono text-[11px] text-muted">@{{ row.username }}</p>
                            </div>
                            <span class="chip chip-danger mono">{{ row.total }}× alfa</span>
                        </li>
                    </ol>
                </section>
            </div>
        </div>
    </AppShell>
</template>
