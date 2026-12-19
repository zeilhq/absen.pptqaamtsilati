<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    ClipboardList,
    GraduationCap,
    Loader2,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatDate } from '@/lib/format';
import studentRoutes from '@/routes/admin/students';

interface AcademicOption {
    id: number;
    name: string;
    levels: Array<{ id: number; name: string }>;
}
interface StudentRow {
    id: number;
    nis: string;
    name: string;
    status: string;
    status_label: string;
    photo_url: string | null;
    class_level: string | null;
    promotion_status: string;
    academic_group: { id: number; name: string } | null;
    level: { id: number; name: string } | null;
    address: string | null;
    parent_name: string | null;
    guardian_phone: string | null;
    summary: { hadir: number; alfa: number; izin: number };
    groups: Array<{ id: number; name: string; teacher?: string | null }>;
}
interface DetailEntry {
    id: number;
    status: string;
    notes: string | null;
    setoran: string | null;
    group: string | null;
    academic_group: string | null;
    time: string | null;
}
interface DetailTest {
    id: number;
    test_name: string;
    stage: string | null;
    level: string | null;
    group: string | null;
    score: string | null;
    result: string;
    result_label: string;
    attempt_number: number;
    notes: string | null;
    test_date: string | null;
}
interface StudentDetail {
    student: {
        id: number;
        nis: string;
        name: string;
        status: string;
        status_label: string;
        photo_url: string | null;
        address: string | null;
        parent_name: string | null;
        guardian_phone: string | null;
        class_level: string | null;
        promotion_status: string;
        academic_group: string | null;
        level: string | null;
        groups: Array<{
            id: number;
            name: string;
            teacher?: string | null;
            academic_group?: string | null;
        }>;
    };
    summary: { hadir: number; alfa: number; izin: number; total: number };
    calendar: Record<string, DetailEntry[]>;
    tests: Record<string, DetailTest[]>;
}

const props = defineProps<{
    students: StudentRow[];
    academicGroups: AcademicOption[];
    statusOptions: Array<{ value: string; label: string }>;
    detail: StudentDetail | null;
    detailFilters: { start_date: string; end_date: string; marhalah: number | null; month: string };
}>();

const search = ref('');
const statusFilter = ref('');
const marhalahFilter = ref<string>(
    props.detailFilters.marhalah ? String(props.detailFilters.marhalah) : '',
);
watch(
    () => props.detailFilters.marhalah,
    (value) => {
        marhalahFilter.value = value ? String(value) : '';
    },
);
const busy = ref(false);
const error = ref('');
const photoInput = ref<HTMLInputElement | null>(null);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.students.filter((s) => {
        const matchQ =
            !q ||
            s.name.toLowerCase().includes(q) ||
            s.nis.toLowerCase().includes(q) ||
            (s.academic_group?.name ?? '').toLowerCase().includes(q);
        const matchStatus = !statusFilter.value || s.status === statusFilter.value;
        return matchQ && matchStatus;
    });
});

function reload(params: Record<string, string | number | undefined | null>, only?: string[]) {
    const query: Record<string, string | number> = {};
    for (const [key, value] of Object.entries(params)) {
        if (value !== undefined && value !== null && value !== '') {
            query[key] = value;
        }
    }
    router.get(studentRoutes.index.url(), query, {
        preserveScroll: true,
        preserveState: true,
        only,
    });
}

function applyMarhalah() {
    reload({
        marhalah: marhalahFilter.value || undefined,
        student_id: props.detail?.student.id,
        start_date: props.detailFilters.start_date,
        end_date: props.detailFilters.end_date,
        month: props.detailFilters.month,
    });
}

function openDetail(student: StudentRow) {
    reload({
        marhalah: marhalahFilter.value || undefined,
        student_id: student.id,
        start_date: props.detailFilters.start_date,
        end_date: props.detailFilters.end_date,
        month: props.detailFilters.month,
    });
}

function closeDetail() {
    reload({ marhalah: marhalahFilter.value || undefined });
}

function applyDetailFilter(next: Partial<Record<'start_date' | 'end_date' | 'month', string>>) {
    if (!props.detail) {
        return;
    }
    reload({
        marhalah: marhalahFilter.value || undefined,
        student_id: props.detail.student.id,
        start_date: next.start_date ?? props.detailFilters.start_date,
        end_date: next.end_date ?? props.detailFilters.end_date,
        month: next.month ?? props.detailFilters.month,
    });
}

const calendarDays = computed(() => {
    if (!props.detail) {
        return [];
    }
    return Object.entries(props.detail.calendar)
        .sort((a, b) => b[0].localeCompare(a[0]))
        .map(([date, entries]) => ({ date, entries }));
});

const activeTab = ref('profile');

function statusChip(status: string) {
    return status === 'hadir' ? 'chip-hadir' : status === 'alfa' ? 'chip-alfa' : 'chip-izin';
}

const form = reactive<{
    open: boolean;
    id: number | null;
    nis: string;
    name: string;
    status: string;
    address: string;
    parent_name: string;
    guardian_phone: string;
    class_level: string;
    current_academic_group_id: string;
    current_level_id: string;
}>({
    open: false,
    id: null,
    nis: '',
    name: '',
    status: 'active',
    address: '',
    parent_name: '',
    guardian_phone: '',
    class_level: '',
    current_academic_group_id: '',
    current_level_id: '',
});

const formLevels = computed(
    () =>
        props.academicGroups.find((g) => g.id === Number(form.current_academic_group_id))?.levels ??
        [],
);
const confirmDialog = reactive<{ open: boolean; student: StudentRow | null }>({
    open: false,
    student: null,
});

function openForm(student?: StudentRow) {
    error.value = '';
    form.id = student?.id ?? null;
    form.nis = student?.nis ?? '';
    form.name = student?.name ?? '';
    form.status = student?.status ?? 'active';
    form.address = student?.address ?? '';
    form.parent_name = student?.parent_name ?? '';
    form.guardian_phone = student?.guardian_phone ?? '';
    form.class_level = student?.class_level ?? '';
    form.current_academic_group_id = student?.academic_group
        ? String(student.academic_group.id)
        : '';
    form.current_level_id = student?.level ? String(student.level.id) : '';
    if (photoInput.value) {
        photoInput.value.value = '';
    }
    form.open = true;
}

function save() {
    if (busy.value) {
        return;
    }
    busy.value = true;
    error.value = '';
    const data = new FormData();
    data.append('nis', form.nis);
    data.append('name', form.name);
    data.append('status', form.status);
    data.append('address', form.address);
    data.append('parent_name', form.parent_name);
    data.append('guardian_phone', form.guardian_phone);
    data.append('class_level', form.class_level);
    data.append('current_academic_group_id', form.current_academic_group_id);
    data.append('current_level_id', form.current_level_id);
    if (form.id) {
        data.append('_method', 'put');
    }
    const file = photoInput.value?.files?.[0];
    if (file) {
        data.append('photo', file);
    }
    router.post(form.id ? studentRoutes.update.url(form.id) : studentRoutes.store.url(), data, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.open = false;
        },
        onError: (errors: Record<string, string>) => {
            error.value = Object.values(errors)[0] ?? 'Gagal menyimpan data santri.';
        },
        onFinish: () => {
            busy.value = false;
        },
    });
}

function confirmDelete() {
    const student = confirmDialog.student;
    confirmDialog.open = false;
    if (!student) {
        return;
    }
    router.delete(studentRoutes.destroy.url(student.id), { preserveScroll: true });
}

// function statusChip(status: string): string {
//     return status === 'hadir' ? 'chip-hadir' : status === 'alfa' ? 'chip-alfa' : status === 'izin' ? 'chip-izin' : 'chip-neutral';
// }
</script>

<template>
    <AppShell
        title="Data Anak"
        subtitle="Master data santri, ringkasan kehadiran, catatan bulanan, dan riwayat tes."
    >
        <template #actions>
            <button type="button" class="btn btn-primary btn-motion" @click="openForm()">
                <Plus class="h-4 w-4" /> Tambah Santri
            </button>
        </template>

        <div class="mb-3 flex flex-wrap items-center gap-2">
            <div class="relative min-w-[220px] flex-1 sm:max-w-sm">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                />
                <input
                    v-model="search"
                    type="search"
                    class="input !pl-9"
                    placeholder="Cari nama, NIS, atau akademik…"
                    aria-label="Cari santri"
                />
            </div>
            <select
                v-model="marhalahFilter"
                class="select !w-auto"
                aria-label="Filter marhalah"
                @change="applyMarhalah"
            >
                <option value="">Semua marhalah</option>
                <option v-for="group in academicGroups" :key="group.id" :value="group.id">
                    {{ group.name }}
                </option>
            </select>
            <select v-model="statusFilter" class="select !w-auto" aria-label="Filter status">
                <option value="">Semua status</option>
                <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>
            <span class="ml-auto text-xs text-slate-500"
                >{{ filtered.length }} dari {{ students.length }} santri</span
            >
        </div>

        <div class="card overflow-hidden">
            <div
                v-if="filtered.length === 0"
                class="flex flex-col items-center px-4 py-14 text-center"
            >
                <GraduationCap class="h-10 w-10 text-slate-300" />
                <p class="mt-2 text-sm font-semibold text-slate-600">Tidak ada santri ditemukan</p>
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Santri</th>
                            <th>Marhalah / Level</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Alfa</th>
                            <th class="text-center">Izin</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody v-stagger>
                        <tr
                            v-for="student in filtered"
                            :key="student.id"
                            class="cursor-pointer"
                            @click="openDetail(student)"
                        >
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <img
                                        v-if="student.photo_url"
                                        :src="student.photo_url"
                                        :alt="student.name"
                                        class="h-9 w-9 rounded-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500"
                                    >
                                        {{ student.name.slice(0, 2).toUpperCase() }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink">
                                            {{ student.name }}
                                        </p>
                                        <p class="mono text-[11px] text-slate-500">
                                            {{ student.nis
                                            }}<span v-if="student.class_level">
                                                • {{ student.class_level }}</span
                                            >
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="text-xs font-semibold text-slate-700">
                                    {{ student.academic_group?.name ?? '—' }}
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    {{ student.level?.name ?? 'Belum ada level' }}
                                </p>
                                <span
                                    v-if="student.promotion_status === 'ready'"
                                    class="chip chip-warn mt-1 !py-0.5 !text-[10px]"
                                    >Akan Naik Tingkat</span
                                >
                            </td>
                            <td class="mono text-center text-xs font-semibold text-hadir">
                                {{ student.summary.hadir }}
                            </td>
                            <td class="mono text-center text-xs font-semibold text-alfa">
                                {{ student.summary.alfa }}
                            </td>
                            <td class="mono text-center text-xs font-semibold text-izin">
                                {{ student.summary.izin }}
                            </td>
                            <td>
                                <span
                                    class="chip"
                                    :class="
                                        student.status === 'active' ? 'chip-ok' : 'chip-neutral'
                                    "
                                    >{{ student.status_label }}</span
                                >
                            </td>
                            <td>
                                <div class="btn-pair justify-end" @click.stop>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm pair-item"
                                        style="--pair-index: 0"
                                        @click="openForm(student)"
                                    >
                                        <Pencil class="h-3.5 w-3.5" /> Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-danger-soft btn-sm pair-item"
                                        style="--pair-index: 1"
                                        @click="
                                            ((confirmDialog.student = student),
                                            (confirmDialog.open = true))
                                        "
                                    >
                                        <Trash2 class="h-3.5 w-3.5" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Detail Modal with Slider / Tabs -->
        <Modal
            :open="!!detail"
            :title="detail?.student.name ?? 'Detail Santri'"
            max-width="max-w-2xl"
            @close="closeDetail"
        >
            <div v-if="detail" class="space-y-4">
                <div class="flex flex-wrap items-center gap-4 border-b border-line pb-4">
                    <img
                        v-if="detail.student.photo_url"
                        :src="detail.student.photo_url"
                        :alt="detail.student.name"
                        class="h-16 w-16 rounded-2xl object-cover shadow-sm"
                    />
                    <div
                        v-else
                        class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-xl font-bold text-slate-500"
                    >
                        {{ detail.student.name.slice(0, 2).toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-display text-lg font-bold text-ink">
                            {{ detail.student.name }}
                        </h2>
                        <p class="mono text-sm text-slate-500">
                            {{ detail.student.nis }} • {{ detail.student.class_level ?? '—' }}
                        </p>
                        <span
                            v-if="detail.student.promotion_status === 'ready'"
                            class="chip chip-warn mt-1 !py-0.5 !text-[10px]"
                            >Akan Naik Tingkat</span
                        >
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="chip chip-hadir">Hadir {{ detail.summary.hadir }}</span>
                        <span class="chip chip-alfa">Alfa {{ detail.summary.alfa }}</span>
                        <span class="chip chip-izin">Izin {{ detail.summary.izin }}</span>
                    </div>
                </div>

                <!-- Slider / Tab Selector -->
                <div class="flex gap-2 border-b border-line pb-2" role="tablist">
                    <button
                        type="button"
                        class="btn btn-sm"
                        :class="activeTab === 'profile' ? 'btn-primary' : 'btn-outline'"
                        @click="activeTab = 'profile'"
                    >
                        Data Pribadi
                    </button>
                    <button
                        type="button"
                        class="btn btn-sm"
                        :class="activeTab === 'calendar' ? 'btn-primary' : 'btn-outline'"
                        @click="activeTab = 'calendar'"
                    >
                        Kalender Setoran
                    </button>
                    <button
                        type="button"
                        class="btn btn-sm"
                        :class="activeTab === 'tests' ? 'btn-primary' : 'btn-outline'"
                        @click="activeTab = 'tests'"
                    >
                        Riwayat Tes
                    </button>
                </div>

                <!-- Slider Content -->
                <div class="min-h-[280px]">
                    <!-- Tab 1: Profile -->
                    <div v-if="activeTab === 'profile'" class="space-y-4">
                        <div class="card card-pad bg-slate-50/50">
                            <dl class="grid gap-x-4 gap-y-3 text-xs sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <dt class="text-slate-500">Alamat</dt>
                                    <dd class="font-medium text-ink">
                                        {{ detail.student.address || '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Orang Tua / Wali</dt>
                                    <dd class="font-medium text-ink">
                                        {{ detail.student.parent_name || '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">No. HP Wali</dt>
                                    <dd class="mono font-medium text-ink">
                                        {{ detail.student.guardian_phone || '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Marhalah</dt>
                                    <dd class="font-medium text-ink">
                                        {{ detail.student.academic_group || '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Level</dt>
                                    <dd class="font-medium text-ink">
                                        {{ detail.student.level || '—' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Tab 2: Calendar -->
                    <div v-else-if="activeTab === 'calendar'" class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="section-title flex items-center gap-2">
                                <CalendarDays class="h-4 w-4 text-slate-400" /> Kalender Setoran
                            </h3>
                            <input
                                id="dt-month"
                                type="month"
                                class="input !w-auto !py-1 !px-2 text-xs"
                                :value="detailFilters.month"
                                @change="
                                    applyDetailFilter({
                                        month: ($event.target as HTMLInputElement).value,
                                    })
                                "
                            />
                        </div>
                        <div
                            v-if="calendarDays.length === 0"
                            class="py-10 text-center text-xs text-slate-400"
                        >
                            Belum ada catatan bulan ini.
                        </div>
                        <div v-else class="max-h-[320px] space-y-2 overflow-y-auto pr-1">
                            <div
                                v-for="day in calendarDays"
                                :key="day.date"
                                class="rounded-xl border border-line px-3 py-2"
                            >
                                <p class="text-[11px] font-bold text-slate-700">
                                    {{ formatDate(day.date) }}
                                </p>
                                <ul class="mt-1 space-y-1">
                                    <li
                                        v-for="entry in day.entries"
                                        :key="entry.id"
                                        class="text-xs"
                                    >
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="chip !py-0 !px-1.5 !text-[10px] uppercase font-bold"
                                                :class="statusChip(entry.status)"
                                                >{{ entry.status }}</span
                                            >
                                            <span
                                                v-if="entry.time"
                                                class="mono text-[10px] text-slate-400"
                                                >{{ entry.time }}</span
                                            >
                                        </div>
                                        <p
                                            v-if="entry.setoran"
                                            class="mt-1 text-slate-700 leading-tight"
                                        >
                                            {{ entry.setoran }}
                                        </p>
                                        <p
                                            v-if="entry.notes"
                                            class="mt-0.5 text-[11px] italic text-slate-500"
                                        >
                                            {{ entry.notes }}
                                        </p>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Tests -->
                    <div v-else-if="activeTab === 'tests'" class="space-y-3">
                        <h3 class="section-title flex items-center gap-2">
                            <ClipboardList class="h-4 w-4 text-slate-400" /> Riwayat Tes
                        </h3>
                        <div
                            v-if="Object.keys(detail.tests).length === 0"
                            class="py-10 text-center text-xs text-slate-400"
                        >
                            Belum ada riwayat tes.
                        </div>
                        <div v-else class="max-h-[320px] space-y-3 overflow-y-auto pr-1">
                            <div v-for="(tests, academic) in detail.tests" :key="academic">
                                <p
                                    class="mb-1.5 text-[10px] font-bold tracking-wider text-slate-400 uppercase"
                                >
                                    {{ academic }}
                                </p>
                                <ul class="space-y-1.5">
                                    <li
                                        v-for="test in tests"
                                        :key="test.id"
                                        class="rounded-xl border border-line px-3 py-2 text-xs"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-ink"
                                                >{{ test.test_name }}
                                                <span class="text-slate-400"
                                                    >(Tes ke-{{ test.attempt_number }})</span
                                                ></span
                                            >
                                            <span
                                                class="chip !py-0.5 !text-[10px]"
                                                :class="
                                                    test.result === 'lulus'
                                                        ? 'chip-ok'
                                                        : test.result === 'gagal'
                                                          ? 'chip-danger'
                                                          : 'chip-warn'
                                                "
                                                >{{ test.result_label }}</span
                                            >
                                        </div>
                                        <p class="mt-1 text-slate-500">
                                            {{ formatDate(test.test_date)
                                            }}<span v-if="test.score">
                                                • Nilai {{ test.score }}</span
                                            >
                                        </p>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-between gap-3 w-full">
                    <div class="flex gap-2">
                        <div>
                            <input
                                id="dt-start"
                                type="date"
                                class="input !py-1 text-xs"
                                :value="detailFilters.start_date"
                                @change="
                                    applyDetailFilter({
                                        start_date: ($event.target as HTMLInputElement).value,
                                    })
                                "
                                title="Dari tanggal"
                            />
                        </div>
                        <div>
                            <input
                                id="dt-end"
                                type="date"
                                class="input !py-1 text-xs"
                                :value="detailFilters.end_date"
                                @change="
                                    applyDetailFilter({
                                        end_date: ($event.target as HTMLInputElement).value,
                                    })
                                "
                                title="Sampai tanggal"
                            />
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline" @click="closeDetail">
                        Tutup
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Add/Edit modal -->
        <Modal
            :open="form.open"
            :title="form.id ? 'Edit Data Santri' : 'Tambah Santri'"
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
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="label" for="st-nis">NIS</label>
                        <input
                            id="st-nis"
                            v-model="form.nis"
                            class="input mono"
                            required
                            maxlength="30"
                            placeholder="2026001"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="st-name">Nama Lengkap</label>
                        <input
                            id="st-name"
                            v-model="form.name"
                            class="input"
                            required
                            maxlength="120"
                            placeholder="Nama santri"
                        />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="label" for="st-class">Jenjang (MI/MTs/MA)</label>
                        <select id="st-class" v-model="form.class_level" class="select">
                            <option value="">—</option>
                            <option value="MI">MI</option>
                            <option value="MTs">MTs</option>
                            <option value="MA">MA</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="st-academic">Marhalah</label>
                        <select
                            id="st-academic"
                            v-model="form.current_academic_group_id"
                            class="select"
                            @change="form.current_level_id = ''"
                        >
                            <option value="">—</option>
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
                        <label class="label" for="st-level">Level</label>
                        <select
                            id="st-level"
                            v-model="form.current_level_id"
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
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="st-parent">Nama Orang Tua / Wali</label>
                        <input
                            id="st-parent"
                            v-model="form.parent_name"
                            class="input"
                            maxlength="120"
                        />
                    </div>
                    <div>
                        <label class="label" for="st-guardian">No. HP Wali</label>
                        <input
                            id="st-guardian"
                            v-model="form.guardian_phone"
                            class="input mono"
                            maxlength="30"
                            inputmode="tel"
                        />
                    </div>
                </div>
                <div>
                    <label class="label" for="st-address">Alamat</label>
                    <textarea
                        id="st-address"
                        v-model="form.address"
                        rows="2"
                        class="textarea"
                        maxlength="500"
                    />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="st-status">Status</label>
                        <select id="st-status" v-model="form.status" class="select">
                            <option
                                v-for="opt in statusOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="st-photo">Foto Santri (opsional)</label>
                        <input
                            id="st-photo"
                            ref="photoInput"
                            type="file"
                            accept="image/*"
                            class="input !py-1.5 text-xs"
                        />
                    </div>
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
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>

        <Modal
            :open="confirmDialog.open"
            title="Hapus Santri"
            max-width="max-w-md"
            @close="confirmDialog.open = false"
        >
            <p class="text-sm leading-relaxed text-slate-600">
                Hapus <strong>{{ confirmDialog.student?.name }}</strong> ({{
                    confirmDialog.student?.nis
                }})? Santri yang memiliki kelompok, riwayat absensi, atau tes tidak dapat dihapus —
                nonaktifkan saja.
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
