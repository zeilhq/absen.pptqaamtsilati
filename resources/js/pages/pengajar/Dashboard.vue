<script setup lang="ts">
import { computed, type Component } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BookOpen,
    CalendarClock,
    ChevronRight,
    ClipboardList,
    Clock,
    FileText,
    GraduationCap,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import GreetingBanner from '@/components/GreetingBanner.vue';
import { formatNumber, formatPercent, todayString } from '@/lib/format';
import type { AttendanceStats, TrendBucket } from '@/lib/types';
import pengajarRoutes from '@/routes/pengajar';

interface GroupRow {
    id: number;
    name: string;
    academic_group: string | null;
    students_count: number;
}

const props = defineProps<{
    period: { mode: string; month: number; year: number; label: string };
    trendFilter?: { mode: 'yearly' | 'monthly'; year: number; month: number };
    studentStats: AttendanceStats;
    todayStudentStats?: { hadir: number; total: number; hadir_percentage: number };
    yearlyStudentTrend: TrendBucket[];
    groups: GroupRow[];
    alfaStudents: Array<{ student_id: number; name: string; nis: string; total: number }>;
    todaySchedules: Array<{ id: number; time: string; academic: string | null }>;
    unrecordedToday: Array<{ teaching_group: string; time: string; students_count: number }>;
    counts: { groups: number; students: number; schedules_today: number; unrecorded_today: number };
}>();

const page = usePage();
const authUser = computed(
    () =>
        (page.props.auth as { user?: { name?: string; photo_url?: string | null } } | undefined)
            ?.user,
);
const userName = computed(() => authUser.value?.name ?? 'Pengajar');
const userPhotoUrl = computed(() => authUser.value?.photo_url ?? null);
const userInitials = computed(() =>
    userName.value
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join(''),
);
const timeGreeting = computed(() => {
    const h = new Date().getHours();
    if (h < 11) {
        return 'Selamat pagi';
    }
    if (h < 15) {
        return 'Selamat siang';
    }
    if (h < 18) {
        return 'Selamat sore';
    }
    return 'Selamat malam';
});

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
    updateTrendFilter('monthly', trendYear.value, Number(raw));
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
        href: pengajarRoutes.studentAttendance.index.url(),
    },
    {
        label: 'Kelompok Saya',
        value: formatNumber(props.counts.groups),
        suffix: 'kelompok',
        hint: `${formatNumber(props.counts.students)} santri total`,
        pill: 'Halaqah',
        pillTone: 'info',
        icon: BookOpen,
        href: pengajarRoutes.studentAttendance.index.url(),
    },
    {
        label: 'Sesi KBM Hari Ini',
        value: formatNumber(props.counts.schedules_today),
        suffix: 'sesi',
        hint: 'Jadwal efektif hari ini',
        pill: 'hari ini',
        pillTone: 'neutral',
        icon: CalendarClock,
        href: pengajarRoutes.studentAttendance.index.url(),
    },
    {
        label: 'Belum Diabsen',
        value: formatNumber(props.counts.unrecorded_today),
        suffix: 'sesi',
        hint: 'Melewati jam selesai hari ini',
        pill: 'hari ini',
        pillTone: 'neutral',
        icon: Clock,
        href: pengajarRoutes.studentAttendance.index.url(),
    },
]);

const trendTotals = computed(() =>
    props.yearlyStudentTrend.reduce(
        (acc, b) => ({
            hadir: acc.hadir + b.hadir,
            alfa: acc.alfa + b.alfa,
            izin: acc.izin + b.izin,
        }),
        { hadir: 0, alfa: 0, izin: 0 },
    ),
);

const maxBar = computed(() =>
    Math.max(1, ...props.yearlyStudentTrend.map((b) => b.hadir + b.alfa + b.izin)),
);
const barHeight = (bucket: TrendBucket) =>
    Math.round(((bucket.hadir + bucket.alfa + bucket.izin) / maxBar.value) * 100);

const RADIUS = 54;
const CIRC = 2 * Math.PI * RADIUS;

const studentDonut = computed(() => {
    const s = props.studentStats.summary;
    const total = Math.max(s.total, 1);
    const hadir = (s.hadir / total) * CIRC;
    const alfa = (s.alfa / total) * CIRC;
    const izin = (s.izin / total) * CIRC;

    return [
        { label: 'Hadir', count: s.hadir, value: hadir, offset: 0, color: 'var(--hadir)' },
        { label: 'Alfa', count: s.alfa, value: alfa, offset: -hadir, color: 'var(--alfa)' },
        {
            label: 'Izin',
            count: s.izin,
            value: izin,
            offset: -(hadir + alfa),
            color: 'var(--izin)',
        },
    ];
});

function attendanceUrl(groupId: number): string {
    return pengajarRoutes.studentAttendance.index.url({
        query: { teaching_group_id: groupId, date: todayString() },
    });
}
</script>

<template>
    <AppShell title="Dashboard Pengajar">
        <div :key="period.label" class="space-y-4">
            <!-- Greeting Box -->
            <GreetingBanner
                role-label="Pengajar"
                subtitle="Catat kehadiran & perkembangan hafalan santri tepat waktu."
                :period-label="period.label"
            >
                <template #actions>
                    <Link
                        :href="pengajarRoutes.reports.index.url()"
                        class="inline-flex h-10 items-center gap-2 rounded-xl px-3.5 text-xs font-semibold transition-all hover:-translate-y-0.5 active:translate-y-0 active:scale-[0.98]"
                        style="
                            background: color-mix(in srgb, var(--invert-ink) 12%, transparent);
                            border: 1px solid color-mix(in srgb, var(--invert-ink) 28%, transparent);
                            color: var(--invert-ink);
                        "
                    >
                        <FileText class="h-4 w-4" /> Laporan PDF
                    </Link>
                    <Link
                        :href="pengajarRoutes.studentAttendance.index.url()"
                        class="inline-flex h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold shadow-[0_6px_16px_rgba(0,0,0,0.28)] transition-all hover:-translate-y-0.5 hover:shadow-[0_8px_20px_rgba(0,0,0,0.34)] active:translate-y-0 active:scale-[0.98]"
                        style="background: var(--surface); color: var(--ink)"
                    >
                        <ClipboardList class="h-4 w-4" /> Absensi Santri
                    </Link>
                </template>
            </GreetingBanner>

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
                    class="card card-pad card-enter flex flex-col justify-between gap-4"
                    style="--delay: 120ms"
                >
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display text-base font-bold tracking-tight text-ink">
                                Tren Kehadiran Santri
                                {{
                                    trendMode === 'monthly'
                                        ? `${MONTH_OPTIONS.find((m) => m.value === trendMonth)?.label ?? ''} ${trendYear}`
                                        : trendYear
                                }}
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                Total {{ formatNumber(trendTotals.hadir) }} hadir •
                                {{ formatNumber(trendTotals.alfa) }} alfa •
                                {{ formatNumber(trendTotals.izin) }} izin
                            </p>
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
                    </header>

                    <div class="flex h-[190px] items-end gap-1 pt-4">
                        <div
                            v-for="bucket in yearlyStudentTrend"
                            :key="bucket.key"
                            class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5"
                            :title="`${bucket.label}: H ${bucket.hadir}, A ${bucket.alfa}, I ${bucket.izin}`"
                        >
                            <div
                                class="flex w-full max-w-[28px] flex-col justify-end overflow-hidden rounded-t-[6px] bg-[color:var(--surface-2)] transition-[height] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                :style="{ height: `${Math.max(barHeight(bucket), 4)}%` }"
                            >
                                <div
                                    class="w-full transition-[height] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :style="{
                                        height: `${bucket.hadir + bucket.alfa + bucket.izin ? (bucket.izin / (bucket.hadir + bucket.alfa + bucket.izin)) * 100 : 0}%`,
                                        background: 'var(--izin)',
                                    }"
                                />
                                <div
                                    class="w-full transition-[height] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :style="{
                                        height: `${bucket.hadir + bucket.alfa + bucket.izin ? (bucket.alfa / (bucket.hadir + bucket.alfa + bucket.izin)) * 100 : 0}%`,
                                        background: 'var(--alfa)',
                                    }"
                                />
                                <div
                                    class="w-full transition-[height] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :style="{
                                        height: `${bucket.hadir + bucket.alfa + bucket.izin ? (bucket.hadir / (bucket.hadir + bucket.alfa + bucket.izin)) * 100 : 0}%`,
                                        background: 'var(--hadir)',
                                    }"
                                />
                            </div>
                            <span class="mono truncate text-[10px] text-muted">{{
                                bucket.label
                            }}</span>
                        </div>
                    </div>
                </section>

                <!-- Right stacked column -->
                <div class="flex flex-col gap-4">
                    <!-- Inverted highlight card -->
                    <section
                        class="card-enter rounded-[var(--radius-lg)] p-5"
                        style="
                            background: var(--invert-bg);
                            color: var(--invert-ink);
                            --delay: 150ms;
                        "
                    >
                        <h2 class="font-display text-base font-bold tracking-tight">
                            Ringkasan Santri
                        </h2>
                        <p class="mt-0.5 text-xs opacity-70">Periode {{ period.label }}</p>
                        <p
                            class="font-display mt-3 text-[36px] leading-none font-bold tracking-[-0.03em]"
                        >
                            {{ formatPercent(studentStats.summary.hadir_percentage) }}
                        </p>
                        <div class="mt-4 grid grid-cols-3 gap-2 border-t border-current/15 pt-3">
                            <div>
                                <p class="text-[10px] uppercase opacity-70">Hadir</p>
                                <p class="mono text-sm font-bold">
                                    {{ formatNumber(studentStats.summary.hadir) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase opacity-70">Alfa</p>
                                <p class="mono text-sm font-bold">
                                    {{ formatNumber(studentStats.summary.alfa) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase opacity-70">Izin</p>
                                <p class="mono text-sm font-bold">
                                    {{ formatNumber(studentStats.summary.izin) }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Horalo Donut Card -->
                    <section class="card card-pad card-enter" style="--delay: 185ms">
                        <header class="mb-4">
                            <h2 class="font-display text-base font-bold tracking-tight text-ink">
                                Proporsi Kehadiran
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">Periode {{ period.label }}</p>
                        </header>
                        <div class="flex items-center gap-5">
                            <div class="relative h-[132px] w-[132px] shrink-0">
                                <svg
                                    viewBox="0 0 140 140"
                                    class="h-full w-full -rotate-90"
                                    role="img"
                                    aria-label="Persentase kehadiran santri"
                                >
                                    <circle
                                        cx="70"
                                        cy="70"
                                        :r="RADIUS"
                                        fill="none"
                                        stroke="var(--line)"
                                        stroke-width="15"
                                    />
                                    <circle
                                        v-for="seg in studentDonut"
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
                                    <span class="mono text-lg leading-none font-bold text-ink">
                                        {{
                                            studentStats.summary.total > 0
                                                ? formatPercent(
                                                      studentStats.summary.hadir_percentage,
                                                  )
                                                : '—'
                                        }}
                                    </span>
                                    <span class="mt-0.5 text-[10px] text-muted">hadir</span>
                                </div>
                            </div>
                            <ul class="min-w-0 flex-1 space-y-2.5 text-xs">
                                <li
                                    v-for="seg in studentDonut"
                                    :key="seg.label"
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span class="flex items-center gap-2 text-muted">
                                        <span
                                            class="h-2.5 w-2.5 rounded-full"
                                            :style="{ background: seg.color }"
                                        />
                                        {{ seg.label }}
                                    </span>
                                    <span class="mono font-bold text-ink">{{ seg.count }}</span>
                                </li>
                            </ul>
                        </div>
                    </section>
                </div>
            </div>

            <!-- Row 3: 3-column operational summary -->
            <div class="grid gap-4 xl:grid-cols-3">
                <!-- My teaching groups -->
                <section class="card card-pad card-enter" style="--delay: 220ms">
                    <header class="mb-2 flex items-start justify-between gap-2">
                        <div>
                            <h2 class="section-title flex items-center gap-2">
                                <BookOpen class="h-4 w-4 text-accent" /> Kelompok Saya
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ counts.groups }} kelompok • {{ counts.students }} santri
                            </p>
                        </div>
                        <Link
                            :href="pengajarRoutes.studentAttendance.index.url()"
                            class="btn btn-ghost btn-sm"
                        >
                            Absen <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </header>

                    <div v-if="groups.length === 0" class="py-8 text-center text-xs text-muted">
                        Belum ada kelompok yang ditetapkan untuk Anda.
                    </div>
                    <ul v-else class="divide-y divide-[color:var(--line)]">
                        <li
                            v-for="group in groups"
                            :key="group.id"
                            class="flex items-center justify-between gap-3 py-2.5"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">
                                    {{ group.name }}
                                </p>
                                <p class="text-[11px] text-muted">
                                    {{ group.academic_group ?? 'Umum' }} •
                                    {{ group.students_count }}
                                    santri
                                </p>
                            </div>
                            <Link :href="attendanceUrl(group.id)" class="btn btn-outline btn-sm">
                                Absen
                            </Link>
                        </li>
                    </ul>
                </section>

                <!-- Alfa students -->
                <section class="card card-pad card-enter" style="--delay: 255ms">
                    <header class="mb-2 flex items-start justify-between gap-2">
                        <div>
                            <h2 class="section-title flex items-center gap-2">
                                <AlertTriangle class="h-4 w-4 text-alfa" /> Santri Sering Alfa
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">Periode {{ period.label }}</p>
                        </div>
                        <Link
                            :href="pengajarRoutes.reports.index.url()"
                            class="btn btn-ghost btn-sm"
                        >
                            Rekap <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </header>

                    <div
                        v-if="alfaStudents.length === 0"
                        class="py-8 text-center text-xs text-muted"
                    >
                        Tidak ada catatan alfa pada periode ini.
                    </div>
                    <ol v-else class="divide-y divide-[color:var(--line)]">
                        <li
                            v-for="(row, index) in alfaStudents"
                            :key="row.student_id"
                            class="flex items-center gap-3 py-2.5"
                        >
                            <span
                                class="mono flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-alfa-soft text-xs font-bold text-alfa-ink"
                                >{{ index + 1 }}</span
                            >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">
                                    {{ row.name }}
                                </p>
                                <p class="mono text-[11px] text-muted">{{ row.nis }}</p>
                            </div>
                            <span class="chip chip-alfa !py-0.5 !text-[10px]">
                                {{ row.total }}× alfa
                            </span>
                        </li>
                    </ol>
                </section>

                <!-- Today's KBM & unrecorded -->
                <section class="card card-pad card-enter" style="--delay: 290ms">
                    <header class="mb-2 flex items-start justify-between gap-2">
                        <div>
                            <h2 class="section-title flex items-center gap-2">
                                <CalendarClock class="h-4 w-4 text-izin" /> Jadwal KBM Hari Ini
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ counts.schedules_today }} sesi terjadwal •
                                {{ counts.unrecorded_today }} belum diabsen
                            </p>
                        </div>
                        <Link
                            :href="pengajarRoutes.studentAttendance.index.url()"
                            class="btn btn-ghost btn-sm"
                        >
                            Input <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </header>

                    <div
                        v-if="todaySchedules.length === 0"
                        class="py-8 text-center text-xs text-muted"
                    >
                        Tidak ada jadwal KBM untuk Anda hari ini.
                    </div>
                    <ul v-else class="space-y-2">
                        <li
                            v-for="slot in todaySchedules"
                            :key="slot.id"
                            class="flex items-center justify-between gap-2 rounded-xl bg-[color:var(--surface-2)] px-3 py-2"
                        >
                            <span class="mono text-sm font-bold text-ink">{{ slot.time }} WIB</span>
                            <span class="chip chip-neutral !py-0.5 !text-[10px]">{{
                                slot.academic ?? 'Tanpa akademik'
                            }}</span>
                        </li>
                    </ul>

                    <div
                        v-if="unrecordedToday.length > 0"
                        class="mt-3 rounded-xl border border-izin/30 bg-izin-soft px-3 py-2.5"
                    >
                        <p class="flex items-center gap-1.5 text-xs font-bold text-izin-ink">
                            <AlertTriangle class="h-3.5 w-3.5" /> Belum diabsen:
                        </p>
                        <ul class="mt-1.5 space-y-1 text-xs text-izin-ink">
                            <li
                                v-for="(session, index) in unrecordedToday"
                                :key="index"
                                class="flex items-center justify-between gap-2"
                            >
                                <span class="truncate font-medium">{{
                                    session.teaching_group
                                }}</span>
                                <span class="mono shrink-0 text-[11px]">
                                    <Users class="inline h-3 w-3" /> {{ session.students_count }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </section>
            </div>
        </div>
    </AppShell>
</template>
