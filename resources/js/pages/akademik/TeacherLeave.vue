<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    CalendarOff,
    Clock,
    Info,
    Loader2,
    MessageCircle,
    Send,
    UserRound,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import StatusChip from '@/components/StatusChip.vue';
import WaBadge from '@/components/WaBadge.vue';
import { approvalChip } from '@/lib/status';
import { formatDate, formatDateTime, todayString } from '@/lib/format';
import type { WaSummary } from '@/lib/types';
import leaveRoutes from '@/routes/akademik/leave-requests';

interface TeacherOption {
    id: number;
    name: string;
    is_self: boolean;
    role: string;
}
interface ScheduleOption {
    id: number;
    day: string;
    time: string;
    academic: string | null;
}
interface HistoryRow {
    id: number;
    teacher: string | null;
    is_self: boolean;
    date: string | null;
    time: string | null;
    reason: string | null;
    approval_status: string;
    approval_label: string;
    approver: string | null;
    approval_notes: string | null;
    created_at: string | null;
    wa: WaSummary;
}

const props = defineProps<{
    teachers: TeacherOption[];
    schedulesByTeacher: Record<string, ScheduleOption[]>;
    history: HistoryRow[];
    waEnabled: boolean;
}>();

const DAY_LABELS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const form = reactive({
    teacher_id: '',
    kbm_schedule_id: '',
    attendance_date: todayString(),
    reason: '',
});

const busy = ref(false);
const error = ref('');
const fieldErrors = reactive<{
    teacher_id: string;
    kbm_schedule_id: string;
    attendance_date: string;
    reason: string;
}>({
    teacher_id: '',
    kbm_schedule_id: '',
    attendance_date: '',
    reason: '',
});
const shakeReason = ref(false);

const selectedDayLabel = computed(() => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(form.attendance_date)) {
        return '';
    }
    const date = new Date(`${form.attendance_date}T00:00:00`);

    return Number.isNaN(date.getTime()) ? '' : DAY_LABELS[date.getDay()];
});

const allSchedulesForTeacher = computed<ScheduleOption[]>(
    () => props.schedulesByTeacher[String(form.teacher_id)] ?? [],
);

const daySchedules = computed(() => {
    if (!form.teacher_id) {
        return [];
    }

    return allSchedulesForTeacher.value.filter((option) => option.day === selectedDayLabel.value);
});

const selectedTeacher = computed(
    () => props.teachers.find((t) => String(t.id) === String(form.teacher_id)) ?? null,
);

watch(
    () => form.teacher_id,
    () => {
        form.kbm_schedule_id = '';
    },
);

watch(
    () => form.attendance_date,
    () => {
        form.kbm_schedule_id = '';
    },
);

function clearErrors() {
    error.value = '';
    fieldErrors.teacher_id = '';
    fieldErrors.kbm_schedule_id = '';
    fieldErrors.attendance_date = '';
    fieldErrors.reason = '';
}

function submit() {
    if (busy.value) {
        return;
    }
    clearErrors();

    if (!form.teacher_id) {
        fieldErrors.teacher_id = 'Pilih pengajar terlebih dahulu.';
        return;
    }
    if (!form.attendance_date) {
        fieldErrors.attendance_date = 'Tanggal izin wajib diisi.';
        return;
    }
    if (form.reason.trim().length < 3) {
        fieldErrors.reason = 'Alasan izin wajib diisi (min. 3 karakter).';
        shakeReason.value = false;
        window.setTimeout(() => (shakeReason.value = true), 0);
        window.setTimeout(() => (shakeReason.value = false), 450);
        document.getElementById('leave-reason')?.focus();
        return;
    }

    busy.value = true;
    router.post(
        leaveRoutes.store.url(),
        {
            teacher_id: Number(form.teacher_id),
            kbm_schedule_id: form.kbm_schedule_id === '' ? null : Number(form.kbm_schedule_id),
            attendance_date: form.attendance_date,
            reason: form.reason.trim(),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                form.kbm_schedule_id = '';
                form.reason = '';
            },
            onError: (errors: Record<string, string>) => {
                fieldErrors.teacher_id = errors.teacher_id ?? '';
                fieldErrors.kbm_schedule_id = errors.kbm_schedule_id ?? '';
                fieldErrors.attendance_date = errors.attendance_date ?? '';
                fieldErrors.reason = errors.reason ?? '';
                error.value =
                    errors.reason ??
                    errors.kbm_schedule_id ??
                    errors.teacher_id ??
                    errors.attendance_date ??
                    Object.values(errors)[0] ??
                    'Gagal mengirim pengajuan izin.';
                if (fieldErrors.reason) {
                    shakeReason.value = false;
                    window.setTimeout(() => (shakeReason.value = true), 0);
                    window.setTimeout(() => (shakeReason.value = false), 450);
                }
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}
</script>

<template>
    <AppShell
        title="Input Izin Pengajar"
        subtitle="Ajukan izin untuk pengajar di kelompok akademik Anda (termasuk diri sendiri)."
    >
        <template #actions>
            <span class="chip" :class="waEnabled ? 'chip-ok' : 'chip-neutral'">
                <MessageCircle class="h-3.5 w-3.5" />
                {{ waEnabled ? 'WA ke Supervisor aktif' : 'WA nonaktif' }}
            </span>
        </template>

        <div class="grid gap-4 xl:grid-cols-[minmax(0,420px)_minmax(0,1fr)]">
            <!-- Form -->
            <form class="card card-pad h-fit space-y-3.5" @submit.prevent="submit">
                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <CalendarOff class="h-4 w-4 text-amber-500" /> Form Pengajuan Izin
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Pengajuan berstatus <strong>Menunggu ACC</strong> hingga diputuskan
                        Supervisor.
                    </p>
                </div>

                <div
                    class="flex items-start gap-2 rounded-xl border border-line bg-[color:var(--surface-2)] px-3 py-2.5 text-[11px] leading-relaxed text-ink"
                >
                    <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <p>
                        Setelah terkirim, notifikasi WhatsApp dikirim ke Supervisor aktif dan
                        kejadian dicatat ke Telegram Admin.
                    </p>
                </div>

                <div
                    v-if="error"
                    class="anim-rise flex items-start gap-1.5 rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mt-0.5 h-3.5 w-3.5 shrink-0" /> {{ error }}
                </div>

                <div>
                    <label class="label" for="leave-teacher">Pengajar</label>
                    <select
                        id="leave-teacher"
                        v-model="form.teacher_id"
                        class="select"
                        :class="{ 'field-error': !!fieldErrors.teacher_id }"
                        required
                    >
                        <option value="" disabled>Pilih pengajar…</option>
                        <option
                            v-for="teacher in teachers"
                            :key="teacher.id"
                            :value="String(teacher.id)"
                        >
                            {{ teacher.name
                            }}{{ teacher.is_self ? ' (Saya sendiri)' : ` — ${teacher.role}` }}
                        </option>
                    </select>
                    <p
                        v-if="selectedTeacher?.is_self"
                        class="mt-1 text-[11px] font-medium text-izin-ink"
                    >
                        Anda mengajukan izin untuk diri sendiri.
                    </p>
                    <p
                        v-if="fieldErrors.teacher_id"
                        class="anim-rise mt-1 text-xs font-medium text-alfa"
                    >
                        {{ fieldErrors.teacher_id }}
                    </p>
                </div>

                <div>
                    <label class="label" for="leave-date">Tanggal Izin</label>
                    <input
                        id="leave-date"
                        v-model="form.attendance_date"
                        type="date"
                        class="input"
                        :class="{ 'field-error': !!fieldErrors.attendance_date }"
                        required
                    />
                    <p
                        v-if="fieldErrors.attendance_date"
                        class="anim-rise mt-1 text-xs font-medium text-alfa"
                    >
                        {{ fieldErrors.attendance_date }}
                    </p>
                </div>

                <div>
                    <label class="label" for="leave-schedule"
                        >Sesi / Jam KBM
                        <span class="normal-case text-muted">(opsional)</span></label
                    >
                    <select
                        id="leave-schedule"
                        v-model="form.kbm_schedule_id"
                        class="select"
                        :class="{ 'field-error': !!fieldErrors.kbm_schedule_id }"
                        :disabled="!form.teacher_id"
                    >
                        <option value="">— Izin harian (tanpa sesi tertentu) —</option>
                        <option
                            v-for="slot in daySchedules"
                            :key="slot.id"
                            :value="String(slot.id)"
                        >
                            {{ slot.time }} WIB{{ slot.academic ? ' · ' + slot.academic : '' }}
                        </option>
                    </select>
                    <p
                        v-if="form.teacher_id && !selectedDayLabel"
                        class="mt-1 text-[11px] text-muted"
                    >
                        Pilih tanggal terlebih dahulu.
                    </p>
                    <p
                        v-else-if="form.teacher_id && daySchedules.length === 0"
                        class="mt-1 text-[11px] text-muted"
                    >
                        Tidak ada jadwal KBM pada hari {{ selectedDayLabel }}; izin tetap dapat
                        diajukan sebagai izin harian.
                    </p>
                    <p
                        v-if="fieldErrors.kbm_schedule_id"
                        class="anim-rise mt-1 text-xs font-medium text-alfa"
                    >
                        {{ fieldErrors.kbm_schedule_id }}
                    </p>
                </div>

                <div :class="{ 'anim-shake': shakeReason }">
                    <label class="label" for="leave-reason"
                        >Alasan Izin <span class="text-alfa">*</span></label
                    >
                    <textarea
                        id="leave-reason"
                        v-model="form.reason"
                        class="textarea"
                        :class="{ 'field-error': !!fieldErrors.reason }"
                        rows="3"
                        maxlength="500"
                        required
                        placeholder="Contoh: Sakit dan surat dokter terlampir, atau keperluan keluarga mendesak…"
                    />
                    <p
                        v-if="fieldErrors.reason"
                        class="anim-rise mt-1 flex items-center gap-1 text-xs font-semibold text-alfa"
                    >
                        <AlertCircle class="h-3.5 w-3.5" /> {{ fieldErrors.reason }}
                    </p>
                </div>

                <div class="btn-pair pt-1">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        :disabled="busy"
                        @click="
                            ((form.teacher_id = ''),
                            (form.kbm_schedule_id = ''),
                            (form.reason = ''),
                            (form.attendance_date = todayString()),
                            clearErrors())
                        "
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
                        <Send v-else class="h-4 w-4" /> Kirim Pengajuan Izin
                    </button>
                </div>
            </form>

            <!-- History -->
            <section class="card overflow-hidden">
                <div class="border-b border-line px-4 py-3 sm:px-5">
                    <h2 class="section-title flex items-center gap-2">
                        <Clock class="h-4 w-4 text-muted" /> Riwayat Pengajuan Saya
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        {{ history.length }} pengajuan terakhir beserta status ACC Supervisor dan
                        notifikasi WA.
                    </p>
                </div>

                <div v-if="history.length === 0" class="px-4 py-12 text-center text-xs text-muted">
                    Belum ada pengajuan izin pengajar dari akun Anda.
                </div>

                <div v-else v-stagger class="divide-y divide-slate-100">
                    <article v-for="row in history" :key="row.id" class="px-4 py-3.5 sm:px-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-display text-sm font-bold text-ink">
                                        {{ row.teacher ?? '-' }}
                                    </p>
                                    <span
                                        v-if="row.is_self"
                                        class="chip chip-warn !py-0.5 !text-[10px]"
                                        >Diri sendiri</span
                                    >
                                    <span
                                        class="chip !py-0.5 !text-[10px]"
                                        :class="approvalChip(row.approval_status)"
                                        >{{ row.approval_label }}</span
                                    >
                                    <WaBadge :wa="row.wa" />
                                </div>
                                <p
                                    class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted"
                                >
                                    <span class="inline-flex items-center gap-1"
                                        ><CalendarDays class="h-3.5 w-3.5" />
                                        {{ formatDate(row.date) }}</span
                                    >
                                    <span v-if="row.time" class="inline-flex items-center gap-1"
                                        ><Clock class="h-3.5 w-3.5" /> {{ row.time }} WIB</span
                                    >
                                    <span class="inline-flex items-center gap-1"
                                        ><UserRound class="h-3.5 w-3.5" /> Diajukan
                                        {{ formatDateTime(row.created_at) }}</span
                                    >
                                </p>
                            </div>
                            <StatusChip status="izin" label="Izin" />
                        </div>

                        <p
                            class="mt-2 rounded-xl bg-[color:var(--surface-2)] px-3 py-2 text-xs leading-relaxed text-ink"
                        >
                            {{ row.reason }}
                        </p>

                        <div
                            v-if="row.approver || row.approval_notes"
                            class="mt-2 text-[11px] leading-relaxed text-muted"
                        >
                            <span v-if="row.approver"
                                >Diputuskan oleh
                                <strong class="text-ink">{{ row.approver }}</strong>.</span
                            >
                            <span
                                v-if="row.approval_notes"
                                class="mt-1 block rounded-lg bg-[color:var(--surface-2)] px-3 py-2 text-ink"
                            >
                                <strong>Catatan Supervisor:</strong> {{ row.approval_notes }}
                            </span>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </AppShell>
</template>
