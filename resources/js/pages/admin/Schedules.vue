<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, CalendarClock, Clock, Info, Loader2, Pencil, Plus, Trash2 } from 'lucide-vue-next';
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

const props = defineProps<{
    schedules: ScheduleRow[];
    teachers: Array<{ id: number; name: string }>;
    groups: Array<{ id: number; name: string; teacher_id: number | null; academic_group_id: number | null }>;
    academics: Array<{ id: number; name: string }>;
    days: Array<{ value: number; label: string }>;
}>();

const activeAcademicId = ref<number | null>(props.academics[0]?.id ?? null);
const busy = ref(false);
const error = ref('');

const schedulesFor = (academicId: number) => props.schedules.filter((s) => s.academic_group_id === academicId);
const activeSchedules = computed(() => (activeAcademicId.value ? schedulesFor(activeAcademicId.value) : []));

const groupName = (id: number | null) => props.groups.find((g) => g.id === id)?.name ?? null;

const form = reactive<{
    open: boolean;
    id: number | null;
    academic_group_id: string | number;
    teacher_id: string | number;
    teaching_group_id: string | number;
    day_of_week: string | number;
    start_time: string;
    end_time: string;
}>({
    open: false,
    id: null,
    academic_group_id: props.academics[0]?.id ?? '',
    teacher_id: '',
    teaching_group_id: '',
    day_of_week: 1,
    start_time: '08:00',
    end_time: '09:30',
});

const formGroups = computed(() => props.groups.filter((g) => g.academic_group_id === Number(form.academic_group_id)));

const confirmDialog = reactive<{ open: boolean; schedule: ScheduleRow | null }>({ open: false, schedule: null });

function openForm(schedule?: ScheduleRow) {
    error.value = '';
    form.id = schedule?.id ?? null;
    form.academic_group_id = schedule?.academic_group_id ?? activeAcademicId.value ?? '';
    form.teacher_id = schedule?.teacher_id ?? '';
    form.teaching_group_id = schedule?.teaching_group_id ?? '';
    form.day_of_week = schedule?.day_of_week ?? 1;
    form.start_time = schedule?.start_time ?? '08:00';
    form.end_time = schedule?.end_time ?? '09:30';
    form.open = true;
}

function onAcademicChange() {
    if (!formGroups.value.some((g) => g.id === Number(form.teaching_group_id))) {
        form.teaching_group_id = '';
    }
}

function save() {
    if (busy.value) {
        return;
    }
    error.value = '';
    if (!form.academic_group_id) {
        error.value = 'Pilih akademik untuk jadwal KBM.';
        return;
    }
    if (form.end_time <= form.start_time) {
        error.value = 'Jam selesai harus setelah jam mulai.';
        return;
    }
    busy.value = true;
    const payload = {
        academic_group_id: Number(form.academic_group_id),
        teacher_id: form.teacher_id === '' ? null : Number(form.teacher_id),
        teaching_group_id: form.teaching_group_id === '' ? null : Number(form.teaching_group_id),
        day_of_week: Number(form.day_of_week),
        start_time: form.start_time,
        end_time: form.end_time,
    };
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.open = false;
        },
        onError: (errors: Record<string, string>) => {
            error.value = errors.schedule ?? Object.values(errors)[0] ?? 'Gagal menyimpan jadwal.';
        },
        onFinish: () => {
            busy.value = false;
        },
    };
    if (form.id) {
        router.put(schedulesRoutes.update.url(form.id), payload, options);
    } else {
        router.post(schedulesRoutes.store.url(), payload, options);
    }
}

function confirmDelete() {
    const schedule = confirmDialog.schedule;
    confirmDialog.open = false;
    if (!schedule) {
        return;
    }
    router.delete(schedulesRoutes.destroy.url(schedule.id), { preserveScroll: true });
}
</script>

<template>
    <AppShell title="Pengaturan Jam KBM" subtitle="Atur jadwal KBM sesuai akademik masing-masing.">
        <template #actions>
            <button type="button" class="btn btn-primary btn-motion" :disabled="academics.length === 0" @click="openForm()">
                <Plus class="h-4 w-4" /> Tambah Jadwal
            </button>
        </template>

        <div class="mb-4 flex items-start gap-2.5 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-relaxed text-sky-800">
            <Info class="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                <strong>Aturan jadwal efektif:</strong> setiap akademik memiliki jam KBM sendiri. Jadwal khusus pengajar (bila diisi)
                menggantikan jadwal akademik <em>hanya pada hari yang sama</em>; pada hari lain pengajar mengikuti jadwal akademiknya.
                Hari Minggu (7) dapat digunakan bila diperlukan.
            </p>
        </div>

        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="seg flex-wrap" role="tablist" aria-label="Akademik">
                <button
                    v-for="academic in academics"
                    :key="academic.id"
                    type="button"
                    role="tab"
                    class="seg-btn"
                    :class="{ 'seg-btn-active': activeAcademicId === academic.id }"
                    :aria-selected="activeAcademicId === academic.id"
                    @click="activeAcademicId = academic.id"
                >
                    {{ academic.name }} ({{ schedulesFor(academic.id).length }})
                </button>
                <span v-if="academics.length === 0" class="px-2 text-xs text-slate-400">Belum ada akademik</span>
            </div>
            <p class="inline-flex items-center gap-1.5 text-xs text-slate-500"><CalendarClock class="h-3.5 w-3.5" /> Perubahan jadwal dikirim ke Telegram Admin.</p>
        </div>

        <div class="card overflow-hidden">
            <div v-if="academics.length === 0" class="flex flex-col items-center px-4 py-14 text-center">
                <Clock class="h-10 w-10 text-slate-300" />
                <p class="mt-2 text-sm font-semibold text-slate-600">Tambahkan akademik melalui menu Kelompok terlebih dahulu</p>
            </div>
            <div v-else-if="activeSchedules.length === 0" class="flex flex-col items-center px-4 py-14 text-center">
                <Clock class="h-10 w-10 text-slate-300" />
                <p class="mt-2 text-sm font-semibold text-slate-600">Belum ada jadwal KBM untuk akademik ini</p>
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Pengajar</th>
                            <th>Kelompok</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody v-stagger>
                        <tr v-for="schedule in activeSchedules" :key="schedule.id">
                            <td class="font-semibold text-ink">{{ schedule.day_label }}</td>
                            <td class="mono font-semibold">{{ schedule.start_time }}–{{ schedule.end_time }} <span class="text-[10px] font-normal text-slate-400">WIB</span></td>
                            <td class="text-sm">{{ schedule.teacher ?? 'Semua pengajar' }}</td>
                            <td class="text-sm text-slate-600">{{ groupName(schedule.teaching_group_id) ?? '—' }}</td>
                            <td>
                                <div class="btn-pair justify-end">
                                    <button type="button" class="btn btn-outline btn-sm pair-item" style="--pair-index: 0" @click="openForm(schedule)">
                                        <Pencil class="h-3.5 w-3.5" /> Edit
                                    </button>
                                    <button type="button" class="btn btn-danger-soft btn-sm pair-item" style="--pair-index: 1" @click="(confirmDialog.schedule = schedule), (confirmDialog.open = true)">
                                        <Trash2 class="h-3.5 w-3.5" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form modal -->
        <Modal :open="form.open" :title="form.id ? 'Edit Jadwal KBM' : 'Tambah Jadwal KBM'" @close="form.open = false">
            <form class="space-y-4" @submit.prevent="save">
                <div v-if="error" class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>

                <div>
                    <label class="label" for="sc-academic">Akademik</label>
                    <select id="sc-academic" v-model="form.academic_group_id" class="select" required @change="onAcademicChange">
                        <option value="" disabled>Pilih akademik…</option>
                        <option v-for="a in academics" :key="a.id" :value="a.id">{{ a.name }}</option>
                    </select>
                </div>

                <div>
                    <label class="label" for="sc-teacher">Pengajar <span class="normal-case text-slate-400">(opsional)</span></label>
                    <select id="sc-teacher" v-model="form.teacher_id" class="select">
                        <option value="">Semua pengajar akademik</option>
                        <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                    </select>
                    <p class="mt-1 text-[11px] text-slate-400">Kosongkan agar jadwal berlaku untuk semua pengajar di akademik ini.</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="sc-day">Hari</label>
                        <select id="sc-day" v-model="form.day_of_week" class="select">
                            <option v-for="day in days" :key="day.value" :value="day.value">{{ day.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="sc-group">Kelompok Pengajar (opsional)</label>
                        <select id="sc-group" v-model="form.teaching_group_id" class="select">
                            <option value="">— Semua / tidak spesifik —</option>
                            <option v-for="g in formGroups" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label" for="sc-start">Jam Mulai</label>
                        <input id="sc-start" v-model="form.start_time" type="time" class="input" required />
                    </div>
                    <div>
                        <label class="label" for="sc-end">Jam Selesai</label>
                        <input id="sc-end" v-model="form.end_time" type="time" class="input" required />
                    </div>
                </div>
            </form>
            <template #footer>
                <div class="btn-pair">
                    <button type="button" class="btn btn-outline pair-item" style="--pair-index: 0" @click="form.open = false">Batal</button>
                    <button type="button" class="btn btn-primary pair-item" style="--pair-index: 1" :disabled="busy" @click="save">
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan Jadwal
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Delete confirm -->
        <Modal :open="confirmDialog.open" title="Hapus Jadwal KBM" max-width="max-w-md" @close="confirmDialog.open = false">
            <p class="text-sm leading-relaxed text-slate-600">
                Hapus jadwal {{ confirmDialog.schedule?.academic_group }} {{ confirmDialog.schedule?.day_label }} {{ confirmDialog.schedule?.start_time }}–{{ confirmDialog.schedule?.end_time }} WIB?
                Jadwal yang sudah memiliki riwayat absensi tidak dapat dihapus.
            </p>
            <template #footer>
                <div class="btn-pair">
                    <button type="button" class="btn btn-outline pair-item" style="--pair-index: 0" @click="confirmDialog.open = false">Batal</button>
                    <button type="button" class="btn btn-danger pair-item" style="--pair-index: 1" @click="confirmDelete">
                        <Trash2 class="h-4 w-4" /> Ya, Hapus
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
