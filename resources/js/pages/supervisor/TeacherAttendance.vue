<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    Check,
    ChevronUp,
    Clock,
    GraduationCap,
    Loader2,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import SlidingTabs from '@/components/SlidingTabs.vue';
import StatusChip from '@/components/StatusChip.vue';
import { approvalChip } from '@/lib/status';
import { todayString } from '@/lib/format';
import adminAttendanceRoutes from '@/routes/admin/attendance';
import supervisorRoutes from '@/routes/supervisor';

interface ScheduleRecord {
    id: number;
    status: string;
    status_label: string;
    reason: string | null;
    approval_status: string;
    approval_label: string;
}
interface EffectiveRow {
    teacher: { id: number; name: string };
    schedules: Array<{
        id: number;
        day_of_week: number;
        time: string;
        academic: string | null;
        holiday?: { reason: string; label: string } | null;
        record: ScheduleRecord | null;
    }>;
}
interface RecordRow {
    id: number;
    teacher_id: number;
    teacher: string | null;
    kbm_schedule_id: number | null;
    time: string | null;
    status: string;
    status_label: string;
    reason: string | null;
    source: string;
    source_label: string;
    approval_status: string;
    approval_label: string;
    inputter: string | null;
}

const props = defineProps<{
    academics?: Array<{ id: number; name: string }>;
    selectedAcademicId?: number | null;
    role?: string;
    date: string;
    dateLabel: string;
    rows: EffectiveRow[];
    schedulesForForm: Record<string, Array<{ id: number; label: string }>>;
    teachers: Array<{ id: number; name: string }>;
    records: RecordRow[];
    statusOptions: Array<{ value: string; label: string }>;
    days: Array<{ value: number; label: string }>;
}>();

const activeHolidayCount = computed(() => {
    const ids = new Set<number>();
    for (const row of props.rows) {
        for (const s of row.schedules) {
            if (s.holiday) {
                ids.add(s.id);
            }
        }
    }
    return ids.size;
});

const selectedHolidayLabel = computed(() => {
    for (const row of filteredRows.value) {
        for (const s of row.schedules) {
            if (s.holiday?.label) {
                return s.holiday.label;
            }
        }
    }
    return '';
});

const busyKey = ref<string | null>(null);
const error = ref('');
const historyOpen = ref(false);
const selectedTime = ref<string>('');

const scheduleTabs = computed(() => {
    const times = new Set<string>();
    for (const row of props.rows) {
        for (const s of row.schedules) {
            if (s.time) {
                times.add(s.time);
            }
        }
    }
    return Array.from(times).sort();
});

watch(
    () => [props.selectedAcademicId, props.date, scheduleTabs.value] as const,
    () => {
        if (scheduleTabs.value.length > 0 && !scheduleTabs.value.includes(selectedTime.value)) {
            selectedTime.value = scheduleTabs.value[0];
        } else if (scheduleTabs.value.length === 0) {
            selectedTime.value = '';
        }
    },
    { immediate: true },
);

const filteredRows = computed(() => {
    if (!selectedTime.value) {
        return props.rows;
    }

    return props.rows
        .map((row) => ({
            teacher: row.teacher,
            schedules: row.schedules.filter((s) => s.time === selectedTime.value),
        }))
        .filter((row) => row.schedules.length > 0);
});

const storeUrl = computed(() =>
    props.role === 'admin'
        ? adminAttendanceRoutes.pengajar.store.url()
        : supervisorRoutes.teacherAttendance.store.url(),
);

function applyFilters(next: { date?: string; academic?: number | null }) {
    const params: Record<string, string | number> = {
        date: next.date ?? props.date,
    };
    const academicId = next.academic !== undefined ? next.academic : props.selectedAcademicId;
    if (academicId) {
        params.academic_group_id = academicId;
    }
    router.get(window.location.pathname, params, { preserveScroll: true });
}

function openStudentAttendance() {
    const query: Record<string, number> = {};
    if (props.selectedAcademicId) {
        query.academic_group_id = props.selectedAcademicId;
    }
    router.visit(adminAttendanceRoutes.index.url({ query }));
}

function changeDate(value: string) {
    if (!value) {
        return;
    }
    applyFilters({ date: value });
}

function quickRecord(
    teacherId: number,
    scheduleId: number | null,
    status: 'hadir' | 'izin' | 'alfa',
    reason: string | null = null,
    currentStatus?: string,
) {
    const key = `${teacherId}|${scheduleId ?? 'none'}|${status}`;
    if (busyKey.value !== null) {
        return;
    }
    error.value = '';
    busyKey.value = key;
    const unrecord = currentStatus === status;

    router.post(
        storeUrl.value,
        {
            teacher_id: teacherId,
            kbm_schedule_id: scheduleId,
            attendance_date: props.date,
            status,
            reason,
            unrecord,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onError: (errors: Record<string, string>) => {
                error.value = Object.values(errors)[0] ?? 'Gagal menyimpan absensi pengajar.';
            },
            onFinish: () => {
                busyKey.value = null;
            },
        },
    );
}

function isBusy(teacherId: number, scheduleId: number | null, status: string): boolean {
    return busyKey.value === `${teacherId}|${scheduleId ?? 'none'}|${status}`;
}

function buttonClass(currentStatus: string | undefined, target: 'hadir' | 'izin' | 'alfa'): string {
    const active = currentStatus === target;
    if (target === 'hadir') {
        return active
            ? 'bg-hadir text-[#0a0a0a] border-transparent font-bold'
            : 'border-line bg-[color:var(--surface-2)] text-muted hover:border-hadir/50 hover:text-hadir';
    }
    if (target === 'izin') {
        return active
            ? 'bg-izin text-[#0a0a0a] border-transparent font-bold'
            : 'border-line bg-[color:var(--surface-2)] text-muted hover:border-izin/50 hover:text-izin';
    }
    return active
        ? 'bg-alfa text-[#0a0a0a] border-transparent font-bold'
        : 'border-line bg-[color:var(--surface-2)] text-muted hover:border-alfa/50 hover:text-alfa';
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');
}

const buttons: Array<{ value: 'hadir' | 'izin' | 'alfa'; label: string }> = [
    { value: 'hadir', label: 'Hadir' },
    { value: 'izin', label: 'Izin' },
    { value: 'alfa', label: 'Alfa' },
];
</script>

<template>
    <AppShell
        title="Absensi Pengajar"
        :subtitle="dateLabel"
        :show-period="false"
        :hide-sub-tabs="true"
        :inline-actions="true"
        :back-href="
            role === 'admin'
                ? adminAttendanceRoutes.index.url({
                      query: selectedAcademicId ? { academic_group_id: selectedAcademicId } : {},
                  })
                : undefined
        "
    >
        <template #actions>
            <div class="flex shrink-0 items-center gap-2">
                <div
                    v-if="role === 'admin'"
                    class="seg hidden sm:inline-flex"
                    role="tablist"
                    aria-label="Jenis absensi"
                >
                    <button
                        type="button"
                        role="tab"
                        class="seg-btn inline-flex items-center gap-1.5"
                        aria-selected="false"
                        @click="openStudentAttendance"
                    >
                        <GraduationCap class="h-3.5 w-3.5" /> Absen Santri
                    </button>
                    <button
                        type="button"
                        role="tab"
                        class="seg-btn seg-btn-active inline-flex items-center gap-1.5"
                        aria-selected="true"
                    >
                        <Users class="h-3.5 w-3.5" /> Absen Pengajar
                    </button>
                </div>
                <label
                    class="inline-flex h-[38px] shrink-0 items-center gap-1.5 rounded-[10px] border border-line bg-surface px-2.5 text-xs text-muted sm:h-[40px] sm:gap-2 sm:px-3"
                >
                    <CalendarDays class="h-4 w-4 shrink-0" />
                    <input
                        type="date"
                        :value="date"
                        class="w-[116px] bg-transparent text-xs font-semibold text-ink outline-none sm:w-auto sm:text-sm"
                        aria-label="Tanggal absensi"
                        @change="changeDate(($event.target as HTMLInputElement).value)"
                    />
                </label>
                <button
                    v-if="date !== todayString()"
                    type="button"
                    class="btn btn-outline btn-sm hidden shrink-0 sm:inline-flex"
                    @click="changeDate(todayString())"
                >
                    Hari ini
                </button>
            </div>
        </template>

        <div class="space-y-4">
            <!-- Animated sliding academic bar (tanpa Semua Akademik) -->
            <SlidingTabs
                v-if="academics && academics.length"
                aria-label="Filter akademik"
                :items="
                    academics.map((academic) => ({
                        key: academic.id,
                        label: academic.name,
                        active: selectedAcademicId === academic.id,
                    }))
                "
                @select="(key) => applyFilters({ academic: Number(key) })"
            />

            <!-- Animated sliding KBM session bar (underline, no box) -->
            <SlidingTabs
                v-if="scheduleTabs.length"
                variant="underline"
                aria-label="Sesi / Jam KBM"
                :items="
                    scheduleTabs.map((time, idx) => ({
                        key: time,
                        prefix: `KBM ${idx + 1}`,
                        label: time,
                        active: selectedTime === time,
                    }))
                "
                @select="(key) => (selectedTime = String(key))"
            />
            <div v-else class="text-xs text-muted">
                Belum ada jam KBM terjadwal untuk tanggal/akademik ini.
            </div>

            <div
                v-if="error"
                class="flex items-start gap-2 rounded-[12px] border border-alfa/30 bg-alfa-soft px-4 py-3 text-xs font-medium text-alfa-ink"
                role="alert"
            >
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ error }}</span>
            </div>

            <!-- Quick 1-click button list per teacher -->
            <section class="card card-pad">
                <header class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2
                            class="font-display flex items-center gap-2 text-base font-bold text-ink"
                        >
                            <UserCheck class="h-4 w-4 text-hadir" /> Absen Cepat Pengajar
                        </h2>
                        <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted">
                            <span>{{ filteredRows.length }} pengajar terjadwal</span>
                            <span
                                v-if="activeHolidayCount > 0"
                                class="chip chip-neutral !px-2 !py-0.5 !text-[10px]"
                            >
                                {{ activeHolidayCount }} sesi libur
                            </span>
                        </p>
                    </div>
                </header>

                <div
                    v-if="selectedHolidayLabel"
                    class="mb-3 rounded-xl border border-dashed border-[color:var(--muted)]/50 bg-[color:var(--surface-2)] px-3.5 py-2.5 text-xs text-ink"
                >
                    <span class="chip chip-neutral mr-2 !px-2 !py-0.5 !text-[10px] font-bold">
                        LIBUR
                    </span>
                    {{ selectedHolidayLabel }}
                </div>

                <div v-if="filteredRows.length === 0" class="py-10 text-center text-xs text-muted">
                    Tidak ada pengajar terjadwal pada tanggal / sesi KBM ini.
                </div>

                <div
                    v-else
                    class="max-h-[calc(100dvh-310px)] min-h-[240px] divide-y divide-[color:var(--line)] overflow-y-auto pr-1"
                >
                    <div
                        v-for="row in filteredRows"
                        :key="row.teacher.id"
                        class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <span
                                class="mono flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[color:var(--surface-2)] text-[11px] font-bold text-ink"
                            >
                                {{ initials(row.teacher.name) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-bold text-ink">
                                        {{ row.teacher.name }}
                                    </p>
                                    <span
                                        v-if="row.schedules.some((s) => s.holiday)"
                                        class="chip chip-izin shrink-0 !px-2 !py-0.5 !text-[10px] font-bold"
                                        :title="
                                            row.schedules
                                                .map((s) => s.holiday?.label)
                                                .filter(Boolean)
                                                .join(' · ')
                                        "
                                    >
                                        {{
                                            row.schedules.find((s) => s.holiday)?.holiday?.label ||
                                            'KBM Libur'
                                        }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-muted">
                                    {{
                                        row.schedules.length
                                            ? row.schedules
                                                  .map(
                                                      (s) =>
                                                          `${s.time}${s.academic ? ` · ${s.academic}` : ''}`,
                                                  )
                                                  .join(' • ')
                                            : 'Tanpa jadwal khusus'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div v-if="row.schedules.length" class="flex flex-col gap-2">
                            <div
                                v-for="schedule in row.schedules"
                                :key="schedule.id"
                                class="flex flex-wrap items-center gap-2"
                            >
                                <span
                                    v-if="row.schedules.length > 1"
                                    class="mono mr-1 text-[10.5px] text-muted"
                                >
                                    {{ schedule.time }}
                                </span>
                                <div
                                    class="grid w-full grid-cols-3 gap-2 sm:flex sm:w-auto sm:items-center sm:gap-1.5"
                                >
                                    <button
                                        v-for="btn in buttons"
                                        :key="btn.value"
                                        type="button"
                                        class="inline-flex h-9 cursor-pointer items-center justify-center gap-1 rounded-[9px] border px-3 text-xs font-semibold transition-all active:scale-95 disabled:opacity-60 sm:h-8"
                                        :class="buttonClass(schedule.record?.status, btn.value)"
                                        :disabled="busyKey !== null"
                                        @click="
                                            quickRecord(
                                                row.teacher.id,
                                                schedule.id,
                                                btn.value,
                                                null,
                                                schedule.record?.status,
                                            )
                                        "
                                    >
                                        <Loader2
                                            v-if="isBusy(row.teacher.id, schedule.id, btn.value)"
                                            class="h-3 w-3 anim-spin"
                                        />
                                        <Check
                                            v-else-if="schedule.record?.status === btn.value"
                                            class="h-3 w-3"
                                        />
                                        {{ btn.label }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            class="grid w-full grid-cols-3 gap-2 sm:flex sm:w-auto sm:items-center sm:gap-1.5"
                        >
                            <button
                                v-for="btn in buttons"
                                :key="btn.value"
                                type="button"
                                class="inline-flex h-9 cursor-pointer items-center justify-center gap-1 rounded-[9px] border px-3 text-xs font-semibold transition-all active:scale-95 disabled:opacity-60 sm:h-8"
                                :class="buttonClass(undefined, btn.value)"
                                :disabled="busyKey !== null"
                                @click="quickRecord(row.teacher.id, null, btn.value)"
                            >
                                <Loader2
                                    v-if="isBusy(row.teacher.id, null, btn.value)"
                                    class="h-3 w-3 anim-spin"
                                />
                                {{ btn.label }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Solid garage-door drawer aligned inside content box (no heavy shadow, never overlaps sidebar) -->
            <section
                class="sticky bottom-0 z-10 mt-4 overflow-hidden rounded-t-[16px] border border-b-0 border-line bg-surface"
            >
                <button
                    type="button"
                    class="flex h-14 w-full cursor-pointer items-center justify-between gap-3 px-4 text-left transition-colors hover:bg-[color:var(--surface-2)] sm:px-5"
                    :aria-expanded="historyOpen"
                    @click="historyOpen = !historyOpen"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <Clock class="h-4 w-4 shrink-0 text-izin" />
                        <span
                            class="truncate font-display text-sm font-bold text-ink sm:text-[15px]"
                        >
                            Riwayat Absen Hari Ini
                        </span>
                        <span class="chip chip-neutral mono !px-2 !py-0.5 !text-[10px]">
                            {{ records.length }} catatan
                        </span>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span class="hidden text-xs text-muted sm:inline">
                            {{ historyOpen ? 'Tutup' : 'Lihat & ubah' }}
                        </span>
                        <ChevronUp
                            class="h-4 w-4 text-muted transition-transform duration-300"
                            :class="{ 'rotate-180': historyOpen }"
                        />
                    </div>
                </button>

                <div
                    class="grid transition-[grid-template-rows] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                    :class="historyOpen ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                >
                    <div class="overflow-hidden">
                        <div
                            class="max-h-[55dvh] overflow-y-auto border-t border-line px-4 pt-3 pb-4 sm:px-5"
                        >
                            <div
                                v-if="records.length === 0"
                                class="py-10 text-center text-xs text-muted"
                            >
                                Belum ada riwayat absen pengajar pada tanggal ini.
                            </div>

                            <div v-else class="table-wrap">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Pengajar</th>
                                            <th>Jam KBM</th>
                                            <th>Status</th>
                                            <th>ACC</th>
                                            <th>Diinput oleh</th>
                                            <th class="text-right">Ubah Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="rec in records" :key="rec.id">
                                            <td class="font-semibold text-ink">
                                                {{ rec.teacher ?? '—' }}
                                                <p
                                                    v-if="rec.reason"
                                                    class="mt-0.5 text-[11px] font-normal text-muted"
                                                >
                                                    {{ rec.reason }}
                                                </p>
                                            </td>
                                            <td class="mono text-xs text-muted">
                                                {{ rec.time ?? '—' }}
                                            </td>
                                            <td><StatusChip :status="rec.status" /></td>
                                            <td>
                                                <span
                                                    class="chip !text-[10px]"
                                                    :class="approvalChip(rec.approval_status)"
                                                >
                                                    {{ rec.approval_label }}
                                                </span>
                                            </td>
                                            <td class="text-xs text-muted">
                                                {{ rec.inputter ?? '—' }}
                                            </td>
                                            <td>
                                                <div class="flex justify-end gap-1">
                                                    <button
                                                        v-for="btn in buttons"
                                                        :key="`edit-${rec.id}-${btn.value}`"
                                                        type="button"
                                                        class="inline-flex h-7 cursor-pointer items-center justify-center rounded-[7px] border px-2.5 text-[11px] font-semibold transition-all active:scale-95 disabled:opacity-60"
                                                        :class="buttonClass(rec.status, btn.value)"
                                                        :disabled="busyKey !== null"
                                                        @click="
                                                            quickRecord(
                                                                rec.teacher_id,
                                                                rec.kbm_schedule_id,
                                                                btn.value,
                                                                rec.reason,
                                                                rec.status,
                                                            )
                                                        "
                                                    >
                                                        {{ btn.label }}
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppShell>
</template>
