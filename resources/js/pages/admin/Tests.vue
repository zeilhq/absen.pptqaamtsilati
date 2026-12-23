<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, ChevronRight, ClipboardCheck, Loader2, Plus, Trash2 } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatDate, todayString } from '@/lib/format';
import testRoutes from '@/routes/admin/tests';

interface AcademicRow {
    id: number;
    name: string;
    code: string | null;
    stats: { lulus: number; gagal: number; her: number };
}
interface StudentTestItem {
    id: number;
    test_name: string;
    result: 'lulus' | 'her' | 'gagal';
    result_label: string;
    attempt_number: number;
    notes: string | null;
    test_date: string | null;
}
interface GroupStudent {
    id: number;
    nis: string;
    name: string;
    latest_test: {
        id: number;
        result: 'lulus' | 'her' | 'gagal';
        result_label: string;
        test_date: string | null;
        attempt_number: number;
    } | null;
    tests: StudentTestItem[];
}
interface GroupRow {
    id: number;
    name: string;
    teacher_name: string;
    academic_group_id: number | null;
    academic_group: string | null;
    students: GroupStudent[];
}

const props = defineProps<{
    baseUrl?: string;
    canDelete?: boolean;
    academics: AcademicRow[];
    groups: GroupRow[];
    filters: { academic_group_id: number | null; teaching_group_id: number | null };
}>();

const testsBaseUrl = computed(() => props.baseUrl ?? testRoutes.index.url());
const allowDelete = computed(() => props.canDelete !== false);

const selectedGroupId = ref<number | null>(props.filters.teaching_group_id ?? null);
const historyStudentId = ref<number | null>(null);
const busy = ref(false);
const error = ref('');

watch(
    () => props.filters.academic_group_id,
    () => {
        selectedGroupId.value = null;
        historyStudentId.value = null;
    },
);

const activeAcademic = computed(
    () =>
        props.academics.find((a) => a.id === props.filters.academic_group_id) ??
        props.academics[0] ??
        null,
);

const selectedGroup = computed(
    () => props.groups.find((g) => g.id === selectedGroupId.value) ?? null,
);

const historyStudent = computed(
    () => selectedGroup.value?.students.find((s) => s.id === historyStudentId.value) ?? null,
);

const backHref = computed(() =>
    activeAcademic.value
        ? `${testsBaseUrl.value}?academic_group_id=${activeAcademic.value.id}`
        : testsBaseUrl.value,
);

const resultOptions: Array<{
    value: 'lulus' | 'her' | 'gagal';
    label: string;
    activeClass: string;
    idleClass: string;
}> = [
    {
        value: 'lulus',
        label: 'Lulus',
        activeClass: 'border-hadir bg-hadir text-white font-bold',
        idleClass:
            'border-line bg-[color:var(--surface-2)] text-muted hover:border-hadir/50 hover:text-hadir',
    },
    {
        value: 'her',
        label: 'Her',
        activeClass: 'border-izin bg-izin text-white font-bold',
        idleClass:
            'border-line bg-[color:var(--surface-2)] text-muted hover:border-izin/50 hover:text-izin',
    },
    {
        value: 'gagal',
        label: 'Gagal',
        activeClass: 'border-alfa bg-alfa text-white font-bold',
        idleClass:
            'border-line bg-[color:var(--surface-2)] text-muted hover:border-alfa/50 hover:text-alfa',
    },
];

function resultChipClass(result: string): string {
    if (result === 'lulus') {
        return 'chip-hadir';
    }
    if (result === 'her') {
        return 'chip-izin';
    }
    return 'chip-alfa';
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');
}

const inputModal = reactive<{
    open: boolean;
    test_name: string;
    test_date: string;
    result: 'lulus' | 'her' | 'gagal';
    notes: string;
}>({
    open: false,
    test_name: '',
    test_date: todayString(),
    result: 'lulus',
    notes: '',
});

function openHistory(student: GroupStudent) {
    historyStudentId.value = student.id;
}

function openInputModal() {
    error.value = '';
    const group = selectedGroup.value;
    inputModal.test_name = `Tes ${group?.academic_group ?? activeAcademic.value?.name ?? 'Akademik'}`;
    inputModal.test_date = todayString();
    inputModal.result = 'lulus';
    inputModal.notes = '';
    inputModal.open = true;
}

function saveTest() {
    const group = selectedGroup.value;
    const student = historyStudent.value;
    const academicId = group?.academic_group_id ?? activeAcademic.value?.id;
    if (!group || !student || !academicId || busy.value) {
        return;
    }
    if (!inputModal.test_name.trim()) {
        error.value = 'Judul tes wajib diisi.';
        return;
    }
    busy.value = true;
    error.value = '';
    router.post(
        testsBaseUrl.value,
        {
            student_id: student.id,
            academic_group_id: academicId,
            teaching_group_id: group.id,
            test_name: inputModal.test_name.trim(),
            result: inputModal.result,
            notes: inputModal.notes.trim() || null,
            test_date: inputModal.test_date || todayString(),
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                inputModal.open = false;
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

function deleteTest(test: StudentTestItem) {
    if (!allowDelete.value) {
        return;
    }
    if (window.confirm(`Hapus hasil tes "${test.test_name}"?`)) {
        router.delete(`${testsBaseUrl.value}/${test.id}`, {
            preserveScroll: true,
            preserveState: true,
        });
    }
}
</script>

<template>
    <AppShell
        :title="selectedGroup ? selectedGroup.teacher_name : 'Hasil Tes'"
        :subtitle="
            selectedGroup
                ? `${selectedGroup.name} • ${selectedGroup.students.length} santri`
                : `Pilih pengajar untuk melihat & input hasil tes • ${activeAcademic?.name ?? ''}`
        "
        :hide-sub-tabs="!!selectedGroup"
        :back-href="selectedGroup ? backHref : undefined"
    >
        <!-- Step 1: Daftar nama pengajar -->
        <div v-if="!selectedGroup">
            <div v-if="groups.length === 0" class="card card-pad py-12 text-center">
                <ClipboardCheck class="mx-auto h-10 w-10 text-muted opacity-50" />
                <p class="mt-2 text-sm font-semibold text-ink">
                    Belum ada pengajar di akademik ini.
                </p>
            </div>
            <div v-else class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <button
                    v-for="group in groups"
                    :key="group.id"
                    type="button"
                    class="card card-pad group flex cursor-pointer items-center gap-3.5 text-left transition hover:-translate-y-0.5 hover:border-[color:var(--ink)]/25"
                    @click="selectedGroupId = group.id"
                >
                    <div
                        class="mono flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[color:var(--surface-2)] text-xs font-bold text-ink"
                    >
                        {{ initials(group.teacher_name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display text-[15px] font-bold text-ink">
                            {{ group.teacher_name }}
                        </p>
                        <p class="truncate text-xs text-muted">{{ group.name }}</p>
                        <span class="chip chip-neutral mono mt-1.5 !px-2 !py-0.5 !text-[10px]">
                            {{ group.students.length }} santri
                        </span>
                    </div>
                    <ChevronRight
                        class="h-4 w-4 shrink-0 text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-ink"
                    />
                </button>
            </div>
        </div>

        <!-- Step 2: Daftar nama santri (klik untuk histori + input tes) -->
        <div v-else>
            <div v-if="selectedGroup.students.length === 0" class="card card-pad py-10 text-center">
                <p class="text-sm font-semibold text-ink">Belum ada santri di kelompok ini.</p>
            </div>
            <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <button
                    v-for="student in selectedGroup.students"
                    :key="student.id"
                    type="button"
                    class="card card-pad group flex cursor-pointer items-center gap-3 text-left transition hover:-translate-y-0.5 hover:border-[color:var(--ink)]/25"
                    @click="openHistory(student)"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-ink">{{ student.name }}</p>
                        <p class="mono text-[11px] text-muted">{{ student.nis }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <span
                                v-if="student.latest_test"
                                class="chip !px-2 !py-0.5 !text-[10px] font-bold uppercase"
                                :class="resultChipClass(student.latest_test.result)"
                            >
                                {{ student.latest_test.result_label }}
                            </span>
                            <span class="chip chip-neutral mono !px-2 !py-0.5 !text-[10px]">
                                {{ student.tests.length }} riwayat
                            </span>
                        </div>
                    </div>
                    <ChevronRight
                        class="h-4 w-4 shrink-0 text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-ink"
                    />
                </button>
            </div>
        </div>

        <!-- Modal Histori Tes Santri -->
        <Modal
            :open="!!historyStudent"
            :title="`Histori Tes — ${historyStudent?.name ?? ''}`"
            max-width="max-w-lg"
            @close="historyStudentId = null"
        >
            <div v-if="historyStudent" class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs text-muted">
                        Total
                        <strong class="mono text-ink">{{ historyStudent.tests.length }}</strong>
                        catatan tes
                    </p>
                    <button type="button" class="btn btn-primary btn-sm" @click="openInputModal">
                        <Plus class="h-3.5 w-3.5" /> Input Tes
                    </button>
                </div>

                <div
                    v-if="historyStudent.tests.length === 0"
                    class="rounded-xl border border-dashed border-line px-4 py-8 text-center text-xs text-muted"
                >
                    Belum ada riwayat tes untuk santri ini.
                </div>

                <ul v-else class="max-h-72 space-y-2 overflow-y-auto pr-0.5">
                    <li
                        v-for="test in historyStudent.tests"
                        :key="test.id"
                        class="rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3.5 py-2.5 text-xs"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-ink">{{ test.test_name }}</span>
                                    <span
                                        class="chip !px-2 !py-0.5 !text-[10px] font-bold uppercase"
                                        :class="resultChipClass(test.result)"
                                    >
                                        {{ test.result_label }}
                                    </span>
                                    <span
                                        v-if="test.attempt_number > 1"
                                        class="chip chip-neutral mono !px-1.5 !py-0.5 !text-[10px]"
                                    >
                                        ke-{{ test.attempt_number }}
                                    </span>
                                </div>
                                <p v-if="test.test_date" class="mono mt-0.5 text-[10px] text-muted">
                                    {{ formatDate(test.test_date) }}
                                </p>
                                <p v-if="test.notes" class="mt-1 leading-snug text-ink">
                                    {{ test.notes }}
                                </p>
                            </div>
                            <button
                                v-if="allowDelete"
                                type="button"
                                class="btn btn-ghost btn-icon !h-7 !w-7 shrink-0 text-alfa"
                                aria-label="Hapus riwayat tes"
                                @click="deleteTest(test)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </li>
                </ul>
            </div>
            <template #footer>
                <button type="button" class="btn btn-outline" @click="historyStudentId = null">
                    Tutup
                </button>
            </template>
        </Modal>

        <!-- Modal Input Tes -->
        <Modal
            :open="inputModal.open"
            :title="`Input Tes — ${historyStudent?.name ?? ''}`"
            max-width="max-w-md"
            @close="inputModal.open = false"
        >
            <form class="space-y-3.5" @submit.prevent="saveTest">
                <div
                    v-if="error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>

                <div>
                    <label class="label" for="input-test-name">Judul Tes</label>
                    <input
                        id="input-test-name"
                        v-model="inputModal.test_name"
                        type="text"
                        class="input"
                        maxlength="120"
                        placeholder="Contoh: Tasmi' Juz 30 / Tes Jilid 2"
                        required
                    />
                </div>

                <div>
                    <label class="label" for="input-test-date">Tanggal Tes</label>
                    <input
                        id="input-test-date"
                        v-model="inputModal.test_date"
                        type="date"
                        class="input"
                        required
                    />
                </div>

                <div>
                    <label class="label">Hasil Tes</label>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="opt in resultOptions"
                            :key="opt.value"
                            type="button"
                            class="inline-flex h-9 cursor-pointer items-center justify-center rounded-[9px] border px-2 text-xs transition-all active:scale-95"
                            :class="
                                inputModal.result === opt.value ? opt.activeClass : opt.idleClass
                            "
                            @click="inputModal.result = opt.value"
                        >
                            {{ opt.label }}
                        </button>
                    </div>
                </div>

                <div>
                    <label class="label" for="input-test-notes">Keterangan (opsional)</label>
                    <textarea
                        id="input-test-notes"
                        v-model="inputModal.notes"
                        rows="3"
                        maxlength="1000"
                        class="textarea"
                        placeholder="Catatan penguji, halaman, atau evaluasi…"
                    />
                </div>
            </form>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="inputModal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="busy"
                        @click="saveTest"
                    >
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
