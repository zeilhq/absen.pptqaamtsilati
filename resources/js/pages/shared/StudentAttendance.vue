<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    Check,
    ClipboardList,
    Loader2,
    Save,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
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
    students: StudentRow[];
    statusOptions: Option[];
    role: string;
}>();

const local = reactive<
    Record<number, { status: AttendanceStatus; notes: string; setoran: string }>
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
            status: student.attendance?.status ?? 'hadir',
            notes: student.attendance?.notes ?? '',
            setoran: student.attendance?.setoran ?? '',
        };
    }
}

initLocal();
watch(() => props.students, initLocal, { deep: false });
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

function isNotesInvalid(studentId: number): boolean {
    const notes = (local[studentId]?.notes ?? '').trim();

    return (attempted.value || touched[studentId]) && notes.length < 3;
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

    const invalidIds = props.students
        .filter((s) => (local[s.id]?.notes ?? '').trim().length < 3)
        .map((s) => s.id);

    if (invalidIds.length > 0) {
        triggerShake(invalidIds);
        const first = document.getElementById(`notes-${invalidIds[0]}`);
        first?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        window.setTimeout(() => first?.focus({ preventScroll: true }), 280);
        return;
    }

    const url =
        props.role === 'admin'
            ? adminAttendanceRoutes.santri.store.url()
            : props.role === 'akademik'
              ? akademikRoutes.studentAttendance.store.url()
              : pengajarRoutes.studentAttendance.store.url();

    form.transform(() => ({
        teaching_group_id: props.selectedGroupId,
        kbm_schedule_id: props.selectedScheduleId,
        attendance_date: props.date,
        records: props.students.map((s) => ({
            student_id: s.id,
            status: local[s.id].status,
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
        :subtitle="`${selectedGroup?.name ?? 'Pilih kelompok'} • ${dateLabel}`"
    >
        <template #actions>
            <span class="chip chip-accent"
                ><Users class="h-3.5 w-3.5" /> {{ students.length }} santri</span
            >
        </template>

        <!-- Filters -->
        <div class="card card-pad mb-4">
            <div
                class="grid gap-3"
                :class="academics?.length ? 'sm:grid-cols-2 lg:grid-cols-4' : 'sm:grid-cols-3'"
            >
                <div v-if="academics?.length">
                    <label class="label" for="filter-academic">Program Akademik</label>
                    <select
                        id="filter-academic"
                        class="select"
                        :value="selectedAcademicId ?? ''"
                        @change="onAcademicChange"
                    >
                        <option value="">Semua Akademik</option>
                        <option v-for="acad in academics" :key="acad.id" :value="acad.id">
                            {{ acad.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="filter-group">Kelompok Pengajar</label>
                    <select
                        id="filter-group"
                        class="select"
                        :value="selectedGroupId ?? ''"
                        :disabled="groups.length === 0"
                        @change="onGroupChange"
                    >
                        <option v-if="groups.length === 0" value="">Belum ada kelompok</option>
                        <option v-for="g in groups" :key="g.id" :value="g.id">
                            {{ g.name }}{{ g.teacher ? ` — ${g.teacher}` : '' }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="filter-date">Tanggal KBM</label>
                    <div class="relative">
                        <CalendarDays
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                        />
                        <input
                            id="filter-date"
                            :value="date"
                            type="date"
                            class="input !pl-9"
                            @change="onDateChange"
                        />
                    </div>
                </div>
                <div>
                    <label class="label" for="filter-schedule">Sesi / Jam KBM</label>
                    <select
                        id="filter-schedule"
                        class="select"
                        :value="selectedScheduleId ?? ''"
                        :disabled="scheduleOptions.length === 0"
                        @change="onScheduleChange"
                    >
                        <option v-if="scheduleOptions.length === 0" value="">
                            Tidak ada jadwal efektif
                        </option>
                        <option v-for="s in scheduleOptions" :key="s.id" :value="s.id">
                            {{ s.label }}
                        </option>
                    </select>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                <CalendarDays class="mr-1 inline h-3.5 w-3.5 text-slate-400" />
                {{ dateLabel }}
                <span v-if="selectedGroup?.teacher">
                    • Pengajar:
                    <strong class="text-slate-600">{{ selectedGroup.teacher }}</strong></span
                >
                <span v-if="selectedGroup?.academic_group">
                    • {{ selectedGroup.academic_group }}</span
                >
            </p>
        </div>

        <!-- Server-side validation errors -->
        <div
            v-if="form.errors.kbm_schedule_id || form.errors.records || form.errors.records"
            class="anim-rise mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
        >
            <AlertCircle class="mr-1.5 inline h-4 w-4" />
            {{ form.errors.kbm_schedule_id || form.errors.records || form.errors.records }}
        </div>

        <!-- Client-side summary warning -->
        <div
            v-if="attempted && students.some((s) => (local[s.id]?.notes ?? '').trim().length < 3)"
            class="anim-rise mb-4 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            role="alert"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
            <span
                >Catatan wajib diisi (minimal 3 karakter) untuk setiap santri sebelum menyimpan
                absensi. Field yang kosong telah ditandai merah.</span
            >
        </div>

        <div v-if="!isReady" class="card flex flex-col items-center px-4 py-14 text-center">
            <ClipboardList class="h-10 w-10 text-slate-300" />
            <p class="mt-3 text-sm font-semibold text-slate-600">
                {{
                    groups.length === 0
                        ? 'Anda belum memiliki kelompok untuk diabsen.'
                        : scheduleOptions.length === 0
                          ? 'Tidak ada jadwal KBM efektif pada tanggal ini.'
                          : 'Belum ada santri aktif di kelompok ini.'
                }}
            </p>
            <p class="mt-1 max-w-md text-xs text-slate-400">
                {{
                    scheduleOptions.length === 0
                        ? 'Coba pilih tanggal lain atau hubungi Admin untuk pengaturan jam KBM.'
                        : 'Pilih kelompok, tanggal, dan sesi KBM yang sesuai.'
                }}
            </p>
        </div>

        <template v-else>
            <div v-stagger class="space-y-2.5">
                <div
                    v-for="student in students"
                    :key="student.id"
                    class="card px-4 py-3.5"
                    :class="{
                        'anim-shake': shakeIds.includes(student.id),
                        'ring-2 ring-red-200': isNotesInvalid(student.id),
                    }"
                >
                    <div
                        class="grid items-start gap-3 lg:grid-cols-[minmax(0,0.9fr)_auto_minmax(0,1.4fr)] lg:gap-4"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">
                                {{ student.name }}
                            </p>
                            <p class="mono mt-0.5 text-xs text-slate-500">{{ student.nis }}</p>
                        </div>

                        <div
                            class="status-group flex gap-1.5"
                            role="group"
                            :aria-label="`Status kehadiran ${student.name}`"
                        >
                            <button
                                v-for="status in statusOrder"
                                :key="status"
                                type="button"
                                class="status-option flex flex-1 items-center justify-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-bold sm:flex-none"
                                :class="
                                    local[student.id]?.status === status
                                        ? status === 'hadir'
                                            ? 'border-transparent bg-hadir text-white shadow-sm'
                                            : status === 'alfa'
                                              ? 'border-transparent bg-alfa text-white shadow-sm'
                                              : 'border-transparent bg-izin text-white shadow-sm'
                                        : `${STATUS_META[status].chip} border-transparent opacity-80 hover:opacity-100`
                                "
                                :aria-pressed="local[student.id]?.status === status"
                                @click="local[student.id].status = status"
                            >
                                <Check
                                    v-if="local[student.id]?.status === status"
                                    class="h-3.5 w-3.5"
                                />
                                {{ STATUS_META[status].label }}
                            </button>
                        </div>

                        <div>
                            <textarea
                                :id="`notes-${student.id}`"
                                v-model="local[student.id].notes"
                                rows="2"
                                class="textarea !min-h-[44px] text-sm"
                                :class="{ 'field-error': isNotesInvalid(student.id) }"
                                :placeholder="
                                    local[student.id]?.status === 'alfa'
                                        ? 'Wajib: alasan alfa / tindak lanjut…'
                                        : local[student.id]?.status === 'izin'
                                          ? 'Wajib: keterangan izin…'
                                          : 'Wajib: catatan pembelajaran…'
                                "
                                :aria-invalid="isNotesInvalid(student.id)"
                                :aria-label="`Catatan untuk ${student.name}`"
                                @blur="touched[student.id] = true"
                            />
                            <p
                                v-if="isNotesInvalid(student.id)"
                                class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-alfa"
                            >
                                <AlertCircle class="h-3 w-3" /> Catatan wajib diisi (min. 3
                                karakter).
                            </p>
                            <input
                                v-model="local[student.id].setoran"
                                type="text"
                                class="input mt-1.5 !py-1.5 text-xs"
                                maxlength="1000"
                                placeholder="Setoran / materi yang disetorkan (opsional)…"
                                :aria-label="`Setoran untuk ${student.name}`"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sticky save bar -->
            <div class="sticky bottom-3 z-10 mt-4">
                <div
                    class="card flex flex-wrap items-center justify-between gap-3 px-4 py-3 shadow-lg"
                >
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="chip chip-hadir">Hadir {{ counts.hadir }}</span>
                        <span class="chip chip-alfa">Alfa {{ counts.alfa }}</span>
                        <span class="chip chip-izin">Izin {{ counts.izin }}</span>
                    </div>
                    <div class="btn-pair">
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
