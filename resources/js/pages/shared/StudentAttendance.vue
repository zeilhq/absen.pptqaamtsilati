<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    Check,
    ClipboardList,
    Loader2,
    Repeat,
    Save,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import SlidingTabs from '@/components/SlidingTabs.vue';
import { STATUS_META, type AttendanceStatus } from '@/lib/status';
import adminAttendanceRoutes from '@/routes/admin/attendance';
import akademikRoutes from '@/routes/akademik';
import pengajarRoutes from '@/routes/pengajar';

interface StudentRow {
    id: number;
    nis: string;
    name: string;
    attendance: {
        id: number;
        status: AttendanceStatus;
        notes: string | null;
        setoran?: string | null;
    } | null;
}
interface GroupRow {
    id: number;
    name: string;
    teacher?: string | null;
    academic_group?: string | null;
    is_substitute?: boolean;
    substitute_reason?: string | null;
}
interface Option {
    value: string;
    label: string;
}

const props = defineProps<{
    academics?: Array<{ id: number; name: string }>;
    selectedAcademicId?: number | null;
    groups: GroupRow[];
    selectedGroupId: number | null;
    selectedGroup: GroupRow | null;
    date: string;
    dateLabel: string;
    scheduleOptions: Array<{ id: number; label: string }>;
    selectedScheduleId: number | null;
    holiday?: { reason: string; label: string } | null;
    substitution?: {
        original_teacher: string;
        reason: string | null;
        time: string | null;
    } | null;
    students: StudentRow[];
    statusOptions: Option[];
    role: string;
}>();

const local = reactive<
    Record<number, { status: AttendanceStatus | ''; notes: string; setoran: string }>
>({});
const touched = reactive<Record<number, boolean>>({});
const attempted = ref(false);
const shakeIds = ref<number[]>([]);
const shakeTimers: number[] = [];
let lastShakeKey = '';

const form = useForm({
    teaching_group_id: 0,
    kbm_schedule_id: 0,
    attendance_date: '',
    records: [] as Array<{
        student_id: number;
        status: string;
        notes: string;
        setoran: string | null;
    }>,
});

function initLocal() {
    Object.keys(local).forEach((key) => delete local[Number(key)]);
    Object.keys(touched).forEach((key) => delete touched[Number(key)]);
    attempted.value = false;
    for (const student of props.students) {
        local[student.id] = {
            status: props.holiday ? '' : (student.attendance?.status ?? 'hadir'),
            notes: student.attendance?.notes ?? '',
            setoran: student.attendance?.setoran ?? '',
        };
    }
}

initLocal();
watch(() => [props.students, props.holiday] as const, initLocal, { deep: false });
watch(
    () => [props.selectedGroupId, props.date, props.selectedScheduleId] as const,
    () => {
        form.clearErrors();
    },
);

const statusOrder: AttendanceStatus[] = ['hadir', 'alfa', 'izin'];

const counts = computed(() => {
    const c = { hadir: 0, alfa: 0, izin: 0 };
    for (const student of props.students) {
        const status = local[student.id]?.status;
        if (status && status in c) {
            c[status]++;
        }
    }
    return c;
});

function isNotesInvalid(_studentId: number): boolean {
    return false;
}

const isReady = computed(
    () =>
        !!props.selectedGroupId &&
        !!props.selectedScheduleId &&
        props.students.length > 0 &&
        props.scheduleOptions.length > 0,
);

function applyFilters(next: {
    academic?: number | null;
    group?: number | null;
    date?: string;
    schedule?: number | null;
}) {
    const params: Record<string, string | number> = {};
    const academicId = next.academic !== undefined ? next.academic : props.selectedAcademicId;
    if (academicId) {
        params.academic_group_id = academicId;
    }
    const groupId = next.academic !== undefined ? null : (next.group ?? props.selectedGroupId);
    if (groupId) {
        params.teaching_group_id = groupId;
    }
    params.date = next.date ?? props.date;
    if (next.schedule) {
        params.kbm_schedule_id = next.schedule;
    }
    router.get(window.location.pathname, params, { preserveScroll: true, replace: true });
}

function onAcademicChange(event: Event) {
    const raw = (event.target as HTMLSelectElement).value;
    applyFilters({ academic: raw ? Number(raw) : null });
}

function onGroupChange(event: Event) {
    applyFilters({ group: Number((event.target as HTMLSelectElement).value) });
}

function shortTeacherName(name: string | null | undefined): string {
    if (!name) {
        return '';
    }
    const cleaned = name.trim().replace(/^(ustadzah|ustadz|ust\.?)\s+/i, '');
    return `Ust. ${cleaned}`;
}

function onDateChange(event: Event) {
    applyFilters({ date: (event.target as HTMLInputElement).value });
}

function onScheduleChange(event: Event) {
    applyFilters({ schedule: Number((event.target as HTMLSelectElement).value) });
}

function markAllHadir() {
    for (const student of props.students) {
        if (local[student.id]) {
            local[student.id].status = 'hadir';
        }
    }
}

function triggerShake(ids: number[]) {
    const key = ids.join(',');
    if (ids.length === 0) {
        return;
    }
    if (lastShakeKey === key) {
        shakeIds.value = [];
        void nextTick(() => {
            shakeIds.value = ids;
        });
    } else {
        shakeIds.value = ids;
    }
    lastShakeKey = key;
    const timer = window.setTimeout(() => {
        shakeIds.value = [];
    }, 420);
    shakeTimers.push(timer);
}

function submit() {
    if (form.processing || !isReady.value) {
        return;
    }
    attempted.value = true;

    const url =
        props.role === 'admin'
            ? adminAttendanceRoutes.santri.store.url()
            : props.role === 'akademik'
              ? akademikRoutes.studentAttendance.store.url()
              : props.role === 'supervisor'
                ? '/supervisor/student-attendance'
                : pengajarRoutes.studentAttendance.store.url();

    form.transform(() => ({
        teaching_group_id: props.selectedGroupId,
        kbm_schedule_id: props.selectedScheduleId,
        attendance_date: props.date,
        records: props.students.map((s) => ({
            student_id: s.id,
            status: local[s.id].status || null,
            notes: local[s.id].notes.trim(),
            setoran: local[s.id].setoran.trim() || null,
        })),
    }));

    form.post(url, {
        preserveScroll: true,
        onSuccess: () => {
            attempted.value = false;
            Object.keys(touched).forEach((key) => delete touched[Number(key)]);
        },
    });
}

onBeforeUnmount(() => shakeTimers.forEach((t) => window.clearTimeout(t)));
</script>

<template>
    <AppShell
        title="Absensi Santri"
        :subtitle="`${selectedGroup?.name ?? 'Kelompok'}${selectedGroup?.teacher ? ` — ${selectedGroup.teacher}` : ''}${selectedGroup?.academic_group ? ` • ${selectedGroup.academic_group}` : ''} • ${dateLabel}`"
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
            <label
                class="inline-flex h-[38px] shrink-0 items-center gap-1.5 rounded-[10px] border border-line bg-surface px-2.5 text-xs text-muted sm:h-[40px] sm:gap-2 sm:px-3"
            >
                <CalendarDays class="h-4 w-4 shrink-0" />
                <input
                    id="filter-date"
                    :value="date"
                    type="date"
                    class="w-[116px] bg-transparent text-xs font-semibold text-ink outline-none sm:w-auto sm:text-sm"
                    aria-label="Tanggal KBM"
                    @change="onDateChange"
                />
            </label>
        </template>

        <!-- Group switcher styled like academic group tabs (shows teacher name for substituted groups & akademik) -->
        <div
            v-if="
                (role === 'akademik' && groups.length > 0) ||
                groups.length > 1 ||
                groups.some((g) => g.is_substitute)
            "
            class="mb-4 flex flex-wrap gap-2"
            role="tablist"
            aria-label="Pilih kelompok santri"
        >
            <button
                v-for="g in groups"
                :key="g.id"
                type="button"
                role="tab"
                :aria-selected="selectedGroupId === g.id"
                class="inline-flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition-all"
                :class="
                    selectedGroupId === g.id
                        ? 'border-transparent bg-[var(--accent)] text-[var(--accent-ink)] shadow-sm'
                        : 'border-line bg-surface text-ink hover:border-[color:var(--ink)]/25'
                "
                @click="applyFilters({ group: g.id })"
            >
                <Repeat v-if="g.is_substitute" class="h-3.5 w-3.5 shrink-0" />
                <span>{{
                    g.is_substitute || role === 'akademik'
                        ? shortTeacherName(g.teacher) || g.name
                        : g.name
                }}</span>
                <span
                    v-if="g.is_substitute"
                    class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                    :class="
                        selectedGroupId === g.id
                            ? 'bg-black/15 text-current'
                            : 'bg-hadir-soft text-hadir-ink'
                    "
                >
                    Pengganti
                </span>
            </button>
        </div>

        <!-- Animated sliding KBM session bar (underline, no box) -->
        <SlidingTabs
            v-if="scheduleOptions.length"
            class="mb-4"
            variant="underline"
            aria-label="Sesi / Jam KBM"
            :items="
                scheduleOptions.map((session, idx) => ({
                    key: session.id,
                    prefix: `KBM ${idx + 1}`,
                    label: session.label,
                    active: selectedScheduleId === session.id,
                }))
            "
            @select="(key) => applyFilters({ schedule: Number(key) })"
        />

        <!-- Holiday banner when session is marked libur -->
        <div
            v-if="holiday"
            class="mb-4 rounded-xl border border-dashed border-[color:var(--muted)]/50 bg-[color:var(--surface-2)] px-4 py-3 text-xs text-ink"
        >
            <span class="chip chip-neutral mr-2 !px-2 !py-0.5 !text-[10px] font-bold"> LIBUR </span>
            {{ holiday.label }}
        </div>

        <!-- Substitution banner when acting as substitute teacher -->
        <div
            v-if="substitution"
            class="mb-4 flex items-start gap-3 rounded-xl border border-hadir/35 bg-hadir-soft/65 px-4 py-3 text-xs text-hadir-ink"
        >
            <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-hadir text-[#0a0a0a]"
            >
                <Repeat class="h-4 w-4" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="font-bold">
                    Menggantikan {{ substitution.original_teacher }}
                    <span v-if="substitution.time" class="mono font-semibold">
                        ({{ substitution.time }})
                    </span>
                </p>
                <p class="mt-0.5 opacity-90">
                    Daftar santri di bawah adalah santri dari pengajar yang Anda gantikan hari
                    ini<span v-if="substitution.reason">— {{ substitution.reason }}</span>.
                </p>
            </div>
        </div>

        <!-- Server-side validation errors -->
        <div
            v-if="form.errors.kbm_schedule_id || form.errors.records || form.errors.records"
            class="anim-rise mb-4 rounded-xl border border-alfa/30 bg-alfa-soft px-4 py-3 text-sm font-medium text-alfa-ink"
        >
            <AlertCircle class="mr-1.5 inline h-4 w-4" />
            {{ form.errors.kbm_schedule_id || form.errors.records || form.errors.records }}
        </div>

        <div v-if="!isReady" class="card flex flex-col items-center px-4 py-14 text-center">
            <ClipboardList class="h-10 w-10 text-muted" />
            <p class="mt-3 text-sm font-semibold text-ink">
                {{
                    groups.length === 0
                        ? 'Anda belum memiliki kelompok untuk diabsen.'
                        : scheduleOptions.length === 0
                          ? 'Tidak ada jadwal KBM efektif pada tanggal ini.'
                          : 'Belum ada santri aktif di kelompok ini.'
                }}
            </p>
            <p class="mt-1 max-w-md text-xs text-muted">
                {{
                    scheduleOptions.length === 0
                        ? 'Coba pilih tanggal lain atau hubungi Admin untuk pengaturan jam KBM.'
                        : 'Pilih kelompok, tanggal, dan sesi KBM yang sesuai.'
                }}
            </p>
        </div>

        <template v-else>
            <div class="max-h-[calc(100dvh-290px)] min-h-[260px] overflow-y-auto pr-1 pb-2">
                <div v-stagger class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="student in students"
                        :key="student.id"
                        class="card flex flex-col justify-between gap-3 p-4"
                        :class="{
                            'anim-shake': shakeIds.includes(student.id),
                        }"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-ink">
                                {{ student.name }}
                            </p>
                            <p class="mono mt-0.5 text-xs text-muted">{{ student.nis }}</p>
                        </div>

                        <div
                            class="status-group grid grid-cols-3 gap-1.5"
                            role="group"
                            :aria-label="`Status kehadiran ${student.name}`"
                        >
                            <button
                                v-for="status in statusOrder"
                                :key="status"
                                type="button"
                                class="status-option flex items-center justify-center gap-1 rounded-[9px] border px-2.5 py-2 text-xs font-bold"
                                :class="
                                    local[student.id]?.status === status
                                        ? status === 'hadir'
                                            ? 'border-transparent bg-hadir text-[#0a0a0a] shadow-sm'
                                            : status === 'alfa'
                                              ? 'border-transparent bg-alfa text-[#0a0a0a] shadow-sm'
                                              : 'border-transparent bg-izin text-[#0a0a0a] shadow-sm'
                                        : `${STATUS_META[status].chip} border-transparent opacity-85 hover:opacity-100`
                                "
                                :aria-pressed="local[student.id]?.status === status"
                                @click="
                                    local[student.id].status =
                                        local[student.id].status === status ? '' : status
                                "
                            >
                                <Check
                                    v-if="local[student.id]?.status === status"
                                    class="h-3.5 w-3.5 shrink-0"
                                />
                                {{ STATUS_META[status].label }}
                            </button>
                        </div>

                        <textarea
                            v-model="local[student.id].setoran"
                            rows="2"
                            class="textarea !min-h-[72px] w-full text-sm"
                            maxlength="1000"
                            placeholder="Setoran / keterangan (opsional)…"
                            :aria-label="`Setoran atau keterangan untuk ${student.name}`"
                        />
                    </div>
                </div>
            </div>

            <!-- Solid pinned bottom save bar -->
            <div class="sticky bottom-0 z-20 -mx-1 mt-3 bg-canvas/95 px-1 pt-2 pb-3 backdrop-blur">
                <div
                    class="flex flex-col gap-3 rounded-[14px] border border-line bg-surface p-3.5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-4"
                >
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="chip chip-hadir">Hadir {{ counts.hadir }}</span>
                        <span class="chip chip-alfa">Alfa {{ counts.alfa }}</span>
                        <span class="chip chip-izin">Izin {{ counts.izin }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                        <button
                            type="button"
                            class="btn btn-outline pair-item"
                            style="--pair-index: 0"
                            :disabled="form.processing"
                            @click="markAllHadir"
                        >
                            Tandai Semua Hadir
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary pair-item"
                            style="--pair-index: 1"
                            :disabled="form.processing"
                            @click="submit"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 anim-spin" />
                            <Save v-else class="h-4 w-4" />
                            {{ form.processing ? 'Menyimpan…' : 'Simpan Absensi' }}
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </AppShell>
</template>
