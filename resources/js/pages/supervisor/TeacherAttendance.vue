<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    Check,
    ClipboardCheck,
    Clock,
    Loader2,
    Save,
    UserCheck,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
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
        record: ScheduleRecord | null;
    }>;
}
interface RecordRow {
    id: number;
    teacher: string | null;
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

const busy = ref(false);
const error = ref('');

const form = reactive({
    teacher_id: '',
    kbm_schedule_id: '',
    attendance_date: props.date,
    status: 'hadir',
    reason: '',
});

watch(
    () => props.date,
    (value) => {
        form.attendance_date = value;
    },
);

const teacherSchedules = computed(() => props.schedulesForForm[String(form.teacher_id)] ?? []);

function onTeacherChange() {
    const options = teacherSchedules.value;
    form.kbm_schedule_id = options.length > 0 ? String(options[0].id) : '';
}

function prefill(teacherId: number, scheduleId: number | null) {
    form.teacher_id = String(teacherId);
    form.kbm_schedule_id = scheduleId !== null ? String(scheduleId) : '';
    error.value = '';
    document
        .getElementById('attendance-form')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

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

function changeDate(value: string) {
    if (!value) {
        return;
    }
    applyFilters({ date: value });
}

function onAcademicChange(event: Event) {
    const raw = (event.target as HTMLSelectElement).value;
    applyFilters({ academic: raw ? Number(raw) : null });
}

function save() {
    if (busy.value) {
        return;
    }
    error.value = '';
    if (!form.teacher_id) {
        error.value = 'Pilih pengajar terlebih dahulu.';
        return;
    }
    if (!form.attendance_date) {
        error.value = 'Tanggal absensi wajib diisi.';
        return;
    }
    if (form.status !== 'hadir' && form.reason.trim().length < 3) {
        error.value = 'Alasan wajib diisi (min. 3 karakter) untuk status Izin atau Alfa.';
        return;
    }
    const url =
        props.role === 'admin'
            ? adminAttendanceRoutes.pengajar.store.url()
            : supervisorRoutes.teacherAttendance.store.url();
    busy.value = true;
    router.post(
        url,
        {
            teacher_id: Number(form.teacher_id),
            kbm_schedule_id: form.kbm_schedule_id === '' ? null : Number(form.kbm_schedule_id),
            attendance_date: form.attendance_date,
            status: form.status,
            reason: form.reason.trim() || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                form.reason = '';
            },
            onError: (errors: Record<string, string>) => {
                error.value = Object.values(errors)[0] ?? 'Gagal menyimpan absensi pengajar.';
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}
</script>

<template>
    <AppShell title="Absensi Pengajar" subtitle="Catat kehadiran pengajar per jadwal KBM efektif.">
        <template #actions>
            <div class="flex flex-wrap items-center gap-2">
                <select
                    v-if="academics?.length"
                    class="select !w-auto"
                    :value="selectedAcademicId ?? ''"
                    aria-label="Pilih program akademik"
                    @change="onAcademicChange"
                >
                    <option value="">Semua Akademik</option>
                    <option v-for="acad in academics" :key="acad.id" :value="acad.id">
                        {{ acad.name }}
                    </option>
                </select>
                <input
                    type="date"
                    class="input !w-auto"
                    :value="date"
                    aria-label="Pilih tanggal"
                    @change="changeDate(($event.target as HTMLInputElement).value)"
                />
                <button
                    type="button"
                    class="btn btn-outline btn-motion"
                    @click="changeDate(todayString())"
                >
                    Hari Ini
                </button>
            </div>
        </template>

        <div
            class="mb-4 flex items-center gap-2 rounded-2xl border border-line bg-surface px-4 py-3 text-sm"
        >
            <CalendarDays class="h-4 w-4 text-slate-400" />
            <span class="font-semibold text-ink">{{ dateLabel }}</span>
            <span class="ml-auto text-xs text-slate-500"
                >{{ records.length }} catatan tersimpan</span
            >
        </div>

        <div class="grid gap-4 xl:grid-cols-[minmax(0,380px)_minmax(0,1fr)]">
            <!-- Form -->
            <form
                id="attendance-form"
                class="card card-pad h-fit space-y-3.5"
                @submit.prevent="save"
            >
                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <ClipboardCheck class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Catat
                        Absensi Pengajar
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{
                            role === 'admin'
                                ? 'Input Admin langsung disetujui (ACC otomatis).'
                                : 'Input Supervisor langsung disetujui (ACC otomatis).'
                        }}
                    </p>
                </div>

                <div
                    v-if="error"
                    class="anim-rise flex items-start gap-1.5 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700"
                >
                    <AlertCircle class="mt-0.5 h-3.5 w-3.5 shrink-0" /> {{ error }}
                </div>

                <div>
                    <label class="label" for="ta-date">Tanggal</label>
                    <input
                        id="ta-date"
                        v-model="form.attendance_date"
                        type="date"
                        class="input"
                        required
                    />
                </div>

                <div>
                    <label class="label" for="ta-teacher">Pengajar</label>
                    <select
                        id="ta-teacher"
                        v-model="form.teacher_id"
                        class="select"
                        required
                        @change="onTeacherChange"
                    >
                        <option value="" disabled>Pilih pengajar…</option>
                        <option
                            v-for="teacher in teachers"
                            :key="teacher.id"
                            :value="String(teacher.id)"
                        >
                            {{ teacher.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="label" for="ta-schedule">Sesi / Jam KBM (tanggal terpilih)</label>
                    <select
                        id="ta-schedule"
                        v-model="form.kbm_schedule_id"
                        class="select"
                        :disabled="!form.teacher_id"
                    >
                        <option value="">— Tanpa sesi tertentu (harian) —</option>
                        <option
                            v-for="slot in teacherSchedules"
                            :key="slot.id"
                            :value="String(slot.id)"
                        >
                            {{ slot.label }}
                        </option>
                    </select>
                    <p
                        v-if="form.teacher_id && teacherSchedules.length === 0"
                        class="mt-1 text-[11px] text-slate-400"
                    >
                        Tidak ada jadwal KBM pengajar ini pada tanggal terpilih; absensi harian
                        tetap dapat disimpan.
                    </p>
                </div>

                <div>
                    <span class="label">Status Kehadiran</span>
                    <div class="status-group grid grid-cols-3 gap-2">
                        <button
                            v-for="opt in statusOptions"
                            :key="opt.value"
                            type="button"
                            class="status-option rounded-xl border px-3 py-2 text-xs font-bold"
                            :class="
                                form.status === opt.value
                                    ? opt.value === 'hadir'
                                        ? 'border-transparent bg-hadir text-white shadow-sm'
                                        : opt.value === 'alfa'
                                          ? 'border-transparent bg-alfa text-white shadow-sm'
                                          : 'border-transparent bg-izin text-white shadow-sm'
                                    : 'border-line bg-surface text-slate-600 hover:bg-slate-50'
                            "
                            :aria-pressed="form.status === opt.value"
                            @click="form.status = opt.value"
                        >
                            {{ opt.label }}
                        </button>
                    </div>
                </div>

                <div>
                    <label class="label" for="ta-reason"
                        >Alasan / Keterangan
                        <span v-if="form.status !== 'hadir'" class="text-alfa">*</span></label
                    >
                    <textarea
                        id="ta-reason"
                        v-model="form.reason"
                        class="textarea"
                        :class="{
                            'field-error':
                                form.status !== 'hadir' &&
                                form.reason.trim().length > 0 &&
                                form.reason.trim().length < 3,
                        }"
                        :placeholder="
                            form.status === 'hadir'
                                ? 'Catatan tambahan (opsional)'
                                : 'Wajib: alasan izin / alfa…'
                        "
                        maxlength="500"
                    />
                </div>

                <div class="btn-pair pt-1">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        :disabled="busy"
                        @click="((form.reason = ''), (form.status = 'hadir'))"
                    >
                        Reset
                    </button>
                    <button
                        type="submit"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="busy"
                    >
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" />
                        <Save v-else class="h-4 w-4" /> Simpan Absensi
                    </button>
                </div>
            </form>

            <!-- Effective schedule -->
            <section class="card card-pad">
                <div class="mb-3">
                    <h2 class="section-title flex items-center gap-2">
                        <Clock class="h-4 w-4 text-izin" /> Jadwal Efektif & Status Hari Ini
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Jadwal per akademik; jadwal khusus pengajar menggantikan jadwal akademik
                        pada hari yang sama.
                    </p>
                </div>

                <div v-if="rows.length === 0" class="py-10 text-center text-xs text-slate-400">
                    Tidak ada jadwal KBM pada hari ini.
                </div>
                <div v-else class="space-y-2.5">
                    <div
                        v-for="row in rows"
                        :key="row.teacher.id"
                        class="rounded-xl border border-line px-3.5 py-3"
                    >
                        <p class="flex items-center gap-1.5 text-sm font-bold text-ink">
                            <UserCheck class="h-4 w-4 text-slate-400" /> {{ row.teacher.name }}
                        </p>

                        <div
                            v-if="row.schedules.length === 0"
                            class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400"
                        >
                            <span>Tidak ada jadwal efektif pada hari ini.</span>
                            <button
                                type="button"
                                class="btn btn-outline btn-sm btn-motion"
                                @click="prefill(row.teacher.id, null)"
                            >
                                Catat harian
                            </button>
                        </div>
                        <ul v-else class="mt-2 space-y-1.5">
                            <li
                                v-for="schedule in row.schedules"
                                :key="schedule.id"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2"
                            >
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="mono font-bold text-ink"
                                        >{{ schedule.time }} WIB</span
                                    >
                                    <span class="chip chip-neutral !py-0.5 !text-[10px]">{{
                                        schedule.academic ?? 'Tanpa akademik'
                                    }}</span>
                                    <template v-if="schedule.record">
                                        <StatusChip
                                            :status="schedule.record.status"
                                            :label="schedule.record.status_label"
                                        />
                                        <span
                                            class="chip !py-0.5 !text-[10px]"
                                            :class="approvalChip(schedule.record.approval_status)"
                                            >{{ schedule.record.approval_label }}</span
                                        >
                                        <span
                                            v-if="schedule.record.reason"
                                            class="max-w-[220px] truncate text-[11px] text-slate-500"
                                            :title="schedule.record.reason"
                                            >{{ schedule.record.reason }}</span
                                        >
                                    </template>
                                    <span v-else class="text-[11px] text-slate-400"
                                        >Belum dicatat</span
                                    >
                                </div>
                                <button
                                    type="button"
                                    class="btn btn-soft btn-sm btn-motion"
                                    @click="prefill(row.teacher.id, schedule.id)"
                                >
                                    <Check v-if="schedule.record" class="h-3.5 w-3.5" />
                                    {{ schedule.record ? 'Ubah' : 'Catat' }}
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>
        </div>

        <!-- Records for selected date -->
        <section class="card mt-4 overflow-hidden">
            <div class="border-b border-line px-4 py-3 sm:px-5">
                <h2 class="section-title">Catatan Absensi — {{ dateLabel }}</h2>
            </div>
            <div v-if="records.length === 0" class="px-4 py-10 text-center text-xs text-slate-400">
                Belum ada absensi pengajar yang tercatat pada tanggal ini.
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengajar</th>
                            <th>Jam</th>
                            <th>Status</th>
                            <th>Sumber</th>
                            <th>ACC</th>
                            <th>Keterangan</th>
                            <th>Diinput oleh</th>
                        </tr>
                    </thead>
                    <tbody v-stagger>
                        <tr v-for="record in records" :key="record.id">
                            <td class="font-semibold text-ink">{{ record.teacher ?? '-' }}</td>
                            <td class="mono text-xs">{{ record.time ?? 'Harian' }}</td>
                            <td>
                                <StatusChip :status="record.status" :label="record.status_label" />
                            </td>
                            <td>
                                <span class="chip chip-neutral !text-[11px]">{{
                                    record.source_label
                                }}</span>
                            </td>
                            <td>
                                <span
                                    class="chip !text-[11px]"
                                    :class="approvalChip(record.approval_status)"
                                    >{{ record.approval_label }}</span
                                >
                            </td>
                            <td class="max-w-[260px] text-xs text-slate-600">
                                {{ record.reason || '—' }}
                            </td>
                            <td class="text-xs text-slate-500">{{ record.inputter ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppShell>
</template>
