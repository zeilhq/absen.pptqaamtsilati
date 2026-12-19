<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, Layers, Loader2, Pencil, Plus, Trash2, Users } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatPercent } from '@/lib/format';
import groupRoutes from '@/routes/admin/groups';

interface AcademicRow {
    id: number;
    name: string;
    code: string | null;
    description: string | null;
    leader: string | null;
    leader_id: number | null;
    sort_order: number | null;
    teaching_groups_count: number;
    levels: Array<{ id: number; name: string; order: number }>;
    teachers: Array<{
        id: number;
        name: string;
        role: string;
        role_label: string;
        is_own_group: boolean;
    }>;
}
interface TeachingGroupRow {
    id: number;
    name: string;
    teacher_id: number;
    teacher: string | null;
    academic_group_id: number | null;
    academic_group: string | null;
    academic_level_id: number | null;
    level: string | null;
    students: Array<{ id: number; nis: string; name: string }>;
    attendance: {
        hadir: number;
        alfa: number;
        izin: number;
        total: number;
        hadir_percentage: number;
    };
}
interface TeacherOption {
    id: number;
    name: string;
    role: string;
    role_label: string;
    is_active: boolean;
}
interface StudentOption {
    id: number;
    nis: string;
    name: string;
    status_label: string;
    current_academic_group_id: number | null;
    current_level_id: number | null;
}

const props = defineProps<{
    period: { label: string };
    selectedAcademicId?: number | null;
    academicGroups: AcademicRow[];
    teachingGroups: TeachingGroupRow[];
    teachers: TeacherOption[];
    students: StudentOption[];
}>();

const visibleAcademicGroups = computed(() =>
    props.selectedAcademicId
        ? props.academicGroups.filter((group) => group.id === props.selectedAcademicId)
        : props.academicGroups,
);

const error = ref('');
const busy = ref(false);

/* Teaching group form */
const tgForm = reactive<{
    open: boolean;
    id: number | null;
    name: string;
    academic_group_id: string;
    academic_level_id: string;
    teacher_id: string;
}>({
    open: false,
    id: null,
    name: '',
    academic_group_id: '',
    academic_level_id: '',
    teacher_id: '',
});
const formLevels = computed(
    () => props.academicGroups.find((g) => g.id === Number(tgForm.academic_group_id))?.levels ?? [],
);
const pengajarOptions = computed(() => props.teachers.filter((t) => t.role === 'pengajar'));

function openGroupForm(group?: TeachingGroupRow) {
    error.value = '';
    tgForm.id = group?.id ?? null;
    tgForm.name = group?.name ?? '';
    tgForm.academic_group_id = group?.academic_group_id ? String(group.academic_group_id) : '';
    tgForm.academic_level_id = group?.academic_level_id ? String(group.academic_level_id) : '';
    tgForm.teacher_id = group?.teacher_id ? String(group.teacher_id) : '';
    tgForm.open = true;
}

function saveGroup() {
    if (busy.value) {
        return;
    }
    busy.value = true;
    error.value = '';
    const payload = {
        name: tgForm.name,
        academic_group_id: tgForm.academic_group_id || null,
        academic_level_id: tgForm.academic_level_id || null,
        teacher_id: Number(tgForm.teacher_id),
    };
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            tgForm.open = false;
        },
        onError: (errors: Record<string, string>) => {
            error.value = Object.values(errors)[0] ?? 'Gagal menyimpan kelompok pengajar.';
        },
        onFinish: () => {
            busy.value = false;
        },
    };
    if (tgForm.id) {
        router.put(groupRoutes.teaching.update.url(tgForm.id), payload, options);
    } else {
        router.post(groupRoutes.teaching.store.url(), payload, options);
    }
}

function deleteGroup(group: TeachingGroupRow) {
    if (window.confirm(`Hapus kelompok pengajar ${group.name}?`)) {
        router.delete(groupRoutes.teaching.destroy.url(group.id), { preserveScroll: true });
    }
}

/* Student assignment */
const memberForm = reactive<{
    open: boolean;
    group: TeachingGroupRow | null;
    selected: number[];
    search: string;
}>({
    open: false,
    group: null,
    selected: [],
    search: '',
});
const memberCandidates = computed(() => {
    const q = memberForm.search.trim().toLowerCase();
    const academicId = memberForm.group?.academic_group_id ?? null;
    return props.students.filter((s) => {
        const matchQ = !q || s.name.toLowerCase().includes(q) || s.nis.includes(q);
        const matchAcademic =
            !academicId ||
            !s.current_academic_group_id ||
            s.current_academic_group_id === academicId;
        return matchQ && matchAcademic;
    });
});

function openMembers(group: TeachingGroupRow) {
    memberForm.group = group;
    memberForm.selected = group.students.map((s) => s.id);
    memberForm.search = '';
    memberForm.open = true;
}

function toggleMember(id: number) {
    memberForm.selected = memberForm.selected.includes(id)
        ? memberForm.selected.filter((item) => item !== id)
        : [...memberForm.selected, id];
}

function saveMembers() {
    if (!memberForm.group) {
        return;
    }
    router.put(
        groupRoutes.teaching.students.url(memberForm.group.id),
        { student_ids: memberForm.selected },
        {
            preserveScroll: true,
            onSuccess: () => {
                memberForm.open = false;
            },
        },
    );
}

/* Academic group form */
const agForm = reactive<{
    open: boolean;
    id: number | null;
    name: string;
    code: string;
    description: string;
    leader_id: string;
}>({
    open: false,
    id: null,
    name: '',
    code: '',
    description: '',
    leader_id: '',
});

function openAcademicForm(group?: AcademicRow) {
    error.value = '';
    agForm.id = group?.id ?? null;
    agForm.name = group?.name ?? '';
    agForm.code = group?.code ?? '';
    agForm.description = group?.description ?? '';
    agForm.leader_id = group?.leader_id ? String(group.leader_id) : '';
    agForm.open = true;
}

function saveAcademic() {
    error.value = '';
    const payload = {
        name: agForm.name,
        code: agForm.code || null,
        description: agForm.description || null,
        leader_id: agForm.leader_id || null,
    };
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            agForm.open = false;
        },
        onError: (errors: Record<string, string>) => {
            error.value = Object.values(errors)[0] ?? 'Gagal menyimpan akademik.';
        },
    };
    if (agForm.id) {
        router.put(groupRoutes.academic.update.url(agForm.id), payload, options);
    } else {
        router.post(groupRoutes.academic.store.url(), payload, options);
    }
}

function deleteAcademic(group: AcademicRow) {
    if (window.confirm(`Hapus akademik ${group.name}?`)) {
        router.delete(groupRoutes.academic.destroy.url(group.id), { preserveScroll: true });
    }
}

const akademikLeaders = computed(() => props.teachers.filter((t) => t.role === 'akademik'));
</script>

<template>
    <AppShell
        title="Kelompok"
        :subtitle="`Akademik, sub-level, kelompok pengajar, dan anggota • ${period.label}`"
    >
        <template #actions>
            <div class="btn-pair">
                <button
                    type="button"
                    class="btn btn-outline btn-motion pair-item"
                    style="--pair-index: 0"
                    @click="openAcademicForm()"
                >
                    <Plus class="h-4 w-4" /> Akademik
                </button>
                <button
                    type="button"
                    class="btn btn-primary btn-motion pair-item"
                    style="--pair-index: 1"
                    @click="openGroupForm()"
                >
                    <Plus class="h-4 w-4" /> Kelompok Pengajar
                </button>
            </div>
        </template>

        <div class="space-y-4">
            <!-- Academic groups -->
            <section>
                <h2 class="section-title mb-2 flex items-center gap-2">
                    <Layers class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Akademik &
                    Sub-Level
                </h2>
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    <article
                        v-for="group in visibleAcademicGroups"
                        :key="group.id"
                        class="card card-pad"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-bold text-ink">
                                    {{ group.name }}
                                </h3>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    Ketua: {{ group.leader || '—' }} •
                                    {{ group.teaching_groups_count }} kelompok
                                </p>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-icon !h-7 !w-7"
                                    :aria-label="`Edit ${group.name}`"
                                    @click="openAcademicForm(group)"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-icon !h-7 !w-7 text-alfa"
                                    :aria-label="`Hapus ${group.name}`"
                                    @click="deleteAcademic(group)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                        <p
                            v-if="group.description"
                            class="mt-1.5 text-[11px] leading-relaxed text-slate-500"
                        >
                            {{ group.description }}
                        </p>
                        <div class="mt-2.5">
                            <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">
                                Sub-Level
                            </p>
                            <div class="mt-1 flex flex-wrap gap-1">
                                <span
                                    v-for="level in group.levels"
                                    :key="level.id"
                                    class="chip chip-neutral !py-0.5 !text-[10px]"
                                    >{{ level.name }}</span
                                >
                                <span
                                    v-if="group.levels.length === 0"
                                    class="text-[11px] text-slate-400"
                                    >Belum ada</span
                                >
                            </div>
                        </div>
                        <div class="mt-2.5">
                            <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">
                                Pengajar
                            </p>
                            <div class="mt-1 flex flex-wrap gap-1">
                                <span
                                    v-for="teacher in group.teachers"
                                    :key="teacher.id"
                                    class="chip !py-0.5 !text-[10px]"
                                    :class="teacher.is_own_group ? 'chip-accent' : 'chip-neutral'"
                                    >{{ teacher.name }}</span
                                >
                                <span
                                    v-if="group.teachers.length === 0"
                                    class="text-[11px] text-slate-400"
                                    >Belum ada — atur di Akademik & Jam KBM</span
                                >
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Teaching groups -->
            <section>
                <h2 class="section-title mb-2 flex items-center gap-2">
                    <Users class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Kelompok Pengajar
                </h2>
                <div
                    v-if="teachingGroups.length === 0"
                    class="card flex flex-col items-center px-4 py-12 text-center"
                >
                    <Users class="h-10 w-10 text-slate-300" />
                    <p class="mt-2 text-sm font-semibold text-slate-600">
                        Belum ada kelompok pengajar.
                    </p>
                </div>
                <div v-else class="grid gap-3 lg:grid-cols-2">
                    <article v-for="group in teachingGroups" :key="group.id" class="card card-pad">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-ink">{{ group.name }}</h3>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    {{ group.academic_group || 'Umum'
                                    }}<span v-if="group.level"> • {{ group.level }}</span> •
                                    Pengajar: {{ group.teacher || '—' }}
                                </p>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    @click="openMembers(group)"
                                >
                                    <Users class="h-3 w-3" /> Anggota ({{ group.students.length }})
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-icon !h-7 !w-7"
                                    :aria-label="`Edit ${group.name}`"
                                    @click="openGroupForm(group)"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-icon !h-7 !w-7 text-alfa"
                                    :aria-label="`Hapus ${group.name}`"
                                    @click="deleteGroup(group)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>

                        <!-- Attendance proportion -->
                        <div class="mt-3">
                            <div
                                class="flex items-center justify-between text-[11px] font-medium text-slate-500"
                            >
                                <span
                                    >Proporsi kehadiran ({{ group.attendance.total }} catatan)</span
                                >
                                <span class="mono font-bold text-hadir"
                                    >{{
                                        formatPercent(group.attendance.hadir_percentage)
                                    }}
                                    hadir</span
                                >
                            </div>
                            <div
                                class="mt-1.5 flex h-2 w-full overflow-hidden rounded-full bg-slate-100"
                            >
                                <div
                                    class="h-full"
                                    :style="{
                                        width: `${group.attendance.total ? (group.attendance.hadir / group.attendance.total) * 100 : 0}%`,
                                        background: 'var(--hadir)',
                                    }"
                                />
                                <div
                                    class="h-full"
                                    :style="{
                                        width: `${group.attendance.total ? (group.attendance.alfa / group.attendance.total) * 100 : 0}%`,
                                        background: 'var(--alfa)',
                                    }"
                                />
                                <div
                                    class="h-full"
                                    :style="{
                                        width: `${group.attendance.total ? (group.attendance.izin / group.attendance.total) * 100 : 0}%`,
                                        background: 'var(--izin)',
                                    }"
                                />
                            </div>
                            <div class="mt-1.5 flex flex-wrap gap-1 text-[10px]">
                                <span class="chip chip-hadir !py-0 !text-[10px]"
                                    >Hadir {{ group.attendance.hadir }}</span
                                >
                                <span class="chip chip-alfa !py-0 !text-[10px]"
                                    >Alfa {{ group.attendance.alfa }}</span
                                >
                                <span class="chip chip-izin !py-0 !text-[10px]"
                                    >Izin {{ group.attendance.izin }}</span
                                >
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-1">
                            <span
                                v-for="student in group.students"
                                :key="student.id"
                                class="chip chip-neutral !text-[11px]"
                            >
                                {{ student.name
                                }}<span class="mono font-normal text-slate-400">{{
                                    student.nis
                                }}</span>
                            </span>
                            <span
                                v-if="group.students.length === 0"
                                class="text-[11px] text-slate-400"
                                >Belum ada anggota.</span
                            >
                        </div>
                    </article>
                </div>
            </section>
        </div>

        <!-- Teaching group modal -->
        <Modal
            :open="tgForm.open"
            :title="tgForm.id ? 'Edit Kelompok Pengajar' : 'Tambah Kelompok Pengajar'"
            max-width="max-w-lg"
            @close="tgForm.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="error"
                    class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>
                <div>
                    <label class="label" for="tg-name">Nama Kelompok</label>
                    <input
                        id="tg-name"
                        v-model="tgForm.name"
                        class="input"
                        maxlength="100"
                        placeholder="Halaqah Yanbu'a 1"
                    />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="tg-academic">Akademik</label>
                        <select
                            id="tg-academic"
                            v-model="tgForm.academic_group_id"
                            class="select"
                            @change="tgForm.academic_level_id = ''"
                        >
                            <option value="">— Umum —</option>
                            <option
                                v-for="group in academicGroups"
                                :key="group.id"
                                :value="group.id"
                            >
                                {{ group.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="tg-level">Sub-Level</label>
                        <select
                            id="tg-level"
                            v-model="tgForm.academic_level_id"
                            class="select"
                            :disabled="formLevels.length === 0"
                        >
                            <option value="">—</option>
                            <option v-for="level in formLevels" :key="level.id" :value="level.id">
                                {{ level.name }}
                            </option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label" for="tg-teacher">Pengajar</label>
                    <select id="tg-teacher" v-model="tgForm.teacher_id" class="select">
                        <option value="" disabled>Pilih pengajar…</option>
                        <option
                            v-for="teacher in pengajarOptions"
                            :key="teacher.id"
                            :value="teacher.id"
                        >
                            {{ teacher.name }}
                        </option>
                    </select>
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="tgForm.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="busy"
                        @click="saveGroup"
                    >
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Members modal -->
        <Modal
            :open="memberForm.open"
            :title="`Anggota — ${memberForm.group?.name ?? ''}`"
            max-width="max-w-xl"
            @close="memberForm.open = false"
        >
            <div class="space-y-3">
                <input
                    v-model="memberForm.search"
                    type="search"
                    class="input"
                    placeholder="Cari nama atau NIS…"
                    aria-label="Cari santri"
                />
                <p class="text-[11px] text-slate-500">
                    Terpilih {{ memberForm.selected.length }} santri. Menambah anggota akan
                    memperbarui marhalah & level santri sesuai kelompok ini.
                </p>
                <div class="max-h-72 space-y-1 overflow-y-auto">
                    <label
                        v-for="student in memberCandidates"
                        :key="student.id"
                        class="flex items-center gap-2 rounded-xl border border-line px-3 py-2 text-xs"
                    >
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded accent-indigo-600"
                            :checked="memberForm.selected.includes(student.id)"
                            @change="toggleMember(student.id)"
                        />
                        <span class="flex-1 font-medium text-slate-700">{{ student.name }}</span>
                        <span class="mono text-[11px] text-slate-400">{{ student.nis }}</span>
                    </label>
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="memberForm.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        @click="saveMembers"
                    >
                        Simpan Anggota
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Academic form modal -->
        <Modal
            :open="agForm.open"
            :title="agForm.id ? 'Edit Akademik' : 'Tambah Akademik'"
            max-width="max-w-md"
            @close="agForm.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="error"
                    class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700"
                >
                    {{ error }}
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="ag-name">Nama Akademik</label>
                        <input
                            id="ag-name"
                            v-model="agForm.name"
                            class="input"
                            maxlength="100"
                            placeholder="Yanbu'a"
                        />
                    </div>
                    <div>
                        <label class="label" for="ag-code">Kode</label>
                        <input
                            id="ag-code"
                            v-model="agForm.code"
                            class="input mono"
                            maxlength="30"
                            placeholder="yanbu"
                        />
                    </div>
                </div>
                <div>
                    <label class="label" for="ag-leader">Ketua Akademik</label>
                    <select id="ag-leader" v-model="agForm.leader_id" class="select">
                        <option value="">— Belum ditunjuk —</option>
                        <option
                            v-for="leader in akademikLeaders"
                            :key="leader.id"
                            :value="leader.id"
                        >
                            {{ leader.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="ag-desc">Deskripsi</label>
                    <textarea
                        id="ag-desc"
                        v-model="agForm.description"
                        rows="2"
                        class="textarea"
                        maxlength="500"
                    />
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="agForm.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        @click="saveAcademic"
                    >
                        Simpan
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
