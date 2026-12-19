<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, ArrowRight, BookOpen, CalendarClock, ClipboardList, Clock, FileText, GraduationCap, Users } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import StatCard from '@/components/StatCard.vue';
import AttendancePanel from '@/components/AttendancePanel.vue';
import { todayString } from '@/lib/format';
import type { AttendanceStats } from '@/lib/types';
import pengajarRoutes from '@/routes/pengajar';

interface GroupRow {
    id: number;
    name: string;
    academic_group: string | null;
    students_count: number;
}

const props = defineProps<{
    period: { mode: string; month: number; year: number; label: string };
    studentStats: AttendanceStats;
    groups: GroupRow[];
    alfaStudents: Array<{ student_id: number; name: string; nis: string; total: number }>;
    todaySchedules: Array<{ id: number; time: string; academic: string | null }>;
    unrecordedToday: Array<{ teaching_group: string; time: string; students_count: number }>;
    counts: { groups: number; students: number; schedules_today: number; unrecorded_today: number };
}>();

const cards = computed(() => [
    { label: 'Kelompok Saya', value: props.counts.groups, hint: 'Halaqah yang Anda ampu', icon: BookOpen, tone: 'accent' as const },
    { label: 'Santri', value: props.counts.students, hint: 'Total santri di kelompok Anda', icon: GraduationCap, tone: 'hadir' as const },
    { label: 'Sesi KBM Hari Ini', value: props.counts.schedules_today, hint: 'Jadwal efektif hari ini', icon: CalendarClock, tone: 'izin' as const },
    { label: 'Belum Diabsen', value: props.counts.unrecorded_today, hint: 'Sesi terlewat hari ini', icon: Clock, tone: 'warn' as const },
]);

function attendanceUrl(groupId: number): string {
    return pengajarRoutes.studentAttendance.index.url({ query: { teaching_group_id: groupId, date: todayString() } });
}
</script>

<template>
    <AppShell title="Dashboard Pengajar" :subtitle="`Ringkasan kelompok & kehadiran santri • ${period.label}`">
        <template #actions>
            <Link :href="pengajarRoutes.studentAttendance.index.url()" class="btn btn-primary btn-motion">
                <ClipboardList class="h-4 w-4" /> Absensi Santri
            </Link>
            <Link :href="pengajarRoutes.reports.index.url()" class="btn btn-outline btn-motion">
                <FileText class="h-4 w-4" /> Laporan PDF
            </Link>
        </template>

        <div :key="period.label" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    v-for="(card, index) in cards"
                    :key="card.label"
                    :label="card.label"
                    :value="card.value"
                    :hint="card.hint"
                    :icon="card.icon"
                    :tone="card.tone"
                    :delay="index * 55"
                />
            </div>

            <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,380px)]">
                <AttendancePanel title="Kehadiran Santri Kelompok Saya" :stats="studentStats" :icon="GraduationCap" :delay="100" :chart-height="210" />

                <!-- Today's KBM -->
                <section class="card card-pad card-enter" style="--delay: 150ms">
                    <h2 class="section-title flex items-center gap-2"><CalendarClock class="h-4 w-4 text-izin" /> Jadwal KBM Hari Ini</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Jadwal efektif Anda sesuai akademik masing-masing.</p>

                    <div v-if="todaySchedules.length === 0" class="py-8 text-center text-xs text-slate-400">Tidak ada jadwal KBM untuk Anda hari ini.</div>
                    <ul v-else class="mt-3 space-y-2">
                        <li v-for="slot in todaySchedules" :key="slot.id" class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2">
                            <span class="mono text-sm font-bold text-ink">{{ slot.time }} WIB</span>
                            <span class="chip chip-neutral !py-0.5 !text-[10px]">{{ slot.academic ?? 'Tanpa akademik' }}</span>
                        </li>
                    </ul>

                    <div v-if="unrecordedToday.length > 0" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5">
                        <p class="flex items-center gap-1.5 text-xs font-bold text-amber-900"><AlertTriangle class="h-3.5 w-3.5" /> Belum diabsen:</p>
                        <ul class="mt-1.5 space-y-1 text-xs text-amber-800">
                            <li v-for="(session, index) in unrecordedToday" :key="index" class="flex items-center justify-between gap-2">
                                <span class="truncate font-medium">{{ session.teaching_group }}</span>
                                <span class="mono shrink-0 text-[11px]">{{ session.time }} WIB • {{ session.students_count }} santri</span>
                            </li>
                        </ul>
                    </div>
                </section>
            </div>

            <div class="grid gap-4 xl:grid-cols-2">
                <!-- Groups -->
                <section class="card card-pad card-enter" style="--delay: 200ms">
                    <h2 class="section-title flex items-center gap-2"><Users class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Kelompok Saya</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih kelompok untuk langsung membuka form absensi santri hari ini.</p>

                    <div v-if="groups.length === 0" class="py-8 text-center text-xs text-slate-400">Anda belum ditugaskan ke kelompok pengajar mana pun.</div>
                    <ul v-else class="mt-3 space-y-2">
                        <li v-for="group in groups" :key="group.id" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line px-3.5 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ group.name }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ group.academic_group ?? 'Tanpa kelompok akademik' }} • {{ group.students_count }} santri</p>
                            </div>
                            <Link :href="attendanceUrl(group.id)" class="btn btn-soft btn-sm btn-motion shrink-0">
                                <ClipboardList class="h-3.5 w-3.5" /> Absensi <ArrowRight class="h-3 w-3" />
                            </Link>
                        </li>
                    </ul>
                </section>

                <!-- Alfa students -->
                <section class="card card-pad card-enter" style="--delay: 250ms">
                    <h2 class="section-title flex items-center gap-2"><AlertTriangle class="h-4 w-4 text-alfa" /> Santri Sering Alfa</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Berdasarkan periode {{ period.label }} di kelompok Anda.</p>

                    <div v-if="alfaStudents.length === 0" class="py-8 text-center text-xs text-slate-400">Tidak ada catatan alfa pada periode ini. Pertahankan!</div>
                    <ol v-else class="mt-3 space-y-2">
                        <li v-for="(row, index) in alfaStudents" :key="row.student_id" class="flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-2">
                            <span class="mono flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-alfa-soft text-xs font-bold text-alfa-ink">{{ index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">{{ row.name }}</p>
                                <p class="mono text-[11px] text-slate-500">{{ row.nis }}</p>
                            </div>
                            <span class="chip chip-alfa">{{ row.total }}× alfa</span>
                        </li>
                    </ol>
                </section>
            </div>
        </div>
    </AppShell>
</template>
