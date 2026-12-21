<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    ArrowUpCircle,
    CheckCircle2,
    ChevronDown,
    Clock,
    GraduationCap,
    Loader2,
    Plus,
    Save,
    Send,
    Trash2,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatDate } from '@/lib/format';
import adminRoutes from '@/routes/admin';
import akademikRoutes from '@/routes/akademik';

interface ChecklistItem {
    key: string;
    label: string;
    role: string;
    checked: boolean;
    editable: boolean;
}
interface Candidate {
    student_id: number;
    nis: string;
    name: string;
    from_academic_group: string | null;
    from_academic_group_id: number | null;
    level: string | null;
    to_academic_group: string;
    to_academic_group_id: number;
    destination_leader: string | null;
    checklist: ChecklistItem[];
    ready: boolean;
    promoted_at: string | null;
    admin_checked_at: string | null;
    leader_checked_at: string | null;
    notes: string | null;
    notified_at: string | null;
}
interface PromotedRow {
    id: number;
    student: string | null;
    nis: string | null;
    from: string | null;
    to: string | null;
    promoted_at: string | null;
    admin: string | null;
    leader: string | null;
    notified_at: string | null;
}

interface AddableStudent {
    student_id: number;
    nis: string;
    name: string;
    dormitory: string;
    academic_group_id: number | null;
    academic_group: string | null;
    groups: string[];
    is_candidate: boolean;
}

interface TeacherGroupRow {
    id: number;
    name: string;
    teacher_name: string;
    students: Array<{
        student_id: number;
        nis: string;
        name: string;
        is_candidate: boolean;
    }>;
}

const props = defineProps<{
    year: number;
    selectedAcademicId?: number | null;
    scope: 'admin' | 'akademik';
    students: Candidate[];
    addableStudents?: AddableStudent[];
    teacherGroups?: TeacherGroupRow[];
    promoted: PromotedRow[];
    academicStats: Array<{ id: number; name: string; students: number; leader: string | null }>;
    yearlyStats: { year: number; candidates: number; ready: number; promoted: number };
}>();

const expandedIds = ref<number[]>([]);
const expandedTeacherGroupIds = ref<number[]>([]);
const addModal = reactive<{
    open: boolean;
    academicId: number | null;
    academicName: string;
    search: string;
    selectedIds: number[];
}>({
    open: false,
    academicId: null,
    academicName: '',
    search: '',
    selectedIds: [],
});

function toggleCandidate(studentId: number) {
    expandedIds.value = expandedIds.value.includes(studentId)
        ? expandedIds.value.filter((id) => id !== studentId)
        : [...expandedIds.value, studentId];
}

function isExpanded(studentId: number): boolean {
    return expandedIds.value.includes(studentId);
}

function openAddModal() {
    const activeAcademic = props.academicStats.find((a) => a.id === props.selectedAcademicId);
    addModal.academicId = props.selectedAcademicId ?? null;
    addModal.academicName = activeAcademic?.name ?? 'Kandidat';
    addModal.search = '';
    addModal.selectedIds = [];
    expandedTeacherGroupIds.value = [];
    addModal.open = true;
}

function filteredTeacherGroups(): TeacherGroupRow[] {
    const q = addModal.search.trim().toLowerCase();
    return (props.teacherGroups ?? [])
        .map((group) => {
            if (!q) {
                return group;
            }
            const teacherMatch =
                group.teacher_name.toLowerCase().includes(q) ||
                group.name.toLowerCase().includes(q);
            const matchedStudents = teacherMatch
                ? group.students
                : group.students.filter(
                      (s) => s.name.toLowerCase().includes(q) || s.nis.includes(q),
                  );
            return { ...group, students: matchedStudents };
        })
        .filter((group) => !q || group.students.length > 0);
}

function isTeacherGroupExpanded(groupId: number): boolean {
    if (addModal.search.trim().length > 0) {
        return true;
    }
    return expandedTeacherGroupIds.value.includes(groupId);
}

function toggleTeacherGroup(groupId: number) {
    expandedTeacherGroupIds.value = expandedTeacherGroupIds.value.includes(groupId)
        ? expandedTeacherGroupIds.value.filter((id) => id !== groupId)
        : [...expandedTeacherGroupIds.value, groupId];
}

function toggleAddStudent(studentId: number) {
    addModal.selectedIds = addModal.selectedIds.includes(studentId)
        ? addModal.selectedIds.filter((id) => id !== studentId)
        : [...addModal.selectedIds, studentId];
}

const addingBusy = ref(false);

function runAddCandidates(ids: number[], index: number) {
    if (index >= ids.length) {
        addingBusy.value = false;
        addModal.open = false;
        return;
    }
    const id = ids[index];
    router.put(
        updateUrl(id),
        { checklist: [], notes: null },
        {
            preserveScroll: true,
            onSuccess: () => {
                if (!expandedIds.value.includes(id)) {
                    expandedIds.value.push(id);
                }
                runAddCandidates(ids, index + 1);
            },
            onError: () => {
                addingBusy.value = false;
            },
        },
    );
}

function removeCandidate(student: { student_id: number; name: string }) {
    if (!window.confirm(`Hapus ${student.name} dari daftar kandidat kenaikan tingkat?`)) {
        return;
    }
    router.delete(`/admin/promotions/${student.student_id}?year=${props.year}`, {
        preserveScroll: true,
        onSuccess: () => {
            expandedIds.value = expandedIds.value.filter((id) => id !== student.student_id);
        },
    });
}

function confirmAddCandidates() {
    if (addingBusy.value || addModal.selectedIds.length === 0) {
        return;
    }
    addingBusy.value = true;
    runAddCandidates([...addModal.selectedIds], 0);
}

const drafts = reactive<Record<number, { checklist: ChecklistItem[]; notes: string }>>({});
function syncDrafts(students: Candidate[]) {
    for (const key of Object.keys(drafts)) {
        delete drafts[Number(key)];
    }
    for (const student of students) {
        drafts[student.student_id] = {
            checklist: student.checklist.map((item) => ({ ...item })),
            notes: student.notes ?? '',
        };
    }
}
syncDrafts(props.students);
watch(
    () => props.students,
    (students) => syncDrafts(students),
);

const busyId = ref<number | null>(null);
const promotingId = ref<number | null>(null);

function updateUrl(studentId: number): string {
    return props.scope === 'admin'
        ? adminRoutes.promotions.update.url(studentId, { query: { year: props.year } })
        : akademikRoutes.promotions.update.url(studentId, { query: { year: props.year } });
}

function saveChecklist(student: Candidate) {
    const draft = drafts[student.student_id];
    if (!draft || busyId.value !== null) {
        return;
    }
    busyId.value = student.student_id;
    router.put(
        updateUrl(student.student_id),
        {
            checklist: draft.checklist.map((item) => ({ key: item.key, checked: item.checked })),
            notes: draft.notes || null,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                busyId.value = null;
            },
        },
    );
}

function promote(student: Candidate) {
    if (promotingId.value !== null) {
        return;
    }
    if (
        !window.confirm(
            `Pindahkan ${student.name} dari ${student.from_academic_group} ke ${student.to_academic_group}? Ketua Akademik tujuan akan diberi tahu.`,
        )
    ) {
        return;
    }
    promotingId.value = student.student_id;
    router.post(
        adminRoutes.promotions.promote.url(student.student_id, { query: { year: props.year } }),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                promotingId.value = null;
            },
        },
    );
}

const canEdit = (item: ChecklistItem) => item.editable;
</script>

<template>
    <AppShell
        title="Kenaikan Tingkat"
        :subtitle="`Checklist kesiapan Admin & Ketua Akademik • Tahun ${year}`"
    >
        <template #actions>
            <button
                type="button"
                class="btn btn-primary btn-motion"
                aria-label="Tambah kandidat kenaikan tingkat"
                @click="openAddModal"
            >
                <Plus class="h-4 w-4" /> Tambah Kandidat
            </button>
        </template>

        <div class="space-y-4">
            <!-- Yearly stats -->
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="card card-pad">
                    <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">
                        Kandidat {{ yearlyStats.year }}
                    </p>
                    <p class="mono mt-1 text-3xl font-extrabold text-ink">
                        {{ yearlyStats.candidates }}
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">
                        Siap Naik
                    </p>
                    <p class="mono mt-1 text-3xl font-extrabold text-hadir">
                        {{ yearlyStats.ready }}
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">
                        Sudah Pindah
                    </p>
                    <p class="mono mt-1 text-3xl font-extrabold text-ink">
                        {{ yearlyStats.promoted }}
                    </p>
                </div>
            </div>

            <!-- Candidates -->
            <div
                v-if="students.length === 0"
                class="card flex flex-col items-center px-4 py-14 text-center"
            >
                <GraduationCap class="h-10 w-10 text-muted opacity-50" />
                <p class="mt-2 text-sm font-semibold text-ink">
                    Tidak ada kandidat kenaikan tingkat untuk tahun ini.
                </p>
            </div>

            <article
                v-for="student in students"
                :key="student.student_id"
                class="card overflow-hidden transition-colors hover:border-[color:var(--ink)]/20"
            >
                <button
                    type="button"
                    class="flex w-full cursor-pointer flex-wrap items-center justify-between gap-3 px-4 py-3.5 text-left transition-colors hover:bg-[color:var(--surface-2)]/50"
                    :aria-expanded="isExpanded(student.student_id)"
                    @click="toggleCandidate(student.student_id)"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-ink">{{ student.name }}</h2>
                            <span class="mono text-[11px] text-muted">{{ student.nis }}</span>
                            <span v-if="student.ready" class="chip chip-ok !py-0.5 !text-[10px]"
                                ><CheckCircle2 class="h-3 w-3" /> Siap Naik Tingkat</span
                            >
                            <span v-else class="chip chip-warn !py-0.5 !text-[10px]"
                                ><Clock class="h-3 w-3" /> Checklist Belum Lengkap</span
                            >
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            <strong class="text-ink">{{ student.from_academic_group }}</strong>
                            <span v-if="student.level"> ({{ student.level }})</span>
                            <ArrowUpCircle class="mx-1 inline h-3.5 w-3.5 text-muted" />
                            <strong class="text-ink">{{ student.to_academic_group }}</strong>
                            <span class="text-muted">
                                • Ketua tujuan:
                                {{ student.destination_leader || 'belum ditunjuk' }}</span
                            >
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span v-if="student.promoted_at" class="chip chip-ok"
                            >Dipindahkan {{ formatDate(student.promoted_at.slice(0, 10)) }}</span
                        >
                        <ChevronDown
                            class="h-4 w-4 text-muted transition-transform duration-200"
                            :class="isExpanded(student.student_id) ? 'rotate-180' : ''"
                        />
                    </div>
                </button>

                <div
                    class="grid transition-[grid-template-rows] duration-200 ease-out"
                    :class="isExpanded(student.student_id) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                >
                    <div class="overflow-hidden">
                        <div
                            class="grid gap-3 border-t border-line px-4 py-3.5 lg:grid-cols-[minmax(0,1fr)_minmax(0,240px)]"
                        >
                            <div class="space-y-1.5">
                                <label
                                    v-for="(item, index) in drafts[student.student_id]?.checklist ??
                                    []"
                                    :key="item.key"
                                    class="flex items-start gap-2 rounded-xl border border-line px-3 py-2 text-xs transition-colors"
                                    :class="
                                        item.checked
                                            ? 'border-hadir/30 bg-hadir-soft/60'
                                            : 'bg-[color:var(--surface-2)]/50'
                                    "
                                >
                                    <input
                                        v-model="item.checked"
                                        type="checkbox"
                                        class="mt-0.5 h-4 w-4 rounded accent-[var(--accent)]"
                                        :disabled="!canEdit(item)"
                                    />
                                    <span class="flex-1">
                                        <span class="block font-semibold text-ink">{{
                                            item.label
                                        }}</span>
                                        <span class="text-[11px] text-muted"
                                            >{{
                                                item.role === 'admin'
                                                    ? 'Diisi Admin'
                                                    : 'Diisi Ketua Akademik'
                                            }}{{
                                                item.editable ? '' : ' • hanya bisa diisi perannya'
                                            }}</span
                                        >
                                    </span>
                                    <span class="text-[10px] text-muted">#{{ index + 1 }}</span>
                                </label>
                                <div>
                                    <label class="label" :for="`promo-notes-${student.student_id}`"
                                        >Catatan (opsional)</label
                                    >
                                    <textarea
                                        :id="`promo-notes-${student.student_id}`"
                                        v-model="drafts[student.student_id].notes"
                                        rows="2"
                                        class="textarea"
                                        maxlength="1000"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-col gap-2">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-motion"
                                    :disabled="busyId !== null"
                                    @click="saveChecklist(student)"
                                >
                                    <Loader2
                                        v-if="busyId === student.student_id"
                                        class="h-4 w-4 anim-spin"
                                    />
                                    <Save v-else class="h-4 w-4" /> Simpan Checklist
                                </button>
                                <button
                                    v-if="scope === 'admin'"
                                    type="button"
                                    class="btn btn-primary btn-motion"
                                    :disabled="
                                        !student.ready ||
                                        promotingId !== null ||
                                        !!student.promoted_at
                                    "
                                    @click="promote(student)"
                                >
                                    <Loader2
                                        v-if="promotingId === student.student_id"
                                        class="h-4 w-4 anim-spin"
                                    />
                                    <Send v-else class="h-4 w-4" />
                                    Pindahkan
                                </button>
                                <button
                                    v-if="scope === 'admin' && !student.promoted_at"
                                    type="button"
                                    class="btn btn-danger-soft btn-sm"
                                    @click="removeCandidate(student)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" /> Hapus Kandidat
                                </button>
                                <p class="text-[11px] leading-relaxed text-muted">
                                    Checklist tersimpan otomatis per tahun. Tombol Pindahkan hanya
                                    aktif bila semua item sudah dicentang; santri dipindah ke
                                    akademik tujuan dan Ketua Akademik tujuan diberi notifikasi.
                                </p>
                                <p v-if="student.notified_at" class="text-[11px] text-hadir">
                                    Notifikasi terkirim
                                    {{ formatDate(student.notified_at.slice(0, 10)) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Modal Tambah Kandidat (Accordion per Pengurus/Pengajar) -->
            <Modal
                :open="addModal.open"
                :title="`Tambah Kandidat — ${addModal.academicName}`"
                max-width="max-w-lg"
                @close="addModal.open = false"
            >
                <div class="space-y-3">
                    <input
                        v-model="addModal.search"
                        type="search"
                        class="input"
                        placeholder="Cari nama pengurus / pengajar atau santri…"
                    />
                    <div
                        v-if="filteredTeacherGroups().length === 0"
                        class="rounded-xl border border-dashed border-line px-4 py-8 text-center text-xs text-muted"
                    >
                        Tidak ada pengurus / santri yang cocok.
                    </div>
                    <div v-else class="max-h-80 space-y-2 overflow-y-auto pr-0.5">
                        <div
                            v-for="tGroup in filteredTeacherGroups()"
                            :key="tGroup.id"
                            class="overflow-hidden rounded-xl border border-line bg-[color:var(--surface-2)]/30"
                        >
                            <button
                                type="button"
                                class="flex w-full cursor-pointer items-center justify-between gap-2 px-3 py-2.5 text-left transition-colors hover:bg-[color:var(--surface-2)]/80"
                                @click="toggleTeacherGroup(tGroup.id)"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <ChevronDown
                                        class="h-4 w-4 shrink-0 text-muted transition-transform duration-200"
                                        :class="
                                            isTeacherGroupExpanded(tGroup.id) ? 'rotate-180' : ''
                                        "
                                    />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-ink">
                                            {{ tGroup.teacher_name }}
                                        </p>
                                        <p class="truncate text-xs text-muted">
                                            {{ tGroup.name }}
                                        </p>
                                    </div>
                                </div>
                                <span class="chip chip-neutral mono shrink-0 !py-0.5 !text-[11px]">
                                    {{ tGroup.students.length }} santri
                                </span>
                            </button>
                            <div
                                class="grid transition-[grid-template-rows] duration-200 ease-out"
                                :class="
                                    isTeacherGroupExpanded(tGroup.id)
                                        ? 'grid-rows-[1fr]'
                                        : 'grid-rows-[0fr]'
                                "
                            >
                                <div class="overflow-hidden">
                                    <div
                                        v-if="tGroup.students.length === 0"
                                        class="border-t border-line px-3 py-3 text-center text-xs text-muted"
                                    >
                                        Belum ada santri di kelompok ini.
                                    </div>
                                    <div v-else class="space-y-1 border-t border-line p-2">
                                        <label
                                            v-for="item in tGroup.students"
                                            :key="`${tGroup.id}-${item.student_id}`"
                                            class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm transition-colors hover:bg-[color:var(--surface-2)]"
                                        >
                                            <input
                                                v-if="!item.is_candidate"
                                                type="checkbox"
                                                class="h-4 w-4 rounded accent-[var(--accent)]"
                                                :checked="
                                                    addModal.selectedIds.includes(item.student_id)
                                                "
                                                @change="toggleAddStudent(item.student_id)"
                                            />
                                            <span class="flex-1 truncate font-medium text-ink">
                                                {{ item.name }}
                                                <span
                                                    class="mono ml-1.5 text-xs font-normal text-muted"
                                                    >{{ item.nis }}</span
                                                >
                                            </span>
                                            <div
                                                v-if="item.is_candidate"
                                                class="flex shrink-0 items-center gap-1"
                                            >
                                                <span
                                                    class="chip chip-ok !px-2 !py-0.5 !text-[10px]"
                                                >
                                                    Kandidat
                                                </span>
                                                <button
                                                    type="button"
                                                    class="btn btn-ghost btn-icon !h-6 !w-6 text-alfa"
                                                    :aria-label="`Hapus ${item.name} dari kandidat`"
                                                    @click.stop.prevent="removeCandidate(item)"
                                                >
                                                    <Trash2 class="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <template #footer>
                    <div class="btn-pair">
                        <button
                            type="button"
                            class="btn btn-outline pair-item"
                            style="--pair-index: 0"
                            @click="addModal.open = false"
                        >
                            Tutup
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary pair-item"
                            style="--pair-index: 1"
                            :disabled="addingBusy || addModal.selectedIds.length === 0"
                            @click="confirmAddCandidates"
                        >
                            <Loader2 v-if="addingBusy" class="h-4 w-4 anim-spin" />
                            Tambahkan ({{ addModal.selectedIds.length }})
                        </button>
                    </div>
                </template>
            </Modal>

            <!-- Promoted history -->
            <section v-if="promoted.length" class="card overflow-hidden">
                <div class="border-b border-line px-4 py-3">
                    <h2 class="section-title">Riwayat Kenaikan {{ year }}</h2>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Santri</th>
                                <th>Dari</th>
                                <th>Ke</th>
                                <th>Tanggal</th>
                                <th>Admin</th>
                                <th>Ketua Akademik</th>
                                <th>Notifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in promoted" :key="row.id">
                                <td>
                                    <p class="text-sm font-semibold text-ink">{{ row.student }}</p>
                                    <p class="mono text-[11px] text-muted">{{ row.nis }}</p>
                                </td>
                                <td class="text-xs text-muted">{{ row.from }}</td>
                                <td class="text-xs font-semibold text-ink">{{ row.to }}</td>
                                <td class="text-xs text-muted">
                                    {{
                                        row.promoted_at
                                            ? formatDate(row.promoted_at.slice(0, 10))
                                            : '—'
                                    }}
                                </td>
                                <td class="text-xs text-muted">{{ row.admin || '—' }}</td>
                                <td class="text-xs text-muted">{{ row.leader || '—' }}</td>
                                <td>
                                    <span
                                        class="chip !py-0.5 !text-[10px]"
                                        :class="row.notified_at ? 'chip-ok' : 'chip-neutral'"
                                        >{{ row.notified_at ? 'Terkirim' : 'Belum' }}</span
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppShell>
</template>
