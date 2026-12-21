<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Calendar,
    Check,
    ChevronDown,
    ChevronRight,
    Loader2,
    Repeat,
    Search,
    Trash2,
    Users,
    X,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import SlidingTabs from '@/components/SlidingTabs.vue';
import { formatDate } from '@/lib/format';

interface AcademicOption {
    id: number;
    name: string;
}

interface ScheduleSlot {
    id: number;
    label: string;
    time: string;
}

interface TeachingGroupOption {
    id: number;
    name: string;
    teacher_id: number | null;
    teacher_name: string;
    academic_group_id: number | null;
    academic_group_name: string | null;
    students_count: number;
    schedules: ScheduleSlot[];
}

interface TeacherOption {
    id: number;
    name: string;
    role_label: string;
}

interface SubstitutionRow {
    id: number;
    substitution_date: string | null;
    teaching_group_id: number;
    teaching_group_name: string;
    academic_name: string;
    original_teacher_id: number;
    original_teacher_name: string;
    substitute_teacher_id: number;
    substitute_teacher_name: string;
    kbm_schedule_id: number | null;
    time: string;
    reason: string | null;
}

const props = defineProps<{
    date: string;
    routePrefix: string;
    academics: AcademicOption[];
    selectedAcademicId: number | null;
    teachingGroups: TeachingGroupOption[];
    teachers: TeacherOption[];
    substitutions: SubstitutionRow[];
}>();

const selectedDate = ref(props.date);

function visitWithFilters(nextDate: string, nextAcademicId: number | null) {
    const query: Record<string, string | number> = { date: nextDate };
    if (nextAcademicId) {
        query.academic_group_id = nextAcademicId;
    }
    router.get(props.routePrefix, query, {
        preserveState: true,
        preserveScroll: true,
    });
}

function selectAcademic(academicId: number | null) {
    visitWithFilters(selectedDate.value, academicId);
}

const substitutedGroupIds = computed(
    () => new Set(props.substitutions.map((sub) => sub.teaching_group_id)),
);

const activeTeacherGroups = computed(() =>
    props.teachingGroups.filter((group) => !substitutedGroupIds.value.has(group.id)),
);

const modal = reactive<{
    open: boolean;
    group: TeachingGroupOption | null;
    substitution_date: string;
    substitute_teacher_id: number | '';
    kbm_schedule_ids: number[];
    reason: string;
    busy: boolean;
    error: string;
}>({
    open: false,
    group: null,
    substitution_date: props.date,
    substitute_teacher_id: '',
    kbm_schedule_ids: [],
    reason: '',
    busy: false,
    error: '',
});

const substituteSearch = ref('');
const substituteDropdownOpen = ref(false);

const selectedSubstitute = computed(
    () => props.teachers.find((t) => t.id === Number(modal.substitute_teacher_id)) ?? null,
);

const availableSubstitutes = computed(() => {
    const selectedLabel = selectedSubstitute.value
        ? `${selectedSubstitute.value.name} (${selectedSubstitute.value.role_label})`
        : '';
    const raw = substituteSearch.value.trim();
    const q = raw === selectedLabel ? '' : raw.toLowerCase();

    return props.teachers
        .filter((t) => t.id !== modal.group?.teacher_id)
        .filter(
            (t) => !q || t.name.toLowerCase().includes(q) || t.role_label.toLowerCase().includes(q),
        );
});

function openSubstituteModal(group: TeachingGroupOption) {
    modal.group = group;
    modal.substitution_date = selectedDate.value;
    modal.substitute_teacher_id = '';
    substituteSearch.value = '';
    substituteDropdownOpen.value = false;
    modal.kbm_schedule_ids = group.schedules.map((s) => s.id);
    modal.reason = '';
    modal.error = '';
    modal.open = true;
}

function selectSubstitute(teacher: TeacherOption) {
    modal.substitute_teacher_id = teacher.id;
    substituteSearch.value = `${teacher.name} (${teacher.role_label})`;
    substituteDropdownOpen.value = false;
}

function clearSubstituteSelection() {
    modal.substitute_teacher_id = '';
    substituteSearch.value = '';
    substituteDropdownOpen.value = true;
}

function onSubstituteInput() {
    if (selectedSubstitute.value) {
        const expected = `${selectedSubstitute.value.name} (${selectedSubstitute.value.role_label})`;
        if (substituteSearch.value !== expected) {
            modal.substitute_teacher_id = '';
        }
    }
    substituteDropdownOpen.value = true;
}

function toggleScheduleId(id: number) {
    modal.kbm_schedule_ids = modal.kbm_schedule_ids.includes(id)
        ? modal.kbm_schedule_ids.filter((item) => item !== id)
        : [...modal.kbm_schedule_ids, id];
}

function toggleAllSchedules() {
    const schedules = modal.group?.schedules ?? [];
    if (modal.kbm_schedule_ids.length === schedules.length) {
        modal.kbm_schedule_ids = [];
    } else {
        modal.kbm_schedule_ids = schedules.map((s) => s.id);
    }
}

function submitSubstitution() {
    if (modal.busy || !modal.group) {
        return;
    }
    if (!modal.substitute_teacher_id) {
        modal.error = 'Pilih user pengajar pengganti.';
        return;
    }
    if (modal.group.schedules.length > 0 && modal.kbm_schedule_ids.length === 0) {
        modal.error = 'Pilih minimal 1 sesi jam KBM.';
        return;
    }
    modal.busy = true;
    modal.error = '';

    router.post(
        props.routePrefix,
        {
            substitution_date: modal.substitution_date,
            teaching_group_id: modal.group.id,
            substitute_teacher_id: Number(modal.substitute_teacher_id),
            kbm_schedule_ids: modal.kbm_schedule_ids,
            reason: modal.reason.trim() || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                modal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                modal.error = Object.values(errors)[0] ?? 'Gagal menyimpan pengajar pengganti.';
            },
            onFinish: () => {
                modal.busy = false;
            },
        },
    );
}

const deletingId = ref<number | null>(null);

function removeSubstitution(id: number) {
    if (deletingId.value !== null) {
        return;
    }
    deletingId.value = id;
    router.delete(`${props.routePrefix}/${id}`, {
        preserveScroll: true,
        onFinish: () => {
            deletingId.value = null;
        },
    });
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');
}
</script>

<template>
    <AppShell
        title="Pengganti Pengajar"
        subtitle="Klik nama pengajar untuk menunjuk pengganti agar absensi santri berpindah sementara"
    >
        <template #actions>
            <div class="relative">
                <Calendar
                    class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-muted"
                />
                <input
                    v-model="selectedDate"
                    type="date"
                    class="input !h-[38px] !w-auto !pl-8 text-xs"
                    aria-label="Pilih tanggal penggantian"
                    @change="visitWithFilters(selectedDate, selectedAcademicId)"
                />
            </div>
        </template>

        <div class="space-y-5">
            <SlidingTabs
                v-if="academics.length"
                aria-label="Filter akademik"
                :items="[
                    {
                        key: 'all',
                        label: 'Semua Akademik',
                        active: selectedAcademicId === null,
                    },
                    ...academics.map((a) => ({
                        key: a.id,
                        label: a.name,
                        active: selectedAcademicId === a.id,
                    })),
                ]"
                @select="(k) => selectAcademic(k === 'all' ? null : Number(k))"
            />

            <!-- Daftar Pengajar yang dapat digantikan -->
            <section class="card card-pad space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="section-title flex items-center gap-2">
                            <Users class="h-4 w-4 text-muted" />
                            Daftar Pengajar
                        </h2>
                        <p class="mt-0.5 text-xs text-muted">
                            Klik nama pengajar untuk memilih pengganti pada
                            {{ formatDate(date) }}.
                        </p>
                    </div>
                    <span class="chip chip-neutral mono !px-2.5 !py-1 !text-[11px]">
                        {{ activeTeacherGroups.length }} pengajar
                    </span>
                </header>

                <div
                    v-if="activeTeacherGroups.length === 0"
                    class="rounded-xl border border-dashed border-line py-10 text-center text-xs text-muted"
                >
                    Semua pengajar pada filter ini sudah digantikan atau belum ada kelompok.
                </div>

                <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <button
                        v-for="group in activeTeacherGroups"
                        :key="group.id"
                        type="button"
                        class="group flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-[color:var(--surface-2)]/40 p-3 text-left transition hover:-translate-y-0.5 hover:border-[color:var(--ink)]/25"
                        @click="openSubstituteModal(group)"
                    >
                        <div
                            class="mono flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[color:var(--surface-2)] text-xs font-bold text-ink"
                        >
                            {{ initials(group.teacher_name) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-sm font-bold text-ink">
                                {{ group.teacher_name }}
                            </p>
                            <p class="truncate text-[11px] text-muted">
                                {{ group.name }}
                                <span v-if="group.academic_group_name">
                                    · {{ group.academic_group_name }}
                                </span>
                            </p>
                        </div>
                        <ChevronRight
                            class="h-4 w-4 shrink-0 text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-ink"
                        />
                    </button>
                </div>
            </section>

            <!-- Daftar Pengajar yang sudah digantikan -->
            <section class="card card-pad space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="section-title flex items-center gap-2">
                            <Repeat class="h-4 w-4 text-hadir" />
                            Daftar Digantikan — {{ formatDate(date) }}
                        </h2>
                        <p class="mt-0.5 text-xs text-muted">
                            Absensi santri untuk kelompok di bawah ini otomatis berpindah ke
                            pengajar pengganti.
                        </p>
                    </div>
                    <span class="chip chip-hadir mono !px-2.5 !py-1 !text-[11px]">
                        {{ substitutions.length }} digantikan
                    </span>
                </header>

                <div
                    v-if="substitutions.length === 0"
                    class="rounded-xl border border-dashed border-line py-10 text-center text-xs text-muted"
                >
                    Belum ada pengajar yang digantikan pada tanggal ini.
                </div>

                <div v-else class="divide-y divide-[color:var(--line)]">
                    <div
                        v-for="sub in substitutions"
                        :key="sub.id"
                        class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display text-sm font-bold text-ink">
                                    {{ sub.original_teacher_name }}
                                </span>
                                <ArrowRight class="h-3.5 w-3.5 text-muted" />
                                <span class="font-display text-sm font-bold text-hadir-ink">
                                    {{ sub.substitute_teacher_name }}
                                </span>
                                <span class="chip chip-neutral !px-2 !py-0.5 !text-[10px]">
                                    {{ sub.teaching_group_name }}
                                </span>
                                <span class="chip chip-hadir mono !px-2 !py-0.5 !text-[10px]">
                                    {{ sub.time }}
                                </span>
                            </div>

                            <p v-if="sub.reason" class="text-[11px] text-muted">
                                Keterangan: {{ sub.reason }}
                            </p>
                        </div>

                        <button
                            type="button"
                            class="btn btn-outline !h-8 shrink-0 !px-3 text-xs text-alfa-ink hover:border-alfa/40"
                            :disabled="deletingId === sub.id"
                            @click="removeSubstitution(sub.id)"
                        >
                            <Loader2 v-if="deletingId === sub.id" class="h-3.5 w-3.5 anim-spin" />
                            <Trash2 v-else class="h-3.5 w-3.5" />
                            Batalkan
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <Modal
            :open="modal.open"
            :title="`Pengganti — ${modal.group?.teacher_name ?? ''}`"
            max-width="max-w-md"
            @close="modal.open = false"
        >
            <div class="space-y-3.5">
                <div
                    v-if="modal.error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ modal.error }}
                </div>

                <div
                    v-if="modal.group"
                    class="rounded-xl border border-line bg-[color:var(--surface-2)]/50 px-3.5 py-2.5 text-xs"
                >
                    <p class="font-bold text-ink">{{ modal.group.name }}</p>
                    <p class="mt-0.5 text-muted">
                        {{ modal.group.academic_group_name ?? 'Akademik' }} ·
                        {{ modal.group.students_count }} santri ·
                        {{ formatDate(modal.substitution_date) }}
                    </p>
                </div>

                <div class="relative">
                    <label class="label" for="sub-teacher-search">Pilih Pengganti</label>
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-muted"
                        />
                        <input
                            id="sub-teacher-search"
                            v-model="substituteSearch"
                            type="text"
                            autocomplete="off"
                            class="input !pr-14 !pl-8 text-xs"
                            placeholder="Pilih atau ketik nama pengganti…"
                            @focus="substituteDropdownOpen = true"
                            @input="onSubstituteInput"
                        />
                        <button
                            v-if="substituteSearch"
                            type="button"
                            class="absolute top-1/2 right-7 -translate-y-1/2 cursor-pointer p-1 text-muted hover:text-ink"
                            aria-label="Hapus pilihan"
                            @click="clearSubstituteSelection"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer p-1 text-muted hover:text-ink"
                            aria-label="Buka daftar pengganti"
                            @click="substituteDropdownOpen = !substituteDropdownOpen"
                        >
                            <ChevronDown
                                class="h-4 w-4 transition-transform"
                                :class="substituteDropdownOpen ? 'rotate-180' : ''"
                            />
                        </button>
                    </div>

                    <div
                        v-if="substituteDropdownOpen"
                        class="absolute right-0 left-0 z-30 mt-1 max-h-48 space-y-0.5 overflow-y-auto rounded-xl border border-line bg-[color:var(--surface)] p-1.5 shadow-lg"
                    >
                        <p
                            v-if="availableSubstitutes.length === 0"
                            class="py-3 text-center text-xs text-muted"
                        >
                            Pengurus tidak ditemukan.
                        </p>
                        <button
                            v-for="t in availableSubstitutes"
                            :key="t.id"
                            type="button"
                            class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-xs transition-colors"
                            :class="
                                Number(modal.substitute_teacher_id) === t.id
                                    ? 'bg-[var(--accent)] font-semibold text-[var(--accent-ink)]'
                                    : 'text-ink hover:bg-[color:var(--surface-2)]'
                            "
                            @click="selectSubstitute(t)"
                        >
                            <span class="truncate">
                                {{ t.name }}
                                <span
                                    class="ml-1 text-[10.5px]"
                                    :class="
                                        Number(modal.substitute_teacher_id) === t.id
                                            ? 'opacity-80'
                                            : 'text-muted'
                                    "
                                >
                                    ({{ t.role_label }})
                                </span>
                            </span>
                            <Check
                                v-if="Number(modal.substitute_teacher_id) === t.id"
                                class="h-3.5 w-3.5 shrink-0"
                            />
                        </button>
                    </div>
                </div>

                <div v-if="modal.group && modal.group.schedules.length > 0">
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label class="label !mb-0">Sesi Jam KBM</label>
                        <button
                            type="button"
                            class="text-[11px] font-semibold text-ink underline-offset-2 hover:underline"
                            @click="toggleAllSchedules"
                        >
                            {{
                                modal.kbm_schedule_ids.length === modal.group.schedules.length
                                    ? 'Batal semua'
                                    : 'Pilih semua'
                            }}
                        </button>
                    </div>
                    <div class="space-y-1.5">
                        <label
                            v-for="s in modal.group.schedules"
                            :key="s.id"
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2 text-xs transition-colors hover:border-[color:var(--ink)]/20"
                        >
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                                :checked="modal.kbm_schedule_ids.includes(s.id)"
                                @change="toggleScheduleId(s.id)"
                            />
                            <span class="font-bold text-ink">{{ s.label }}</span>
                            <span class="mono flex-1 text-[11px] text-muted">{{ s.time }}</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="label" for="sub-reason">Keterangan</label>
                    <textarea
                        id="sub-reason"
                        v-model="modal.reason"
                        rows="3"
                        maxlength="255"
                        class="textarea"
                        placeholder="Contoh: Pengajar utama izin sakit / ada keperluan keluarga"
                    />
                </div>
            </div>

            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="modal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="modal.busy"
                        @click="submitSubstitution"
                    >
                        <Loader2 v-if="modal.busy" class="h-4 w-4 anim-spin" />
                        Simpan Pengganti
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
