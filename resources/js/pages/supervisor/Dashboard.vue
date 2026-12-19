<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, ArrowRight, CalendarOff, ClipboardCheck, Clock, GraduationCap, UserCheck, Users } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import StatCard from '@/components/StatCard.vue';
import AttendancePanel from '@/components/AttendancePanel.vue';
import { formatDate } from '@/lib/format';
import type { AttendanceStats } from '@/lib/types';
import supervisorRoutes from '@/routes/supervisor';

const props = defineProps<{
    period: { mode: string; month: number; year: number; label: string };
    studentStats: AttendanceStats;
    teacherStats: AttendanceStats;
    pendingLeaves: Array<{ id: number; teacher: string | null; date: string | null; time: string | null; reason: string | null; requested_by: string | null }>;
    alfaStudents: Array<{ student_id: number; name: string; nis: string; total: number }>;
    unrecordedToday: Array<{ teaching_group: string; teacher: string; time: string; students_count: number }>;
    counts: { pending_leaves: number; unrecorded_today: number; teachers: number; students: number };
}>();

const cards = computed(() => [
    { label: 'Izin Menunggu ACC', value: props.counts.pending_leaves, hint: 'Perlu keputusan Anda', icon: CalendarOff, tone: 'warn' as const },
    { label: 'Sesi Belum Diabsen', value: props.counts.unrecorded_today, hint: 'Hari ini', icon: Clock, tone: 'warn' as const },
    { label: 'Pengajar', value: props.counts.teachers, hint: 'Total pengajar', icon: UserCheck, tone: 'accent' as const },
    { label: 'Santri', value: props.counts.students, hint: 'Total santri', icon: GraduationCap, tone: 'hadir' as const },
]);
</script>

<template>
    <AppShell title="Dashboard Supervisor" :subtitle="`Pantau kehadiran & izin • ${period.label}`">
        <template #actions>
            <Link :href="supervisorRoutes.leaveRequests.index.url()" class="btn btn-primary btn-motion">
                <ClipboardCheck class="h-4 w-4" /> Antrean ACC Izin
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

            <div class="grid gap-4 xl:grid-cols-2">
                <AttendancePanel title="Kehadiran Santri" :stats="studentStats" :icon="GraduationCap" :delay="100" />
                <AttendancePanel title="Kehadiran Pengajar" :stats="teacherStats" :icon="UserCheck" :delay="150" />
            </div>

            <div class="grid gap-4 xl:grid-cols-3">
                <!-- Pending leave queue -->
                <section class="card card-pad card-enter" style="--delay: 200ms">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="section-title flex items-center gap-2"><CalendarOff class="h-4 w-4 text-amber-500" /> Antrean Izin Pengajar</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ counts.pending_leaves }} pengajuan menunggu ACC</p>
                        </div>
                        <Link :href="supervisorRoutes.leaveRequests.index.url()" class="link inline-flex items-center gap-1 text-xs">Semua <ArrowRight class="h-3 w-3" /></Link>
                    </div>

                    <div v-if="pendingLeaves.length === 0" class="py-8 text-center text-xs text-slate-400">Tidak ada pengajuan izin yang menunggu ACC. 🎉</div>
                    <ul v-else class="mt-3 space-y-2">
                        <li v-for="leave in pendingLeaves" :key="leave.id" class="rounded-xl border border-amber-100 bg-amber-50/60 px-3 py-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-sm font-semibold text-ink">{{ leave.teacher ?? '-' }}</p>
                                <span class="chip chip-warn shrink-0">Menunggu ACC</span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ formatDate(leave.date) }}<span v-if="leave.time"> • {{ leave.time }} WIB</span>
                                <span v-if="leave.requested_by"> • Diajukan {{ leave.requested_by }}</span>
                            </p>
                            <p class="mt-1 line-clamp-2 text-xs text-slate-600">{{ leave.reason }}</p>
                        </li>
                    </ul>
                </section>

                <!-- Alfa students -->
                <section class="card card-pad card-enter" style="--delay: 250ms">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="section-title flex items-center gap-2"><AlertTriangle class="h-4 w-4 text-alfa" /> Santri Sering Alfa</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Periode {{ period.label }}</p>
                        </div>
                        <Link :href="supervisorRoutes.monitoring.index.url()" class="link inline-flex items-center gap-1 text-xs">Pantauan <ArrowRight class="h-3 w-3" /></Link>
                    </div>

                    <div v-if="alfaStudents.length === 0" class="py-8 text-center text-xs text-slate-400">Tidak ada catatan alfa pada periode ini.</div>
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

                <!-- Unrecorded today -->
                <section class="card card-pad card-enter" style="--delay: 300ms">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="section-title flex items-center gap-2"><Clock class="h-4 w-4 text-izin" /> Belum Diabsen Hari Ini</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ counts.unrecorded_today }} sesi KBM melewati jam selesai</p>
                        </div>
                        <Link :href="supervisorRoutes.monitoring.index.url()" class="link inline-flex items-center gap-1 text-xs">Detail <ArrowRight class="h-3 w-3" /></Link>
                    </div>

                    <div v-if="unrecordedToday.length === 0" class="py-8 text-center text-xs text-slate-400">Semua sesi KBM hari ini sudah diabsen atau belum waktunya.</div>
                    <ul v-else class="mt-3 space-y-2">
                        <li v-for="(session, index) in unrecordedToday" :key="index" class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ session.teaching_group }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ session.teacher }} • {{ session.time }} WIB</p>
                            </div>
                            <span class="chip chip-izin shrink-0"><Users class="h-3 w-3" /> {{ session.students_count }}</span>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppShell>
</template>
