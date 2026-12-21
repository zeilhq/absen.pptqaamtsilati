<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, Clock, Loader2, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import schedulesRoutes from '@/routes/admin/schedules';

interface ScheduleRow {
    id: number;
    teacher_id: number | null;
    teacher?: string | null;
    teaching_group_id: number | null;
    academic_group_id: number | null;
    academic_group?: string | null;
    day_of_week: number;
    day_label: string;
    start_time: string;
    end_time: string;
    is_custom: boolean;
}

interface KbmSession {
    key: string;
    number: number;
    label: string;
    start_time: string;
    end_time: string;
    duration: string;
    dayValues: number[];
    days: string[];
    schedules: ScheduleRow[];
}

const props = defineProps<{
    selectedAcademicId?: number | null;
    schedules: ScheduleRow[];
    academics: Array<{ id: number; name: string }>;
    days: Array<{ value: number; label: string }>;
}>();

const activeAcademicId = computed<number | null>(
    () => props.selectedAcademicId ?? props.academics[0]?.id ?? null,
);
const activeAcademicName = computed(
    () => props.academics.find((a) => a.id === activeAcademicId.value)?.name ?? 'Akademik',
);
const activeSchedules = computed(() =>
    activeAcademicId.value
        ? props.schedules.filter((s) => s.academic_group_id === activeAcademicId.value)
        : [],
);

function durationMinutes(start: string, end: string): number {
    const [sh, sm] = start.split(':').map(Number);
    const [eh, em] = end.split(':').map(Number);
    if ([sh, sm, eh, em].some((n) => Number.isNaN(n))) {
        return 0;
    }
    return Math.max(0, eh * 60 + em - (sh * 60 + sm));
}

function formatDuration(minutes: number): string {
    if (minutes <= 0) {
        return '—';
    }
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    if (hours > 0 && mins > 0) {
        return `${hours} jam ${mins} menit`;
    }
    if (hours > 0) {
        return `${hours} jam`;
    }
    return `${mins} menit`;
}

const kbmSessions = computed<KbmSession[]>(() => {
    const map = new Map<
        string,
        {
            start_time: string;
            end_time: string;
            duration: string;
            dayValues: number[];
            days: string[];
            schedules: ScheduleRow[];
        }
    >();

    for (const s of activeSchedules.value) {
        const key = `${s.start_time}-${s.end_time}`;
        const existing = map.get(key) ?? {
            start_time: s.start_time,
            end_time: s.end_time,
            duration: formatDuration(durationMinutes(s.start_time, s.end_time)),
            dayValues: [],
            days: [],
            schedules: [],
        };
        if (!existing.dayValues.includes(s.day_of_week)) {
            existing.dayValues.push(s.day_of_week);
            existing.days.push(s.day_label);
        }
        existing.schedules.push(s);
        map.set(key, existing);
    }

    return Array.from(map.entries())
        .sort(([, a], [, b]) => a.start_time.localeCompare(b.start_time))
        .map(([key, session], idx) => ({
            key,
            ...session,
            number: idx + 1,
            label: `KBM ${idx + 1}`,
        }));
});

const busy = ref(false);
const error = ref('');

const form = reactive<{
    open: boolean;
    editingSession: KbmSession | null;
    academic_group_id: string | number;
    selectedDays: number[];
    start_time: string;
    end_time: string;
}>({
    open: false,
    editingSession: null,
    academic_group_id: props.selectedAcademicId ?? props.academics[0]?.id ?? '',
    selectedDays: props.days.map((d) => d.value),
    start_time: '08:00',
    end_time: '09:30',
});

const formDuration = computed(() =>
    formatDuration(durationMinutes(form.start_time, form.end_time)),
);

const confirmDialog = reactive<{ open: boolean; session: KbmSession | null }>({
    open: false,
    session: null,
});

function toggleSessionDay(dayValue: number) {
    form.selectedDays = form.selectedDays.includes(dayValue)
        ? form.selectedDays.filter((d) => d !== dayValue)
        : [...form.selectedDays, dayValue];
}

function openSessionForm(session?: KbmSession) {
    error.value = '';
    form.editingSession = session ?? null;
    form.academic_group_id = activeAcademicId.value ?? props.academics[0]?.id ?? '';
    form.selectedDays = session ? [...session.dayValues] : props.days.map((d) => d.value);
    form.start_time = session?.start_time ?? '08:00';
    form.end_time = session?.end_time ?? '09:30';
    form.open = true;
}

type Op =
    | { kind: 'create'; day: number }
    | { kind: 'update'; id: number; day: number }
    | { kind: 'delete'; id: number };

function runOps(ops: Op[], index: number) {
    if (index >= ops.length) {
        busy.value = false;
        form.open = false;
        return;
    }
    const op = ops[index];
    const onError = (errors: Record<string, string>) => {
        error.value = errors.schedule ?? Object.values(errors)[0] ?? 'Gagal menyimpan sesi KBM.';
        busy.value = false;
    };
    const onSuccess = () => {
        runOps(ops, index + 1);
    };
    if (op.kind === 'create') {
        router.post(
            schedulesRoutes.store.url(),
            {
                academic_group_id: Number(form.academic_group_id),
                teacher_id: null,
                teaching_group_id: null,
                day_of_week: op.day,
                start_time: form.start_time,
                end_time: form.end_time,
            },
            { preserveScroll: true, onSuccess, onError },
        );
    } else if (op.kind === 'update') {
        router.put(
            schedulesRoutes.update.url(op.id),
            {
                academic_group_id: Number(form.academic_group_id),
                teacher_id: null,
                teaching_group_id: null,
                day_of_week: op.day,
                start_time: form.start_time,
                end_time: form.end_time,
            },
            { preserveScroll: true, onSuccess, onError },
        );
    } else {
        router.delete(schedulesRoutes.destroy.url(op.id), {
            preserveScroll: true,
            onSuccess,
            onError,
        });
    }
}

function save() {
    if (busy.value) {
        return;
    }
    error.value = '';
    if (!form.academic_group_id) {
        error.value = 'Pilih akademik untuk sesi KBM.';
        return;
    }
    if (form.end_time <= form.start_time) {
        error.value = 'Jam selesai harus setelah jam mulai.';
        return;
    }
    if (form.selectedDays.length === 0) {
        error.value = 'Pilih minimal 1 hari untuk sesi KBM ini.';
        return;
    }

    const sortedDays = [...form.selectedDays].sort((a, b) => a - b);
    const ops: Op[] = [];

    if (form.editingSession) {
        const existingByDay = new Map<number, ScheduleRow>();
        for (const s of form.editingSession.schedules) {
            existingByDay.set(s.day_of_week, s);
        }
        for (const day of sortedDays) {
            const existing = existingByDay.get(day);
            if (existing) {
                ops.push({ kind: 'update', id: existing.id, day });
            } else {
                ops.push({ kind: 'create', day });
            }
        }
        for (const [day, row] of existingByDay.entries()) {
            if (!sortedDays.includes(day)) {
                ops.push({ kind: 'delete', id: row.id });
            }
        }
    } else {
        for (const day of sortedDays) {
            ops.push({ kind: 'create', day });
        }
    }

    busy.value = true;
    runOps(ops, 0);
}

function runDeletes(ids: number[], index: number) {
    if (index >= ids.length) {
        return;
    }
    router.delete(schedulesRoutes.destroy.url(ids[index]), {
        preserveScroll: true,
        onSuccess: () => runDeletes(ids, index + 1),
    });
}

function confirmDelete() {
    const session = confirmDialog.session;
    confirmDialog.open = false;
    if (!session) {
        return;
    }
    runDeletes(
        session.schedules.map((s) => s.id),
        0,
    );
}
</script>

<template>
    <AppShell title="Jam KBM" :subtitle="`Pengaturan sesi waktu KBM • ${activeAcademicName}`">
        <template #actions>
            <button
                type="button"
                class="btn btn-primary btn-motion"
                :disabled="academics.length === 0"
                @click="openSessionForm()"
            >
                <Plus class="h-4 w-4" /> Tambah Sesi KBM
            </button>
        </template>

        <div
            v-if="academics.length === 0"
            class="card flex flex-col items-center px-4 py-14 text-center"
        >
            <Clock class="h-10 w-10 text-muted opacity-50" />
            <p class="mt-2 text-sm font-semibold text-ink">
                Tambahkan akademik melalui menu Pengaturan terlebih dahulu
            </p>
        </div>
        <div
            v-else-if="kbmSessions.length === 0"
            class="card flex flex-col items-center px-4 py-14 text-center"
        >
            <Clock class="h-10 w-10 text-muted opacity-50" />
            <p class="mt-2 text-sm font-semibold text-ink">
                Belum ada sesi KBM untuk {{ activeAcademicName }}
            </p>
        </div>

        <div v-else class="space-y-3">
            <p class="text-xs text-muted">
                <strong class="text-ink">{{ activeAcademicName }}</strong> memiliki
                <strong class="mono text-ink">{{ kbmSessions.length }}</strong> sesi jam KBM untuk
                diabsen.
            </p>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="session in kbmSessions"
                    :key="session.key"
                    class="card card-pad flex flex-col justify-between gap-3 transition-colors hover:border-[color:var(--ink)]/20"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="chip chip-accent !py-0.5 !text-xs font-bold">
                                {{ session.label }}
                            </span>
                            <span class="mono text-[11px] font-medium text-muted">
                                {{ session.duration }}
                            </span>
                        </div>
                        <p class="mono font-display text-xl font-bold tracking-tight text-ink">
                            {{ session.start_time }}–{{ session.end_time }}
                            <span class="text-xs font-normal text-muted">WIB</span>
                        </p>
                        <div class="flex flex-wrap gap-1 pt-1">
                            <span
                                v-for="day in session.days"
                                :key="`${session.key}-${day}`"
                                class="chip chip-neutral !px-2 !py-0.5 !text-[10px]"
                            >
                                {{ day }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-1.5 border-t border-line pt-2.5">
                        <button
                            type="button"
                            class="btn btn-outline btn-sm"
                            @click="openSessionForm(session)"
                        >
                            <Pencil class="h-3.5 w-3.5" /> Edit
                        </button>
                        <button
                            type="button"
                            class="btn btn-danger-soft btn-sm"
                            @click="
                                ((confirmDialog.session = session), (confirmDialog.open = true))
                            "
                        >
                            <Trash2 class="h-3.5 w-3.5" /> Hapus
                        </button>
                    </div>
                </article>
            </div>
        </div>

        <!-- Session form modal -->
        <Modal
            :open="form.open"
            :title="form.editingSession ? `Edit ${form.editingSession.label}` : 'Tambah Sesi KBM'"
            @close="form.open = false"
        >
            <form class="space-y-4" @submit.prevent="save">
                <div
                    v-if="error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>

                <div>
                    <label class="label" for="sc-academic">Akademik</label>
                    <select
                        id="sc-academic"
                        v-model="form.academic_group_id"
                        class="select"
                        required
                    >
                        <option value="" disabled>Pilih akademik…</option>
                        <option v-for="a in academics" :key="a.id" :value="a.id">
                            {{ a.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label class="label !mb-0">Berlaku pada hari</label>
                        <button
                            type="button"
                            class="text-[11px] font-semibold text-ink underline-offset-2 hover:underline"
                            @click="
                                form.selectedDays =
                                    form.selectedDays.length === days.length
                                        ? []
                                        : days.map((d) => d.value)
                            "
                        >
                            {{
                                form.selectedDays.length === days.length
                                    ? 'Batal semua'
                                    : 'Pilih semua'
                            }}
                        </button>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="day in days"
                            :key="day.value"
                            type="button"
                            class="inline-flex h-8 cursor-pointer items-center justify-center rounded-lg border px-3 text-xs transition-all active:scale-95"
                            :class="
                                form.selectedDays.includes(day.value)
                                    ? 'border-[color:var(--accent)] bg-[color:var(--accent)] font-bold text-[color:var(--accent-ink)]'
                                    : 'border-line bg-[color:var(--surface-2)] font-medium text-muted hover:border-[color:var(--ink)]/40 hover:text-ink'
                            "
                            :aria-pressed="form.selectedDays.includes(day.value)"
                            @click="toggleSessionDay(day.value)"
                        >
                            {{ day.label }}
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label" for="sc-start">Jam Mulai</label>
                        <input
                            id="sc-start"
                            v-model="form.start_time"
                            type="time"
                            class="input"
                            required
                        />
                    </div>
                    <div>
                        <label class="label" for="sc-end">Jam Selesai</label>
                        <input
                            id="sc-end"
                            v-model="form.end_time"
                            type="time"
                            class="input"
                            required
                        />
                    </div>
                </div>
                <p class="text-[11px] text-muted">
                    Durasi sesi: <strong class="mono text-ink">{{ formDuration }}</strong>
                </p>
            </form>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="form.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="busy"
                        @click="save"
                    >
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Delete confirm -->
        <Modal
            :open="confirmDialog.open"
            :title="`Hapus ${confirmDialog.session?.label ?? 'Sesi KBM'}`"
            max-width="max-w-md"
            @close="confirmDialog.open = false"
        >
            <p class="text-sm leading-relaxed text-muted">
                Hapus {{ confirmDialog.session?.label }} ({{ confirmDialog.session?.start_time }}–{{
                    confirmDialog.session?.end_time
                }}
                WIB) beserta {{ confirmDialog.session?.schedules.length ?? 0 }} jadwal hari aktif?
                Jadwal yang sudah memiliki riwayat absensi tidak dapat dihapus.
            </p>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="confirmDialog.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-danger pair-item"
                        style="--pair-index: 1"
                        @click="confirmDelete"
                    >
                        <Trash2 class="h-4 w-4" /> Ya, Hapus
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
