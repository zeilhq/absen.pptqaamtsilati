<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, ClipboardList, Loader2, Plus, Trash2 } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatDate, todayString } from '@/lib/format';
import testRoutes from '@/routes/admin/tests';

interface AcademicRow {
    id: number;
    name: string;
    code: string | null;
    levels: Array<{ id: number; name: string }>;
    stats: { lulus: number; gagal: number; her: number };
}
interface GroupRow {
    id: number;
    name: string;
    academic_group_id: number | null;
    academic_group: string | null;
}
interface StudentOption {
    id: number;
    nis: string;
    name: string;
    current_academic_group_id: number | null;
}
interface TestRow {
    id: number;
    student_id: number;
    student: { id: number; nis: string; name: string } | null;
    academic_group_id: number;
    academic_group: string | null;
    academic_level_id: number | null;
    level: string | null;
    teaching_group_id: number | null;
    teaching_group: string | null;
    test_name: string;
    stage: string | null;
    score: string | null;
    result: string;
    result_label: string;
    attempt_number: number;
    notes: string | null;
    test_date: string | null;
}

const props = defineProps<{
    academics: AcademicRow[];
    groups: GroupRow[];
    students: StudentOption[];
    tests: TestRow[];
    filters: { academic_group_id: number | null; teaching_group_id: number | null };
}>();

const academicFilter = ref<string>(
    props.filters.academic_group_id ? String(props.filters.academic_group_id) : '',
);
const groupFilter = ref<string>(
    props.filters.teaching_group_id ? String(props.filters.teaching_group_id) : '',
);
watch(
    () => props.filters,
    (next) => {
        academicFilter.value = next.academic_group_id ? String(next.academic_group_id) : '';
        groupFilter.value = next.teaching_group_id ? String(next.teaching_group_id) : '';
    },
    { deep: true },
);
const busy = ref(false);
const error = ref('');

const filterGroups = computed(() =>
    props.groups.filter(
        (g) => !academicFilter.value || g.academic_group_id === Number(academicFilter.value),
    ),
);

function reload() {
    const query: Record<string, string | number> = {};
    if (academicFilter.value) {
        query.academic_group_id = academicFilter.value;
    }
    if (groupFilter.value) {
        query.teaching_group_id = groupFilter.value;
    }
    router.get(testRoutes.index.url(), query, { preserveScroll: true, preserveState: true });
}

function onAcademicFilterChange() {
    groupFilter.value = '';
    reload();
}

const form = reactive<{
    open: boolean;
    student_id: string;
    academic_group_id: string;
    academic_level_id: string;
    teaching_group_id: string;
    test_name: string;
    stage: string;
    score: string;
    result: 'lulus' | 'gagal' | 'her';
    notes: string;
    test_date: string;
}>({
    open: false,
    student_id: '',
    academic_group_id: '',
    academic_level_id: '',
    teaching_group_id: '',
    test_name: '',
    stage: '',
    score: '',
    result: 'lulus',
    notes: '',
    test_date: todayString(),
});

const formLevels = computed(
    () => props.academics.find((a) => a.id === Number(form.academic_group_id))?.levels ?? [],
);
const formGroups = computed(() =>
    props.groups.filter(
        (g) => !form.academic_group_id || g.academic_group_id === Number(form.academic_group_id),
    ),
);
const formStudents = computed(() =>
    props.students.filter(
        (s) =>
            !form.academic_group_id ||
            !s.current_academic_group_id ||
            s.current_academic_group_id === Number(form.academic_group_id),
    ),
);

function openForm(academicId?: number) {
    error.value = '';
    form.student_id = '';
    form.academic_group_id = academicId ? String(academicId) : academicFilter.value || '';
    form.academic_level_id = '';
    form.teaching_group_id = groupFilter.value || '';
    form.test_name = '';
    form.stage = '';
    form.score = '';
    form.result = 'lulus';
    form.notes = '';
    form.test_date = todayString();
    form.open = true;
}

function save() {
    if (busy.value) {
        return;
    }
    busy.value = true;
    error.value = '';
    router.post(
        testRoutes.store.url(),
        {
            student_id: Number(form.student_id),
            academic_group_id: Number(form.academic_group_id),
            academic_level_id: form.academic_level_id ? Number(form.academic_level_id) : null,
            teaching_group_id: form.teaching_group_id ? Number(form.teaching_group_id) : null,
            test_name: form.test_name,
            stage: form.stage || null,
            score: form.score || null,
            result: form.result,
            notes: form.notes || null,
            test_date: form.test_date,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                form.open = false;
            },
            onError: (errors: Record<string, string>) => {
                error.value = Object.values(errors)[0] ?? 'Gagal menyimpan hasil tes.';
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

function remove(test: TestRow) {
    if (
        window.confirm(
            `Hapus hasil tes ${test.test_name} (Tes ke-${test.attempt_number}) milik ${test.student?.name ?? 'santri'}?`,
        )
    ) {
        router.delete(testRoutes.destroy.url(test.id), { preserveScroll: true });
    }
}

function resultChip(result: string): string {
    return result === 'lulus' ? 'chip-ok' : result === 'gagal' ? 'chip-danger' : 'chip-warn';
}
</script>

<template>
    <AppShell
        title="Input Tes"
        subtitle="Catat hasil Lulus / Gagal / HER. Nama tes yang sama untuk santri yang sama otomatis bernomor Tes ke-2, ke-3, dst."
    >
        <template #actions>
            <button type="button" class="btn btn-primary btn-motion" @click="openForm()">
                <Plus class="h-4 w-4" /> Input Hasil Tes
            </button>
        </template>

        <!-- Stats per academic -->
        <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="academic in academics" :key="academic.id" class="card card-pad">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-ink">{{ academic.name }}</h2>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            {{ academic.levels.length }} tahap / sub-level
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline btn-sm"
                        @click="openForm(academic.id)"
                    >
                        <Plus class="h-3 w-3" /> Tes
                    </button>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span class="chip chip-ok">Lulus {{ academic.stats.lulus }}</span>
                    <span class="chip chip-danger">Gagal {{ academic.stats.gagal }}</span>
                    <span class="chip chip-warn">HER {{ academic.stats.her }}</span>
                </div>
                <p class="mt-2 text-[11px] leading-relaxed text-slate-500">
                    {{ academic.levels.map((l) => l.name).join(' • ') || 'Belum ada tahap.' }}
                </p>
            </article>
        </div>

        <!-- Filters -->
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <select
                v-model="academicFilter"
                class="select !w-auto"
                aria-label="Filter akademik"
                @change="onAcademicFilterChange"
            >
                <option value="">Semua akademik</option>
                <option v-for="academic in academics" :key="academic.id" :value="academic.id">
                    {{ academic.name }}
                </option>
            </select>
            <select
                v-model="groupFilter"
                class="select !w-auto"
                aria-label="Filter kelompok"
                @change="reload"
            >
                <option value="">Semua kelompok</option>
                <option v-for="group in filterGroups" :key="group.id" :value="group.id">
                    {{ group.name }}
                </option>
            </select>
            <span class="ml-auto text-xs text-slate-500">{{ tests.length }} hasil tes terbaru</span>
        </div>

        <div class="card overflow-hidden">
            <div
                v-if="tests.length === 0"
                class="flex flex-col items-center px-4 py-14 text-center"
            >
                <ClipboardList class="h-10 w-10 text-slate-300" />
                <p class="mt-2 text-sm font-semibold text-slate-600">Belum ada hasil tes.</p>
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Santri</th>
                            <th>Akademik / Tahap</th>
                            <th>Nama Tes</th>
                            <th class="text-center">Nilai</th>
                            <th>Hasil</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody v-stagger>
                        <tr v-for="test in tests" :key="test.id">
                            <td class="whitespace-nowrap text-xs text-slate-600">
                                {{ formatDate(test.test_date) }}
                            </td>
                            <td>
                                <p class="text-sm font-semibold text-ink">
                                    {{ test.student?.name ?? '—' }}
                                </p>
                                <p class="mono text-[11px] text-slate-500">
                                    {{ test.student?.nis }}
                                </p>
                            </td>
                            <td class="text-xs text-slate-600">
                                <p class="font-semibold">{{ test.academic_group }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ test.level || test.stage || '—'
                                    }}<span v-if="test.teaching_group">
                                        • {{ test.teaching_group }}</span
                                    >
                                </p>
                            </td>
                            <td class="text-xs text-slate-600">
                                <p class="font-semibold text-ink">
                                    {{ test.test_name }}
                                    <span class="chip chip-neutral !py-0 !text-[10px]"
                                        >Tes ke-{{ test.attempt_number }}</span
                                    >
                                </p>
                                <p v-if="test.notes" class="mt-0.5 text-[11px] text-slate-500">
                                    {{ test.notes }}
                                </p>
                            </td>
                            <td class="mono text-center text-xs">{{ test.score || '—' }}</td>
                            <td>
                                <span
                                    class="chip !py-0.5 !text-[10px]"
                                    :class="resultChip(test.result)"
                                    >{{ test.result_label }}</span
                                >
                            </td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    class="btn btn-danger-soft btn-sm"
                                    @click="remove(test)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal
            :open="form.open"
            title="Input Hasil Tes"
            max-width="max-w-2xl"
            @close="form.open = false"
        >
            <form class="space-y-3" @submit.prevent="save">
                <div
                    v-if="error"
                    class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="ts-student">Santri</label>
                        <select id="ts-student" v-model="form.student_id" class="select" required>
                            <option value="" disabled>Pilih santri…</option>
                            <option
                                v-for="student in formStudents"
                                :key="student.id"
                                :value="student.id"
                            >
                                {{ student.name }} ({{ student.nis }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="ts-date">Tanggal Tes</label>
                        <input
                            id="ts-date"
                            v-model="form.test_date"
                            type="date"
                            class="input"
                            required
                        />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="ts-academic">Blok Akademik</label>
                        <select
                            id="ts-academic"
                            v-model="form.academic_group_id"
                            class="select"
                            required
                            @change="
                                form.academic_level_id = '';
                                form.teaching_group_id = '';
                                form.stage = '';
                            "
                        >
                            <option value="" disabled>Pilih akademik…</option>
                            <option
                                v-for="academic in academics"
                                :key="academic.id"
                                :value="academic.id"
                            >
                                {{ academic.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="ts-level">Tahap / Level</label>
                        <select
                            id="ts-level"
                            v-model="form.academic_level_id"
                            class="select"
                            :disabled="formLevels.length === 0"
                            @change="
                                form.stage =
                                    formLevels.find((l) => l.id === Number(form.academic_level_id))
                                        ?.name ?? ''
                            "
                        >
                            <option value="">—</option>
                            <option v-for="level in formLevels" :key="level.id" :value="level.id">
                                {{ level.name }}
                            </option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="ts-group">Nama Kelompok</label>
                        <select id="ts-group" v-model="form.teaching_group_id" class="select">
                            <option value="">—</option>
                            <option v-for="group in formGroups" :key="group.id" :value="group.id">
                                {{ group.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="ts-stage">Keterangan Tahap</label>
                        <input
                            id="ts-stage"
                            v-model="form.stage"
                            class="input"
                            maxlength="100"
                            placeholder="mis. Jilid 3 / Tes Akhir"
                        />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="label" for="ts-name">Nama Tes</label>
                        <input
                            id="ts-name"
                            v-model="form.test_name"
                            class="input"
                            required
                            maxlength="120"
                            placeholder="mis. Tes Jilid 3"
                        />
                    </div>
                    <div>
                        <label class="label" for="ts-score">Nilai</label>
                        <input
                            id="ts-score"
                            v-model="form.score"
                            class="input"
                            maxlength="30"
                            placeholder="85 / A"
                        />
                    </div>
                </div>
                <div>
                    <label class="label" for="ts-result">Keterangan Hasil</label>
                    <select id="ts-result" v-model="form.result" class="select">
                        <option value="lulus">Lulus</option>
                        <option value="gagal">Gagal</option>
                        <option value="her">HER (Ulang / Her)</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="ts-notes">Catatan Petugas</label>
                    <textarea
                        id="ts-notes"
                        v-model="form.notes"
                        rows="2"
                        class="textarea"
                        maxlength="1000"
                    />
                </div>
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
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan Hasil
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
