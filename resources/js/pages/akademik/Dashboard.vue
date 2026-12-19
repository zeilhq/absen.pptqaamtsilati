<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    CalendarOff,
    ClipboardList,
    GraduationCap,
    Layers,
    Star,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import StatCard from '@/components/StatCard.vue';
import AttendancePanel from '@/components/AttendancePanel.vue';
import StatusChip from '@/components/StatusChip.vue';
import { approvalChip } from '@/lib/status';
import { formatDate } from '@/lib/format';
import type { AttendanceStats } from '@/lib/types';
import akademikRoutes from '@/routes/akademik';

interface GroupRow {
    id: number;
    name: string;
    description: string | null;
    is_own_group: boolean;
    teachers: Array<{ id: number; name: string; role: string; is_own_group: boolean }>;
    teaching_groups_count: number;
    students_count: number;
}
interface TeachingGroupRow {
    id: number;
    name: string;
    teacher: string | null;
    academic_group: string | null;
    students_count: number;
    students: Array<{ id: number; nis: string; name: string; status: string }>;
}
interface LeaveRow {
    id: number;
    teacher: string | null;
    date: string | null;
    time: string | null;
    status: string;
    status_label: string;
    source: string;
    approval_status: string;
    approval_label: string;
    inputter: string | null;
    approver: string | null;
    reason: string | null;
}

const props = defineProps<{
    period: { mode: string; month: number; year: number; label: string };
    studentStats: AttendanceStats;
    teacherStats: AttendanceStats;
    groups: GroupRow[];
    teachingGroups: TeachingGroupRow[];
    leaveStatus: LeaveRow[];
    counts: {
        own_groups: number;
        academic_groups: number;
        teaching_groups: number;
        students: number;
        own_group_students: number;
        teachers: number;
        pending_leaves: number;
    };
}>();

const cards = computed(() => [
    { label: 'Kelompok Sendiri', value: props.counts.own_groups, hint: 'Ditandai sebagai kelompok Anda', icon: Star, tone: 'accent' as const },
    { label: 'Santri Kelompok Sendiri', value: props.counts.own_group_students, hint: 'Di kelompok Anda', icon: GraduationCap, tone: 'hadir' as const },
    { label: 'Semua Kelompok Akademik', value: props.counts.academic_groups, hint: 'Dalam kewenangan Anda', icon: Layers, tone: 'neutral' as const },
    { label: 'Kelompok Pengajar', value: props.counts.teaching_groups, hint: `${props.counts.students} santri total`, icon: Users, tone: 'neutral' as const },
    { label: 'Pengajar', value: props.counts.teachers, hint: 'Pengajar di kelompok Anda', icon: UserCheck, tone: 'izin' as const },
    { label: 'Izin Menunggu ACC', value: props.counts.pending_leaves, hint: 'Pengajuan periode ini', icon: CalendarOff, tone: 'warn' as const },
]);
</script>

<template>
    <AppShell title="Dashboard Akademik" :subtitle="`Ringkasan kelompok & kehadiran • ${period.label}`">
        <template #actions>
            <Link :href="akademikRoutes.studentAttendance.index.url()" class="btn btn-primary btn-motion">
                <ClipboardList class="h-4 w-4" /> Absensi Santri
            </Link>
            <Link :href="akademikRoutes.leaveRequests.index.url()" class="btn btn-outline btn-motion">
                <CalendarOff class="h-4 w-4" /> Input Izin Pengajar
            </Link>
        </template>

        <div :key="period.label" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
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

            <!-- Academic groups -->
            <section class="card card-pad card-enter" style="--delay: 180ms">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="section-title flex items-center gap-2"><Layers class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Kelompok Akademik</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Kelompok dalam kewenangan Anda beserta pengajarnya.</p>
                    </div>
                    <span class="chip chip-neutral">{{ groups.length }} kelompok</span>
                </div>

                <div v-if="groups.length === 0" class="py-8 text-center text-xs text-slate-400">Belum ada kelompok akademik yang ditugaskan kepada Anda.</div>
                <div v-else class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="group in groups"
                        :key="group.id"
                        class="rounded-xl border px-3.5 py-3"
                        :class="group.is_own_group ? 'border-amber-200 bg-amber-50/50' : 'border-line'"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-display text-sm font-bold text-ink">{{ group.name }}</h3>
                            <span v-if="group.is_own_group" class="chip chip-warn shrink-0 !py-0.5 !text-[10px]">
                                <Star class="h-2.5 w-2.5 fill-current" /> Kelompok Sendiri
                            </span>
                        </div>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">{{ group.description || 'Tanpa deskripsi' }}</p>

                        <div class="mt-2.5 flex flex-wrap gap-1.5 text-[11px]">
                            <span class="chip chip-accent !py-0.5 !text-[10px]">{{ group.teaching_groups_count }} kelompok pengajar</span>
                            <span class="chip chip-hadir !py-0.5 !text-[10px]">{{ group.students_count }} santri</span>
                        </div>

                        <p class="mt-2.5 mb-1 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Pengajar ({{ group.teachers.length }})</p>
                        <div v-if="group.teachers.length === 0" class="text-[11px] text-slate-400">Belum ada pengajar.</div>
                        <ul v-else class="flex flex-wrap gap-1">
                            <li
                                v-for="teacher in group.teachers"
                                :key="teacher.id"
                                class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                            >
                                {{ teacher.name }}
                                <span class="text-[10px] text-slate-400">• {{ teacher.role }}</span>
                                <Star v-if="teacher.is_own_group" class="h-2.5 w-2.5 fill-amber-400 text-amber-500" aria-label="Pengajar kelompok sendiri" />
                            </li>
                        </ul>
                    </article>
                </div>
            </section>

            <div class="grid gap-4 xl:grid-cols-2">
                <!-- Teaching groups & students -->
                <section class="card overflow-hidden card-enter" style="--delay: 230ms">
                    <div class="border-b border-line px-4 py-3 sm:px-5">
                        <h2 class="section-title flex items-center gap-2"><BookOpen class="h-4 w-4 text-izin" /> Kelompok Pengajar &amp; Santri</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ teachingGroups.length }} kelompok pengajar di kewenangan Anda.</p>
                    </div>
                    <div v-if="teachingGroups.length === 0" class="px-4 py-10 text-center text-xs text-slate-400">Belum ada kelompok pengajar.</div>
                    <div v-else class="max-h-[420px] divide-y divide-slate-100 overflow-y-auto">
                        <div v-for="group in teachingGroups" :key="group.id" class="px-4 py-3 sm:px-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">{{ group.name }}</p>
                                    <p class="truncate text-[11px] text-slate-500">{{ group.teacher ?? 'Tanpa pengajar' }} • {{ group.academic_group ?? 'Tanpa kelompok akademik' }}</p>
                                </div>
                                <span class="chip chip-accent shrink-0">{{ group.students_count }} santri</span>
                            </div>
                            <div v-if="group.students.length" class="mt-2 flex flex-wrap gap-1">
                                <span v-for="student in group.students" :key="student.id" class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700">
                                    {{ student.name }} <span class="mono text-[10px] text-slate-400">{{ student.nis }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Teacher leave status -->
                <section class="card overflow-hidden card-enter" style="--delay: 280ms">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line px-4 py-3 sm:px-5">
                        <div>
                            <h2 class="section-title flex items-center gap-2"><CalendarOff class="h-4 w-4 text-amber-500" /> Status Izin Pengajar</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Pengajuan izin pengajar pada periode {{ period.label }}.</p>
                        </div>
                        <Link :href="akademikRoutes.leaveRequests.index.url()" class="link inline-flex items-center gap-1 text-xs">
                            Input izin <ArrowRight class="h-3 w-3" />
                        </Link>
                    </div>
                    <div v-if="leaveStatus.length === 0" class="px-4 py-10 text-center text-xs text-slate-400">Belum ada pengajuan izin pengajar pada periode ini.</div>
                    <div v-else class="max-h-[420px] overflow-y-auto">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Pengajar</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Keputusan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="leave in leaveStatus" :key="leave.id">
                                    <td>
                                        <p class="text-xs font-semibold text-ink">{{ leave.teacher ?? '-' }}</p>
                                        <p class="mt-0.5 line-clamp-1 max-w-[200px] text-[11px] text-slate-500" :title="leave.reason ?? ''">{{ leave.reason ?? '—' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap text-xs text-slate-600">
                                        {{ formatDate(leave.date) }}
                                        <span v-if="leave.time" class="mono block text-[10px] text-slate-400">{{ leave.time }}</span>
                                    </td>
                                    <td><StatusChip :status="leave.status" :label="leave.status_label" /></td>
                                    <td>
                                        <span class="chip !text-[11px]" :class="approvalChip(leave.approval_status)">{{ leave.approval_label }}</span>
                                        <span v-if="leave.approver" class="mt-0.5 block text-[10px] text-slate-400">{{ leave.approver }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </AppShell>
</template>
