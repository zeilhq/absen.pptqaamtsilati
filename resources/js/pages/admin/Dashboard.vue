<script setup lang="ts">
import { computed, type Component } from 'vue';
import {
    AlertTriangle,
    CalendarClock,
    ClipboardCheck,
    GraduationCap,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import { formatNumber, formatPercent } from '@/lib/format';
import type { AttendanceStats as Stats, TrendBucket } from '@/lib/types';
import adminRoutes from '@/routes/admin';
import scheduleRoutes from '@/routes/admin/schedules';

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
    studentStats: Stats;
    teacherStats: Stats;
    yearlyStudentTrend: TrendBucket[];
    yearlyTeacherTrend: TrendBucket[];
    counts: {
        teachers: number;
        students: number;
        academic_groups: number;
        teaching_groups: number;
        pending_leaves: number;
        schedules: number;
    };
    topAlfa: AlfaRow[];
    teacherAlfa: TeacherAlfaRow[];
    scheduleSummary: Array<{ id: number; name: string; slots: Array<{ id: number; day: string; time: string }> }>;
    groupsSummary: Array<{ id: number; name: string; teacher?: string | null; students_count: number }>;
}>();

const shortcuts = computed<Array<{ label: string; value: number; hint: string; icon: Component; href: string; tone: string }>>(() => [
    { label: 'Kehadiran Santri', value: props.studentStats.summary.hadir_percentage, hint: 'Persentase hadir', icon: GraduationCap, href: adminRoutes.students.index.url(), tone: 'hadir' },
    { label: 'Kehadiran Pengajar', value: props.teacherStats.summary.hadir_percentage, hint: 'Persentase hadir', icon: UserCheck, href: adminRoutes.teachers.index.url(), tone: 'accent' },
    { label: 'Akun Pengurus', value: props.counts.teachers, hint: 'Total akun pengajar & akademik', icon: Users, href: adminRoutes.teachers.index.url(), tone: 'neutral' },
    { label: 'Santri Aktif', value: props.counts.students, hint: 'Terdaftar di database', icon: GraduationCap, href: adminRoutes.students.index.url(), tone: 'izin' },
]);

const RADIUS = 54;
const CIRC = 2 * Math.PI * RADIUS;

function donutSegments(stats: Stats) {
    const s = stats.summary;
    const total = Math.max(s.total, 1);
    const hadir = (s.hadir / total) * CIRC;
    const alfa = (s.alfa / total) * CIRC;
    return [
        { value: hadir, color: 'var(--hadir)', offset: 0, label: 'Hadir', count: s.hadir, pct: s.hadir_percentage },
        { value: alfa, color: 'var(--alfa)', offset: -hadir, label: 'Alfa', count: s.alfa, pct: s.alfa_percentage },
        { value: Math.max(CIRC - hadir - alfa, 0), color: 'var(--izin)', offset: -(hadir + alfa), label: 'Izin', count: s.izin, pct: s.izin_percentage },
    ];
}

const teacherDonut = computed(() => donutSegments(props.teacherStats));
const maxBar = computed(() => {
    const values = [...props.yearlyStudentTrend, ...props.yearlyTeacherTrend].map((b) => b.hadir + b.alfa + b.izin);
    return Math.max(1, ...values);
});
const barHeight = (bucket: TrendBucket) => Math.round(((bucket.hadir + bucket.alfa + bucket.izin) / maxBar.value) * 100);
</script>

<template>
    <AppShell title="Dashboard Admin" :subtitle="`Ringkasan kehadiran & operasional • ${period.label}`">
        <template #actions>
            <span class="chip chip-accent">{{ period.label }}</span>
        </template>

        <div :key="period.label" class="space-y-4">
            <!-- Shortcut cards -->
            <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <a
                    v-for="(card, index) in shortcuts"
                    :key="card.label"
                    :href="card.href"
                    class="card card-pad card-enter group block transition hover:-translate-y-0.5 hover:border-white/15"
                    :style="{ '--delay': `${index * 55}ms` }"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wider text-[#8a8a8a] uppercase">{{ card.label }}</p>
                            <p class="mono mt-2 text-3xl font-extrabold tracking-tight text-ink">
                                {{ card.label.includes('Kehadiran') ? formatPercent(card.value) : formatNumber(card.value) }}
                            </p>
                            <p class="mt-1.5 text-[11px] text-[#8a8a8a]">{{ card.hint }}</p>
                        </div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-[12px] border border-white/8" :style="{ background: 'var(--accent-soft)', color: 'var(--accent-ink)' }">
                            <component :is="card.icon" class="h-5 w-5" />
                        </span>
                    </div>
                </a>
            </div>

            <div v-if="counts.pending_leaves > 0" id="izin-pending" class="flex items-start gap-2 rounded-2xl border border-[#f0a35e]/30 bg-[#3a2a22] px-4 py-3 text-xs leading-relaxed text-[#f6c394]">
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                <p>Ada <strong>{{ counts.pending_leaves }} izin pengajar</strong> yang menunggu ACC. Keputusan diselesaikan Supervisor melalui menu <strong>ACC Izin Pengajar</strong>.</p>
            </div>

            <!-- Attendance stats -->
            <div class="grid gap-4 xl:grid-cols-3">
                <!-- Teacher donut -->
                <section class="card card-pad card-enter" style="--delay: 120ms">
                    <h2 class="section-title flex items-center gap-2"><UserCheck class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Kehadiran Pengajar {{ period.mode === 'yearly' ? 'Tahun Ini' : 'Bulan Ini' }}</h2>
                    <p class="mt-0.5 text-xs text-[#8a8a8a]">{{ teacherStats.label }} • {{ formatNumber(teacherStats.summary.total) }} catatan disetujui</p>

                    <div class="mt-4 flex items-center gap-5">
                        <svg viewBox="0 0 140 140" class="h-32 w-32 shrink-0 -rotate-90" role="img" aria-label="Donat kehadiran pengajar">
                            <circle cx="70" cy="70" :r="RADIUS" fill="none" stroke="var(--surface-2)" stroke-width="16" />
                            <circle
                                v-for="seg in teacherDonut"
                                :key="seg.label"
                                cx="70"
                                cy="70"
                                :r="RADIUS"
                                fill="none"
                                :stroke="seg.color"
                                stroke-width="16"
                                :stroke-dasharray="`${seg.value} ${CIRC}`"
                                :stroke-dashoffset="seg.offset"
                                stroke-linecap="butt"
                            />
                        </svg>
                        <div class="min-w-0 flex-1 space-y-2">
                            <div v-for="seg in teacherDonut" :key="seg.label" class="flex items-center justify-between gap-2 text-xs">
                                <span class="flex items-center gap-2 font-medium text-[#c9c9c4]">
                                    <span class="h-2.5 w-2.5 rounded-full" :style="{ background: seg.color }" /> {{ seg.label }}
                                </span>
                                <span class="mono font-semibold text-ink">{{ formatNumber(seg.count) }} <span class="text-[#8a8a8a]">({{ formatPercent(seg.pct) }})</span></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 border-t border-line pt-3">
                        <p class="text-[11px] font-semibold tracking-wide text-[#8a8a8a] uppercase">Kehadiran Santri — {{ studentStats.label }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                            <span class="chip chip-hadir">Hadir {{ formatNumber(studentStats.summary.hadir) }}</span>
                            <span class="chip chip-alfa">Alfa {{ formatNumber(studentStats.summary.alfa) }}</span>
                            <span class="chip chip-izin">Izin {{ formatNumber(studentStats.summary.izin) }}</span>
                            <span class="chip chip-accent">{{ formatPercent(studentStats.summary.hadir_percentage) }} hadir</span>
                        </div>
                    </div>
                </section>

                <!-- Yearly bars -->
                <section class="card card-pad card-enter xl:col-span-2" style="--delay: 170ms">
                    <h2 class="section-title flex items-center gap-2"><ClipboardCheck class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Tren Bulanan {{ period.year }}</h2>
                    <p class="mt-0.5 text-xs text-[#8a8a8a]">Perbandingan total catatan kehadiran santri & pengajar per bulan</p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div v-for="chart in [{ key: 'student', title: 'Santri', data: yearlyStudentTrend }, { key: 'teacher', title: 'Pengajar', data: yearlyTeacherTrend }]" :key="chart.key">
                            <p class="mb-2 text-xs font-semibold text-[#c9c9c4]">{{ chart.title }}</p>
                            <div class="flex h-36 items-end gap-1.5" role="img" :aria-label="`Grafik bulanan kehadiran ${chart.title}`">
                                <div v-for="bucket in chart.data" :key="bucket.key" class="group flex h-full flex-1 flex-col items-center justify-end gap-1" :title="`${bucket.label}: Hadir ${bucket.hadir} • Alfa ${bucket.alfa} • Izin ${bucket.izin}`">
                                    <div class="flex w-full max-w-6 flex-col-reverse overflow-hidden rounded-t-md" :style="{ height: `${Math.max(barHeight(bucket), 2)}%` }">
                                        <div :style="{ height: `${(bucket.hadir / Math.max(1, bucket.hadir + bucket.alfa + bucket.izin)) * 100}%`, background: 'var(--hadir)' }" />
                                        <div :style="{ height: `${(bucket.alfa / Math.max(1, bucket.hadir + bucket.alfa + bucket.izin)) * 100}%`, background: 'var(--alfa)' }" />
                                        <div :style="{ height: `${(bucket.izin / Math.max(1, bucket.hadir + bucket.alfa + bucket.izin)) * 100}%`, background: 'var(--izin)' }" />
                                    </div>
                                    <span class="text-[9px] font-medium text-[#8a8a8a]">{{ bucket.label.slice(0, 3) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-3 text-[11px] text-[#8a8a8a]">
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full" style="background: var(--hadir)" /> Hadir</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full" style="background: var(--alfa)" /> Alfa</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full" style="background: var(--izin)" /> Izin</span>
                    </div>
                </section>
            </div>

            <!-- Schedule per academic + groups (Section 3) -->
            <div class="grid gap-4 xl:grid-cols-3">
                <section class="card card-pad card-enter xl:col-span-2" style="--delay: 220ms">
                    <h2 class="section-title flex items-center gap-2"><CalendarClock class="h-4 w-4 text-izin" /> Jam KBM per Akademik</h2>
                    <p class="mt-0.5 text-xs text-[#8a8a8a]">Ringkasan jadwal KBM masing-masing akademik</p>
                    <div v-if="scheduleSummary.length === 0" class="py-8 text-center text-xs text-[#8a8a8a]">Belum ada akademik.</div>
                    <div v-else class="mt-3 grid gap-2 sm:grid-cols-2">
                        <div v-for="academic in scheduleSummary" :key="academic.id" class="rounded-xl border border-line bg-[color:var(--surface-2)] px-3 py-2.5">
                            <p class="text-xs font-bold text-ink">{{ academic.name }}</p>
                            <div v-if="academic.slots.length" class="mt-1.5 flex flex-wrap gap-1">
                                <span v-for="slot in academic.slots" :key="slot.id" class="chip chip-izin mono !px-2 !py-0.5 !text-[10px]">{{ slot.day }} {{ slot.time }}</span>
                            </div>
                            <p v-else class="mt-1 text-[11px] text-[#8a8a8a]">Belum ada jam KBM untuk akademik ini.</p>
                        </div>
                    </div>
                </section>

                <section class="card card-pad card-enter" style="--delay: 270ms">
                    <h2 class="section-title flex items-center gap-2"><Users class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Ringkasan Kelompok & Pengurus</h2>
                    <p class="mt-0.5 text-xs text-[#8a8a8a]">{{ counts.teachers }} pengurus • {{ counts.academic_groups }} akademik • {{ counts.teaching_groups }} kelompok</p>
                    <div v-if="groupsSummary.length === 0" class="py-8 text-center text-xs text-[#8a8a8a]">Belum ada kelompok pengajar.</div>
                    <ul v-else class="mt-3 max-h-64 space-y-2 overflow-y-auto pr-1">
                        <li v-for="group in groupsSummary" :key="group.id" class="flex items-center justify-between gap-3 rounded-xl border border-line bg-[color:var(--surface-2)] px-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ group.name }}</p>
                                <p class="truncate text-[11px] text-[#8a8a8a]">{{ group.teacher ?? 'Belum ada pengajar' }}</p>
                            </div>
                            <span class="chip chip-accent shrink-0">{{ group.students_count }} santri</span>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Sering Alfa panels (Section 4) -->
            <div class="grid gap-4 xl:grid-cols-2">
                <section class="card card-pad card-enter" style="--delay: 320ms">
                    <h2 class="section-title flex items-center gap-2"><AlertTriangle class="h-4 w-4 text-alfa" /> Santri Sering Alfa <span class="chip chip-alfa !py-0.5 !text-[10px]">min 3×</span></h2>
                    <p class="mt-0.5 text-xs text-[#8a8a8a]">Periode {{ period.label }} • bisa digulir</p>
                    <div v-if="topAlfa.length === 0" class="py-8 text-center text-xs text-[#8a8a8a]">Tidak ada santri dengan alfa ≥ 3× pada periode ini.</div>
                    <ol v-else class="mt-3 max-h-64 space-y-2 overflow-y-auto pr-1">
                        <li v-for="(row, index) in topAlfa" :key="row.student_id" class="flex items-center gap-3 rounded-xl border border-line bg-[color:var(--surface-2)] px-3 py-2">
                            <span class="mono flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-alfa-soft text-xs font-bold text-alfa-ink">{{ index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">{{ row.name }}</p>
                                <p class="mono text-[11px] text-[#8a8a8a]">{{ row.nis }}</p>
                            </div>
                            <span class="chip chip-alfa">{{ row.total }}× alfa</span>
                        </li>
                    </ol>
                </section>

                <section class="card card-pad card-enter" style="--delay: 360ms">
                    <h2 class="section-title flex items-center gap-2"><AlertTriangle class="h-4 w-4 text-alfa" /> Pengajar Sering Alfa <span class="chip chip-alfa !py-0.5 !text-[10px]">min 3×</span></h2>
                    <p class="mt-0.5 text-xs text-[#8a8a8a]">Periode {{ period.label }} • bisa digulir</p>
                    <div v-if="teacherAlfa.length === 0" class="py-8 text-center text-xs text-[#8a8a8a]">Tidak ada pengajar dengan alfa ≥ 3× pada periode ini.</div>
                    <ol v-else class="mt-3 max-h-64 space-y-2 overflow-y-auto pr-1">
                        <li v-for="(row, index) in teacherAlfa" :key="row.teacher_id" class="flex items-center gap-3 rounded-xl border border-line bg-[color:var(--surface-2)] px-3 py-2">
                            <span class="mono flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-alfa-soft text-xs font-bold text-alfa-ink">{{ index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">{{ row.name }}</p>
                                <p class="mono text-[11px] text-[#8a8a8a]">@{{ row.username }}</p>
                            </div>
                            <span class="chip chip-alfa">{{ row.total }}× alfa</span>
                        </li>
                    </ol>
                </section>
            </div>
        </div>
    </AppShell>
</template>
