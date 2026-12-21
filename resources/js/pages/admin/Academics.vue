<script setup lang="ts">
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    BookOpen,
    CalendarClock,
    CheckCircle2,
    Loader2,
    Pencil,
    Plus,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { Link } from '@inertiajs/vue3';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatPercent } from '@/lib/format';
import academicRoutes from '@/routes/admin/academics';
import levelRoutes from '@/routes/admin/academics/levels';
import groupAcademicRoutes from '@/routes/admin/groups/academic';
import scheduleRoutes from '@/routes/admin/schedules';

interface AcademicRow {
    id: number;
    name: string;
    code: string | null;
    description: string | null;
    leader_id: number | null;
    leader: string | null;
    sort_order: number | null;
    teaching_groups_count: number;
    students_count: number;
    levels: Array<{ id: number; name: string; order: number }>;
    teachers: Array<{
        id: number;
        name: string;
        role: string;
        role_label: string;
        is_own_group: boolean;
    }>;
    quality: {
        hadir: number;
        alfa: number;
        izin: number;
        total: number;
        hadir_percentage: number;
        setoran: number;
        setoran_percentage: number;
        rajin_hadir: boolean;
        rajin_setoran: boolean;
    };
}
interface TeacherOption {
    id: number;
    name: string;
    role: string;
    role_label?: string;
}
interface ScheduleRow {
    id: number;
    academic_group_id: number | null;
    day_label: string;
    start_time: string;
    end_time: string;
    time: string;
}

const props = defineProps<{
    period: { label: string };
    leaders: Array<{ id: number; name: string }>;
    academics: AcademicRow[];
    teachers: TeacherOption[];
    schedules: ScheduleRow[];
    days: Array<{ value: number; label: string }>;
}>();

const error = ref('');
const busy = ref(false);

const editForm = reactive<{
    open: boolean;
    academic: AcademicRow | null;
    leader_id: string;
    code: string;
    description: string;
}>({
    open: false,
    academic: null,
    leader_id: '',
    code: '',
    description: '',
});

function openEdit(academic: AcademicRow) {
    error.value = '';
    editForm.academic = academic;
    editForm.leader_id = academic.leader_id ? String(academic.leader_id) : '';
    editForm.code = academic.code ?? '';
    editForm.description = academic.description ?? '';
    editForm.open = true;
}

function saveEdit() {
    if (!editForm.academic || busy.value) {
        return;
    }
    busy.value = true;
    error.value = '';
    router.put(
        academicRoutes.update.url(editForm.academic.id),
        {
            leader_id: editForm.leader_id || null,
            code: editForm.code,
            description: editForm.description,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                editForm.open = false;
            },
            onError: (errors: Record<string, string>) => {
                error.value = Object.values(errors)[0] ?? 'Gagal memperbarui akademik.';
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

const levelModal = reactive<{
    open: boolean;
    academicId: number | null;
    id: number | null;
    name: string;
    order: string;
    error: string;
}>({
    open: false,
    academicId: null,
    id: null,
    name: '',
    order: '',
    error: '',
});

function openLevel(academicId: number, level?: { id: number; name: string; order: number }) {
    levelModal.academicId = academicId;
    levelModal.id = level?.id ?? null;
    levelModal.name = level?.name ?? '';
    levelModal.order = level ? String(level.order) : '';
    levelModal.error = '';
    levelModal.open = true;
}

function saveLevel() {
    levelModal.error = '';
    if (!levelModal.name.trim()) {
        levelModal.error = 'Nama sub-level wajib diisi.';
        return;
    }
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            levelModal.open = false;
        },
        onError: (errors: Record<string, string>) => {
            levelModal.error = Object.values(errors)[0] ?? 'Gagal menyimpan sub-level.';
        },
    };
    if (levelModal.id) {
        router.put(
            levelRoutes.update.url(levelModal.id),
            { name: levelModal.name, order: levelModal.order || null },
            options,
        );
    } else if (levelModal.academicId) {
        router.post(
            levelRoutes.store.url(levelModal.academicId),
            { name: levelModal.name, order: levelModal.order || null },
            options,
        );
    }
}

function deleteLevel(level: { id: number; name: string }) {
    if (window.confirm(`Hapus sub-level ${level.name}?`)) {
        router.delete(levelRoutes.destroy.url(level.id), { preserveScroll: true });
    }
}

const assignForm = reactive<{
    open: boolean;
    academic: AcademicRow | null;
    selected: number[];
    own: number[];
}>({
    open: false,
    academic: null,
    selected: [],
    own: [],
});

function openAssign(academic: AcademicRow) {
    assignForm.academic = academic;
    assignForm.selected = academic.teachers.map((t) => t.id);
    assignForm.own = academic.teachers.filter((t) => t.is_own_group).map((t) => t.id);
    assignForm.open = true;
}

function saveAssign() {
    if (!assignForm.academic) {
        return;
    }
    router.put(
        groupAcademicRoutes.teachers.url(assignForm.academic.id),
        {
            members: assignForm.selected.map((id) => ({
                user_id: id,
                is_own_group: assignForm.own.includes(id),
            })),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                assignForm.open = false;
            },
        },
    );
}

function toggle(list: number[], id: number): number[] {
    return list.includes(id) ? list.filter((item) => item !== id) : [...list, id];
}

const schedulesFor = (academicId: number) =>
    props.schedules.filter((s) => s.academic_group_id === academicId);
</script>

<template>
    <AppShell
        title="Akademik & Jam KBM"
        :subtitle="`Kualitas kehadiran, pengajar, sub-level, dan jadwal KBM • ${period.label}`"
    >
        <template #actions>
            <Link :href="scheduleRoutes.index.url()" class="btn btn-outline btn-motion">
                <CalendarClock class="h-4 w-4" /> Atur Jam KBM
            </Link>
        </template>

        <div class="space-y-4">
            <div
                v-if="academics.length === 0"
                class="card flex flex-col items-center px-4 py-14 text-center"
            >
                <BookOpen class="h-10 w-10 text-muted opacity-50" />
                <p class="mt-2 text-sm font-semibold text-ink">Belum ada akademik.</p>
                <p class="mt-1 text-xs text-muted">Tambahkan akademik melalui menu Pengaturan.</p>
            </div>

            <article v-for="academic in academics" :key="academic.id" class="card card-pad">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display text-base font-bold text-ink">
                                {{ academic.name }}
                            </h2>
                            <span
                                v-if="academic.code"
                                class="chip chip-neutral mono !py-0.5 !text-[10px]"
                                >{{ academic.code }}</span
                            >
                            <span
                                class="chip !py-0.5 !text-[10px]"
                                :class="academic.quality.rajin_hadir ? 'chip-ok' : 'chip-warn'"
                            >
                                <CheckCircle2 v-if="academic.quality.rajin_hadir" class="h-3 w-3" />
                                {{
                                    academic.quality.rajin_hadir
                                        ? 'Rajin Hadir'
                                        : 'Kehadiran Perlu Perhatian'
                                }}
                            </span>
                            <span
                                class="chip !py-0.5 !text-[10px]"
                                :class="academic.quality.rajin_setoran ? 'chip-ok' : 'chip-warn'"
                            >
                                {{
                                    academic.quality.rajin_setoran
                                        ? 'Rajin Setoran'
                                        : 'Setoran Perlu Dorongan'
                                }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            {{ academic.description || 'Belum ada deskripsi.' }}
                        </p>
                        <p class="mt-1 text-xs text-muted">
                            Ketua Akademik:
                            <strong class="text-ink">{{
                                academic.leader || 'Belum ditunjuk'
                            }}</strong>
                            • {{ academic.students_count }} santri •
                            {{ academic.teaching_groups_count }} kelompok pengajar
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="btn btn-outline btn-sm"
                            @click="openEdit(academic)"
                        >
                            <Pencil class="h-3.5 w-3.5" /> Edit
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline btn-sm"
                            @click="openAssign(academic)"
                        >
                            <Users class="h-3.5 w-3.5" /> Pengajar
                        </button>
                    </div>
                </div>

                <!-- Quality metrics -->
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2.5"
                    >
                        <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">
                            Kehadiran
                        </p>
                        <p class="mono mt-1 text-xl font-extrabold text-hadir">
                            {{ formatPercent(academic.quality.hadir_percentage) }}
                        </p>
                        <div
                            class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-[color:var(--line)]"
                        >
                            <div
                                class="h-full"
                                :style="{
                                    width: `${academic.quality.hadir_percentage}%`,
                                    background: 'var(--hadir)',
                                }"
                            />
                        </div>
                        <p class="mt-1 text-[11px] text-muted">
                            {{ academic.quality.hadir }} hadir dari
                            {{ academic.quality.total }} catatan
                        </p>
                    </div>
                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2.5"
                    >
                        <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">
                            Rajin Isi Setoran
                        </p>
                        <p class="mono mt-1 text-xl font-extrabold text-izin">
                            {{ formatPercent(academic.quality.setoran_percentage) }}
                        </p>
                        <div
                            class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-[color:var(--line)]"
                        >
                            <div
                                class="h-full"
                                :style="{
                                    width: `${academic.quality.setoran_percentage}%`,
                                    background: 'var(--izin)',
                                }"
                            />
                        </div>
                        <p class="mt-1 text-[11px] text-muted">
                            {{ academic.quality.setoran }} hadir dengan setoran
                        </p>
                    </div>
                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2.5"
                    >
                        <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">
                            Alfa / Izin
                        </p>
                        <p class="mono mt-1 text-xl font-extrabold">
                            <span class="text-alfa">{{ academic.quality.alfa }}</span>
                            <span class="text-muted opacity-50"> / </span>
                            <span class="text-izin">{{ academic.quality.izin }}</span>
                        </p>
                        <p class="mt-1 text-[11px] text-muted">alfa / izin pada periode ini</p>
                    </div>
                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2.5"
                    >
                        <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">
                            Jam KBM Akademik
                        </p>
                        <div
                            v-if="schedulesFor(academic.id).length"
                            class="mt-1.5 flex flex-wrap gap-1"
                        >
                            <span
                                v-for="slot in schedulesFor(academic.id)"
                                :key="slot.id"
                                class="chip chip-izin mono !px-2 !py-0.5 !text-[10px]"
                                >{{ slot.day_label }} {{ slot.time }}</span
                            >
                        </div>
                        <p v-else class="mt-1 text-[11px] text-muted">
                            Belum ada jadwal KBM akademik.
                        </p>
                    </div>
                </div>

                <!-- Levels & teachers -->
                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold tracking-wide text-muted uppercase">
                                Sub-Level
                            </h3>
                            <button
                                type="button"
                                class="btn btn-outline btn-sm"
                                @click="openLevel(academic.id)"
                            >
                                <Plus class="h-3 w-3" /> Tambah
                            </button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span
                                v-for="level in academic.levels"
                                :key="level.id"
                                class="chip chip-neutral !gap-1 !text-[11px]"
                            >
                                {{ level.name }}
                                <button
                                    type="button"
                                    class="text-muted hover:text-ink"
                                    :aria-label="`Edit ${level.name}`"
                                    @click="openLevel(academic.id, level)"
                                >
                                    <Pencil class="h-3 w-3" />
                                </button>
                                <button
                                    type="button"
                                    class="text-muted hover:text-alfa"
                                    :aria-label="`Hapus ${level.name}`"
                                    @click="deleteLevel(level)"
                                >
                                    <Trash2 class="h-3 w-3" />
                                </button>
                            </span>
                            <span v-if="academic.levels.length === 0" class="text-xs text-muted"
                                >Belum ada sub-level.</span
                            >
                        </div>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold tracking-wide text-muted uppercase">
                            Pengajar Terlibat
                        </h3>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span
                                v-for="teacher in academic.teachers"
                                :key="teacher.id"
                                class="chip !text-[11px]"
                                :class="teacher.is_own_group ? 'chip-accent' : 'chip-neutral'"
                            >
                                {{ teacher.name
                                }}<span class="font-normal opacity-70"
                                    >• {{ teacher.role_label }}</span
                                >
                            </span>
                            <span v-if="academic.teachers.length === 0" class="text-xs text-muted"
                                >Belum ada pengajar ditugaskan.</span
                            >
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <!-- Edit academic -->
        <Modal
            :open="editForm.open"
            :title="`Edit Akademik — ${editForm.academic?.name ?? ''}`"
            max-width="max-w-lg"
            @close="editForm.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="ac-leader">Ketua Akademik</label>
                        <select id="ac-leader" v-model="editForm.leader_id" class="select">
                            <option value="">— Belum ditunjuk —</option>
                            <option v-for="leader in leaders" :key="leader.id" :value="leader.id">
                                {{ leader.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="ac-code">Kode</label>
                        <input
                            id="ac-code"
                            v-model="editForm.code"
                            class="input mono"
                            maxlength="30"
                        />
                    </div>
                </div>
                <div>
                    <label class="label" for="ac-desc">Deskripsi</label>
                    <textarea
                        id="ac-desc"
                        v-model="editForm.description"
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
                        @click="editForm.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="busy"
                        @click="saveEdit"
                    >
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Level modal -->
        <Modal
            :open="levelModal.open"
            :title="levelModal.id ? 'Edit Sub-Level' : 'Tambah Sub-Level'"
            max-width="max-w-md"
            @close="levelModal.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="levelModal.error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    {{ levelModal.error }}
                </div>
                <div>
                    <label class="label" for="lv-name">Nama Sub-Level</label>
                    <input
                        id="lv-name"
                        v-model="levelModal.name"
                        class="input"
                        maxlength="80"
                        placeholder="Taqiyyah 1"
                    />
                </div>
                <div>
                    <label class="label" for="lv-order">Urutan (opsional)</label>
                    <input
                        id="lv-order"
                        v-model="levelModal.order"
                        type="number"
                        min="0"
                        class="input"
                    />
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="levelModal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        @click="saveLevel"
                    >
                        Simpan
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Teacher assignment -->
        <Modal
            :open="assignForm.open"
            :title="`Pengajar — ${assignForm.academic?.name ?? ''}`"
            max-width="max-w-lg"
            @close="assignForm.open = false"
        >
            <p class="mb-2 text-xs text-muted">
                Centang pengajar yang terlibat. Tandai “kelompok sendiri” untuk pengajar utama
                akademik.
            </p>
            <div class="max-h-72 space-y-1.5 overflow-y-auto">
                <label
                    v-for="teacher in teachers"
                    :key="teacher.id"
                    class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2 text-sm transition-colors hover:border-[color:var(--ink)]/20"
                >
                    <span class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded accent-[var(--accent)]"
                            :checked="assignForm.selected.includes(teacher.id)"
                            @change="assignForm.selected = toggle(assignForm.selected, teacher.id)"
                        />
                        <span class="text-ink">{{ teacher.name }}</span>
                        <span class="text-[11px] text-muted">{{
                            teacher.role_label ?? teacher.role
                        }}</span>
                    </span>
                    <label
                        v-if="assignForm.selected.includes(teacher.id)"
                        class="flex items-center gap-1 text-[11px] text-muted"
                    >
                        <input
                            type="checkbox"
                            class="h-3.5 w-3.5 rounded accent-[var(--accent)]"
                            :checked="assignForm.own.includes(teacher.id)"
                            @change="assignForm.own = toggle(assignForm.own, teacher.id)"
                        />
                        Kelompok sendiri
                    </label>
                </label>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="assignForm.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        @click="saveAssign"
                    >
                        Simpan
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
