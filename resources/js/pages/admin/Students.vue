<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    ChevronDown,
    ClipboardList,
    GraduationCap,
    Loader2,
    Menu,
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
    birth_place: string | null;
    birth_date: string | null;
    status: string;
    status_label: string;
    photo_url: string | null;
    class_level: string | null;
    dormitory: string | null;
    stifin?: string | null;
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
        birth_place: string | null;
        birth_date: string | null;
        status: string;
        status_label: string;
        photo_url: string | null;
        address: string | null;
        parent_name: string | null;
        guardian_phone: string | null;
        class_level: string | null;
        dormitory: string | null;
        stifin?: string | null;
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
    lifetimeSummary?: {
        hadir: number;
        alfa: number;
        izin: number;
        total: number;
        hadir_percentage: number;
    };
    tradingTrend?: Array<{
        month: string;
        label: string;
        hadir: number;
        alfa: number;
        izin: number;
        total: number;
        hadir_percentage: number;
    }>;
    calendar: Record<string, DetailEntry[]>;
    tests: Record<string, DetailTest[]>;
}

const props = defineProps<{
    readOnly?: boolean;
    baseUrl?: string;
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
    router.get(props.baseUrl ?? studentRoutes.index.url(), query, {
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

const selectedCalendarDate = ref<string>('');

const monthCells = computed(() => {
    const monthStr = props.detailFilters.month || '';
    const match = /^(\d{4})-(\d{2})$/.exec(monthStr);
    if (!match) {
        return [];
    }
    const year = Number(match[1]);
    const month = Number(match[2]);
    const daysInMonth = new Date(year, month, 0).getDate();
    const firstWeekday = (new Date(year, month - 1, 1).getDay() + 6) % 7; // Senin = 0

    const cells: Array<{
        key: string;
        date: string | null;
        day: number | null;
        entries: DetailEntry[];
        tone: 'hadir' | 'alfa' | 'izin' | 'libur' | 'empty';
    }> = [];

    for (let i = 0; i < firstWeekday; i++) {
        cells.push({ key: `pad-${i}`, date: null, day: null, entries: [], tone: 'empty' });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const dateKey = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const entries = props.detail?.calendar[dateKey] ?? [];
        let tone: 'hadir' | 'alfa' | 'izin' | 'libur' | 'empty' = 'empty';
        if (entries.some((e) => e.status === 'alfa')) {
            tone = 'alfa';
        } else if (entries.some((e) => e.status === 'izin')) {
            tone = 'izin';
        } else if (entries.some((e) => e.status === 'hadir')) {
            tone = 'hadir';
        } else if (entries.some((e) => e.status === 'libur')) {
            tone = 'libur';
        }
        cells.push({ key: dateKey, date: dateKey, day, entries, tone });
    }

    return cells;
});

const selectedDayEntries = computed(() =>
    selectedCalendarDate.value ? (props.detail?.calendar[selectedCalendarDate.value] ?? []) : [],
);

const monthlyAttendanceSummary = computed(() => {
    const counts = { hadir: 0, alfa: 0, izin: 0, libur: 0, total: 0 };
    if (!props.detail) {
        return counts;
    }
    const prefix = props.detailFilters.month ? `${props.detailFilters.month}-` : '';
    for (const [dateKey, entries] of Object.entries(props.detail.calendar)) {
        if (prefix && !dateKey.startsWith(prefix)) {
            continue;
        }
        for (const entry of entries) {
            if (entry.status === 'hadir') {
                counts.hadir++;
                counts.total++;
            } else if (entry.status === 'alfa') {
                counts.alfa++;
                counts.total++;
            } else if (entry.status === 'izin') {
                counts.izin++;
                counts.total++;
            } else if (entry.status === 'libur') {
                counts.libur++;
            }
        }
    }
    return counts;
});

watch(
    () => [props.detail?.student.id, props.detailFilters.month],
    () => {
        selectedCalendarDate.value = '';
    },
);
watch(
    () => props.detail?.student.id,
    () => {
        showStudentBio.value = false;
        selectedTrendIdx.value = null;
    },
);

function calendarCellClass(
    tone: 'hadir' | 'alfa' | 'izin' | 'libur' | 'empty',
    selected: boolean,
): string {
    const base = selected
        ? 'ring-2 ring-[color:var(--accent)] ring-offset-1 ring-offset-[color:var(--surface)]'
        : '';
    if (tone === 'hadir') {
        return `border-hadir/40 bg-hadir-soft text-hadir-ink font-bold ${base}`;
    }
    if (tone === 'alfa') {
        return `border-alfa/40 bg-alfa-soft text-alfa-ink font-bold ${base}`;
    }
    if (tone === 'izin') {
        return `border-izin/40 bg-izin-soft text-izin-ink font-bold ${base}`;
    }
    if (tone === 'libur') {
        return `border-dashed border-[color:var(--muted)]/50 bg-[color:var(--surface-2)] text-ink font-semibold ${base}`;
    }
    return `border-line bg-[color:var(--surface-2)] text-muted ${base}`;
}

const activeTab = ref('stats');
const selectedTrendIdx = ref<number | null>(null);
const showStudentBio = ref(false);

const ST_CHART_W = 520;
const ST_CHART_H = 148;
const ST_PAD_X = 24;
const ST_PAD_Y = 18;

const studentTradingPoints = computed(() => {
    const rows = props.detail?.tradingTrend ?? [];
    if (rows.length === 0) {
        return [];
    }
    const plotW = ST_CHART_W - ST_PAD_X * 2;
    const plotH = ST_CHART_H - ST_PAD_Y * 2;

    return rows.map((item, idx) => {
        const prev = idx > 0 ? rows[idx - 1] : null;
        const delta = prev ? Number((item.hadir_percentage - prev.hadir_percentage).toFixed(1)) : 0;
        const x = rows.length === 1 ? ST_CHART_W / 2 : ST_PAD_X + (idx / (rows.length - 1)) * plotW;
        const y = ST_PAD_Y + ((100 - item.hadir_percentage) / 100) * plotH;
        return {
            ...item,
            idx,
            delta,
            isUp: delta >= 0,
            x,
            y,
        };
    });
});

const studentTradingLine = computed(() =>
    studentTradingPoints.value
        .map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
        .join(' '),
);

const studentTradingArea = computed(() => {
    const pts = studentTradingPoints.value;
    if (pts.length === 0) {
        return '';
    }
    const baseY = ST_CHART_H - ST_PAD_Y;
    if (pts.length === 1) {
        return `M ${pts[0].x.toFixed(1)} ${baseY} L ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)} Z`;
    }
    return `${studentTradingLine.value} L ${pts[pts.length - 1].x.toFixed(1)} ${baseY} L ${pts[0].x.toFixed(1)} ${baseY} Z`;
});

const studentTradingUp = computed(() => {
    const pts = studentTradingPoints.value;
    if (pts.length < 2) {
        return true;
    }
    return pts[pts.length - 1].hadir_percentage >= pts[0].hadir_percentage;
});

const activeStudentTrendPoint = computed(() => {
    const pts = studentTradingPoints.value;
    if (pts.length === 0) {
        return null;
    }
    if (selectedTrendIdx.value !== null && pts[selectedTrendIdx.value]) {
        return pts[selectedTrendIdx.value];
    }
    return pts[pts.length - 1];
});
const openTestAcademics = ref<Record<string, boolean>>({});

function toggleTestAcademic(academic: string) {
    openTestAcademics.value[academic] = !openTestAcademics.value[academic];
}

watch(
    () => props.detail?.student.id,
    () => {
        openTestAcademics.value = {};
    },
);

function statusChip(status: string) {
    if (status === 'hadir') {
        return 'chip-hadir';
    }
    if (status === 'alfa') {
        return 'chip-alfa';
    }
    if (status === 'libur') {
        return 'chip-neutral';
    }
    return 'chip-izin';
}

const form = reactive<{
    open: boolean;
    id: number | null;
    nis: string;
    name: string;
    birth_place: string;
    birth_date: string;
    status: string;
    address: string;
    parent_name: string;
    guardian_phone: string;
    class_level: string;
    dormitory: string;
    stifin: string;
    current_academic_group_id: string;
    current_level_id: string;
}>({
    open: false,
    id: null,
    nis: '',
    name: '',
    birth_place: '',
    birth_date: '',
    status: 'active',
    address: '',
    parent_name: '',
    guardian_phone: '',
    class_level: '',
    dormitory: '',
    stifin: '',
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
    form.birth_place = student?.birth_place ?? '';
    form.birth_date = student?.birth_date ?? '';
    form.status = student?.status ?? 'active';
    form.address = student?.address ?? '';
    form.parent_name = student?.parent_name ?? '';
    form.guardian_phone = student?.guardian_phone ?? '';
    form.class_level = student?.class_level ?? '';
    form.dormitory = student?.dormitory ?? '';
    form.stifin = student?.stifin ?? '';
    form.current_academic_group_id = student?.academic_group
        ? String(student.academic_group.id)
        : '';
    form.current_level_id = student?.level ? String(student.level.id) : '';
    if (photoInput.value) {
        photoInput.value.value = '';
    }
    form.open = true;
}

async function compressToWebp(file: File, maxSize = 600, quality = 0.78): Promise<File> {
    if (!file.type.startsWith('image/')) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
        const width = Math.max(1, Math.round(bitmap.width * scale));
        const height = Math.max(1, Math.round(bitmap.height * scale));

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            bitmap.close();
            return file;
        }
        ctx.drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/webp', quality),
        );
        if (!blob) {
            return file;
        }

        const baseName = file.name.replace(/\.[^.]+$/, '') || 'photo';
        return new File([blob], `${baseName}.webp`, { type: 'image/webp' });
    } catch {
        return file;
    }
}

async function save() {
    if (busy.value) {
        return;
    }
    busy.value = true;
    error.value = '';
    const data = new FormData();
    data.append('nis', form.nis);
    data.append('name', form.name);
    data.append('birth_place', form.birth_place);
    data.append('birth_date', form.birth_date);
    data.append('status', form.status);
    data.append('address', form.address);
    data.append('parent_name', form.parent_name);
    data.append('guardian_phone', form.guardian_phone);
    data.append('class_level', form.class_level);
    data.append('stifin', form.stifin);
    data.append('current_academic_group_id', form.current_academic_group_id);
    const selectedAcademicName =
        props.academicGroups.find((g) => g.id === Number(form.current_academic_group_id))?.name ??
        '';
    data.append('dormitory', selectedAcademicName || form.dormitory);
    data.append('current_level_id', '');
    if (form.id) {
        data.append('_method', 'put');
    }
    const file = photoInput.value?.files?.[0];
    if (file) {
        data.append('photo', await compressToWebp(file));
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
const STIFIN_OPTIONS = [
    { value: 'Ti', label: 'Ti (Thinking Introvert)' },
    { value: 'Te', label: 'Te (Thinking Extrovert)' },
    { value: 'Si', label: 'Si (Sensing Introvert)' },
    { value: 'Se', label: 'Se (Sensing Extrovert)' },
    { value: 'Ii', label: 'Ii (Intuiting Introvert)' },
    { value: 'Ie', label: 'Ie (Intuiting Extrovert)' },
    { value: 'Fi', label: 'Fi (Feeling Introvert)' },
    { value: 'Fe', label: 'Fe (Feeling Extrovert)' },
    { value: 'In', label: 'In (Instinct)' },
];

function stifinStyle(value: string | null | undefined): Record<string, string> {
    if (!value) {
        return {};
    }
    const code = value.trim();
    if (code === 'Ti' || code === 'Te') {
        return { backgroundColor: '#18181b', color: '#ffffff', borderColor: '#52525b' };
    }
    if (code === 'Si' || code === 'Se') {
        return { backgroundColor: '#dc2626', color: '#ffffff', borderColor: '#b91c1c' };
    }
    if (code === 'Ii' || code === 'Ie') {
        return { backgroundColor: '#2563eb', color: '#ffffff', borderColor: '#1d4ed8' };
    }
    if (code === 'Fi' || code === 'Fe') {
        return { backgroundColor: '#16a34a', color: '#ffffff', borderColor: '#15803d' };
    }
    if (code === 'In') {
        return { backgroundColor: '#eab308', color: '#18181b', borderColor: '#ca8a04' };
    }
    return {};
}
</script>

<template>
    <AppShell
        title="Data Anak"
        subtitle="Master data santri, ringkasan kehadiran, catatan bulanan, dan riwayat tes."
    >
        <template #actions>
            <button
                v-if="!readOnly"
                type="button"
                class="btn btn-primary btn-motion"
                @click="openForm()"
            >
                <Plus class="h-4 w-4" /> Tambah Santri
            </button>
        </template>

        <div class="mb-3 flex flex-wrap items-center gap-2">
            <div class="relative min-w-[220px] flex-1 sm:max-w-sm">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted"
                />
                <input
                    v-model="search"
                    type="search"
                    class="input h-[40px] !pl-9"
                    placeholder="Cari nama, NIS, atau akademik…"
                    aria-label="Cari santri"
                />
            </div>
            <span class="chip chip-neutral mono ml-auto text-[11px]">
                {{ filtered.length }} dari {{ students.length }} santri
            </span>
        </div>

        <div class="card overflow-hidden">
            <div
                v-if="filtered.length === 0"
                class="flex flex-col items-center px-4 py-14 text-center"
            >
                <GraduationCap class="h-10 w-10 text-muted opacity-60" />
                <p class="mt-2 text-sm font-semibold text-ink">Tidak ada santri ditemukan</p>
                <p class="mt-0.5 text-xs text-muted">
                    Coba ubah kata kunci pencarian atau pilih akademik lain di atas.
                </p>
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Santri</th>
                            <th class="text-center">STIFIn</th>
                            <th>Asrama (Akademik)</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Alfa</th>
                            <th class="text-center">Izin</th>
                            <th v-if="!readOnly" class="text-right">Aksi</th>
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
                                        class="flex h-9 w-9 items-center justify-center rounded-full bg-[color:var(--surface-2)] text-xs font-bold text-muted"
                                    >
                                        {{ student.name.slice(0, 2).toUpperCase() }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink">
                                            {{ student.name }}
                                        </p>
                                        <p class="mono text-[11px] text-muted">
                                            {{ student.nis
                                            }}<span v-if="student.class_level">
                                                • Kelas {{ student.class_level }}</span
                                            >
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span
                                    v-if="student.stifin"
                                    class="mono inline-flex min-w-[34px] items-center justify-center rounded-full border px-2 py-0.5 text-[11px] font-bold"
                                    :style="stifinStyle(student.stifin)"
                                >
                                    {{ student.stifin }}
                                </span>
                                <span v-else class="text-xs text-muted">—</span>
                            </td>
                            <td>
                                <p class="text-xs font-semibold text-ink">
                                    {{ student.academic_group?.name || student.dormitory || '—' }}
                                </p>
                                <span
                                    v-if="student.promotion_status === 'ready'"
                                    class="chip chip-warn mt-1 !py-0.5 !text-[10px]"
                                    >Akan Naik Tingkat</span
                                >
                            </td>
                            <td class="text-center">
                                <span
                                    class="mono inline-flex min-w-[30px] items-center justify-center rounded-[7px] bg-hadir-soft px-2 py-1 text-xs font-bold text-hadir-ink"
                                >
                                    {{ student.summary.hadir }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span
                                    class="mono inline-flex min-w-[30px] items-center justify-center rounded-[7px] bg-alfa-soft px-2 py-1 text-xs font-bold text-alfa-ink"
                                >
                                    {{ student.summary.alfa }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span
                                    class="mono inline-flex min-w-[30px] items-center justify-center rounded-[7px] bg-izin-soft px-2 py-1 text-xs font-bold text-izin-ink"
                                >
                                    {{ student.summary.izin }}
                                </span>
                            </td>
                            <td v-if="!readOnly">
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
                <!-- Box Nama + Data Diri -->
                <div class="space-y-3 border-b border-line pb-4">
                    <div class="flex flex-wrap items-center gap-4">
                        <img
                            v-if="detail.student.photo_url"
                            :src="detail.student.photo_url"
                            :alt="detail.student.name"
                            class="h-16 w-16 rounded-2xl object-cover shadow-sm"
                        />
                        <div
                            v-else
                            class="flex h-16 w-16 items-center justify-center rounded-2xl bg-[color:var(--surface-2)] text-xl font-bold text-muted"
                        >
                            {{ detail.student.name.slice(0, 2).toUpperCase() }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-display text-lg font-bold text-ink">
                                {{ detail.student.name }}
                            </h2>
                            <p class="mono text-sm text-muted">
                                {{ detail.student.nis }} • {{ detail.student.class_level ?? '—' }}
                            </p>
                            <span
                                v-if="detail.student.promotion_status === 'ready'"
                                class="chip chip-warn mt-1 !py-0.5 !text-[10px]"
                                >Akan Naik Tingkat</span
                            >
                        </div>
                        <button
                            type="button"
                            class="btn btn-outline btn-icon !h-9 !w-9 shrink-0"
                            :aria-expanded="showStudentBio"
                            aria-label="Lihat data diri santri"
                            title="Data diri santri"
                            @click="showStudentBio = !showStudentBio"
                        >
                            <Menu class="h-4 w-4" />
                        </button>
                    </div>

                    <dl
                        v-if="showStudentBio"
                        class="grid gap-x-4 gap-y-2 rounded-xl border border-line bg-[color:var(--surface-2)]/50 px-3.5 py-2.5 text-[11px] sm:grid-cols-3"
                    >
                        <div>
                            <dt class="text-muted">TTL</dt>
                            <dd class="font-medium text-ink">
                                {{
                                    detail.student.birth_place || detail.student.birth_date
                                        ? `${detail.student.birth_place || '—'}${detail.student.birth_date ? `, ${formatDate(detail.student.birth_date)}` : ''}`
                                        : '—'
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted">Asrama / Akademik</dt>
                            <dd class="font-medium text-ink">
                                {{ detail.student.dormitory || '—' }}
                                <span v-if="detail.student.academic_group">
                                    · {{ detail.student.academic_group }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted">Wali / No. WA</dt>
                            <dd class="font-medium text-ink">
                                {{ detail.student.parent_name || '—' }}
                                <span v-if="detail.student.guardian_phone" class="mono text-muted">
                                    ({{ detail.student.guardian_phone }})
                                </span>
                            </dd>
                        </div>
                        <div class="sm:col-span-3 flex flex-wrap items-center gap-x-6 gap-y-2">
                            <div>
                                <dt class="text-muted">Alamat</dt>
                                <dd class="font-medium text-ink">
                                    {{ detail.student.address || '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted">STIFIn</dt>
                                <dd class="mt-0.5 font-medium text-ink">
                                    <span
                                        v-if="detail.student.stifin"
                                        class="mono inline-flex items-center justify-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                        :style="stifinStyle(detail.student.stifin)"
                                    >
                                        {{ detail.student.stifin }}
                                    </span>
                                    <span v-else>—</span>
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <!-- Slider / Tab Selector -->
                <div class="flex gap-2 border-b border-line pb-2" role="tablist">
                    <button
                        type="button"
                        class="btn btn-sm"
                        :class="activeTab === 'stats' ? 'btn-primary' : 'btn-outline'"
                        @click="activeTab = 'stats'"
                    >
                        Statistik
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

                <!-- Slider Content (solid fixed height, inner scroll) -->
                <div class="h-[380px] overflow-y-auto pr-1">
                    <!-- Tab 1: Statistik Selama Menjadi Santri (Trading) -->
                    <div v-if="activeTab === 'stats'" class="space-y-3.5">
                        <div class="grid grid-cols-4 gap-2 text-center">
                            <div
                                class="rounded-xl border border-line bg-[color:var(--surface-2)]/50 p-2.5"
                            >
                                <p class="text-[10px] text-muted">Kehadiran</p>
                                <p
                                    class="font-display text-base font-bold"
                                    :class="studentTradingUp ? 'text-hadir-ink' : 'text-alfa-ink'"
                                >
                                    {{ detail.lifetimeSummary?.hadir_percentage ?? 0 }}%
                                </p>
                            </div>
                            <div
                                class="rounded-xl border border-line bg-[color:var(--surface-2)]/50 p-2.5"
                            >
                                <p class="text-[10px] text-muted">Total Hadir</p>
                                <p class="mono text-base font-bold text-hadir-ink">
                                    {{ detail.lifetimeSummary?.hadir ?? 0 }}
                                </p>
                            </div>
                            <div
                                class="rounded-xl border border-line bg-[color:var(--surface-2)]/50 p-2.5"
                            >
                                <p class="text-[10px] text-muted">Total Alfa</p>
                                <p class="mono text-base font-bold text-alfa-ink">
                                    {{ detail.lifetimeSummary?.alfa ?? 0 }}
                                </p>
                            </div>
                            <div
                                class="rounded-xl border border-line bg-[color:var(--surface-2)]/50 p-2.5"
                            >
                                <p class="text-[10px] text-muted">Total Izin</p>
                                <p class="mono text-base font-bold text-izin-ink">
                                    {{ detail.lifetimeSummary?.izin ?? 0 }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="space-y-3 rounded-[12px] border border-line bg-[color:var(--surface-2)]/40 p-3.5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-ink">
                                    Tren Kehadiran Selama Menjadi Santri
                                </p>
                                <span
                                    v-if="activeStudentTrendPoint"
                                    class="mono text-[11px] font-semibold text-muted"
                                >
                                    {{ activeStudentTrendPoint.label }}:
                                    <strong class="text-ink">
                                        {{ activeStudentTrendPoint.hadir_percentage }}%
                                    </strong>
                                    ({{ activeStudentTrendPoint.hadir }}H ·
                                    {{ activeStudentTrendPoint.alfa }}A ·
                                    {{ activeStudentTrendPoint.izin }}I)
                                </span>
                            </div>

                            <div
                                v-if="studentTradingPoints.length === 0"
                                class="py-10 text-center text-xs text-muted"
                            >
                                Belum ada riwayat absensi untuk ditampilkan.
                            </div>

                            <template v-else>
                                <svg
                                    :viewBox="`0 0 ${ST_CHART_W} ${ST_CHART_H}`"
                                    class="h-[148px] w-full overflow-visible"
                                    role="img"
                                    aria-label="Grafik trading kehadiran santri"
                                >
                                    <defs>
                                        <linearGradient
                                            id="studentTradingGrad"
                                            x1="0"
                                            y1="0"
                                            x2="0"
                                            y2="1"
                                        >
                                            <stop
                                                offset="0%"
                                                :stop-color="
                                                    studentTradingUp
                                                        ? 'var(--hadir)'
                                                        : 'var(--alfa)'
                                                "
                                                stop-opacity="0.28"
                                            />
                                            <stop
                                                offset="100%"
                                                :stop-color="
                                                    studentTradingUp
                                                        ? 'var(--hadir)'
                                                        : 'var(--alfa)'
                                                "
                                                stop-opacity="0.02"
                                            />
                                        </linearGradient>
                                    </defs>
                                    <g v-for="level in [0, 50, 100]" :key="level">
                                        <line
                                            :x1="ST_PAD_X"
                                            :x2="ST_CHART_W - ST_PAD_X"
                                            :y1="
                                                ST_PAD_Y +
                                                ((100 - level) / 100) * (ST_CHART_H - ST_PAD_Y * 2)
                                            "
                                            :y2="
                                                ST_PAD_Y +
                                                ((100 - level) / 100) * (ST_CHART_H - ST_PAD_Y * 2)
                                            "
                                            stroke="var(--line)"
                                            stroke-dasharray="3 3"
                                        />
                                        <text
                                            x="2"
                                            :y="
                                                ST_PAD_Y +
                                                ((100 - level) / 100) *
                                                    (ST_CHART_H - ST_PAD_Y * 2) +
                                                3
                                            "
                                            class="mono fill-[var(--muted)] text-[9px]"
                                        >
                                            {{ level }}%
                                        </text>
                                    </g>
                                    <path :d="studentTradingArea" fill="url(#studentTradingGrad)" />
                                    <path
                                        :d="studentTradingLine"
                                        fill="none"
                                        :stroke="studentTradingUp ? 'var(--hadir)' : 'var(--alfa)'"
                                        stroke-width="2.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <g
                                        v-for="pt in studentTradingPoints"
                                        :key="pt.month"
                                        class="cursor-pointer"
                                        @click="selectedTrendIdx = pt.idx"
                                    >
                                        <circle
                                            :cx="pt.x"
                                            :cy="pt.y"
                                            :r="activeStudentTrendPoint?.idx === pt.idx ? 5.5 : 3.5"
                                            :fill="pt.isUp ? 'var(--hadir)' : 'var(--alfa)'"
                                            stroke="var(--surface)"
                                            stroke-width="2"
                                        />
                                    </g>
                                </svg>

                                <div class="flex gap-2 overflow-x-auto pb-1">
                                    <button
                                        v-for="pt in studentTradingPoints"
                                        :key="`st-box-${pt.month}`"
                                        type="button"
                                        class="min-w-[82px] shrink-0 cursor-pointer rounded-xl border px-2.5 py-1.5 text-left transition-colors"
                                        :class="
                                            activeStudentTrendPoint?.idx === pt.idx
                                                ? 'border-[color:var(--accent)] bg-[color:var(--surface)]'
                                                : 'border-line bg-[color:var(--surface)]/60 hover:border-[color:var(--ink)]/25'
                                        "
                                        @click="selectedTrendIdx = pt.idx"
                                    >
                                        <p class="mono text-[10px] text-muted">{{ pt.label }}</p>
                                        <p class="mono text-xs font-bold text-ink">
                                            {{ pt.hadir_percentage }}%
                                        </p>
                                        <p
                                            class="mono text-[10px] font-semibold"
                                            :class="pt.isUp ? 'text-hadir-ink' : 'text-alfa-ink'"
                                        >
                                            {{ pt.delta >= 0 ? `+${pt.delta}` : pt.delta }}%
                                        </p>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Tab 2: Calendar (kotak tanggal berwarna sesuai kehadiran) -->
                    <div v-else-if="activeTab === 'calendar'" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="section-title flex items-center gap-2">
                                <CalendarDays class="h-4 w-4 text-muted" /> Kalender Setoran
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

                        <!-- Legend -->
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-muted">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-[3px] bg-hadir" /> Hadir
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-[3px] bg-izin" /> Izin
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-[3px] bg-alfa" /> Alfa
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span
                                    class="h-2.5 w-2.5 rounded-[3px] border border-line bg-[color:var(--surface-2)]"
                                />
                                Kosong
                            </span>
                        </div>

                        <!-- Weekday headers -->
                        <div
                            class="grid grid-cols-7 gap-1.5 text-center text-[10px] font-bold tracking-wide text-muted uppercase"
                        >
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                            <span>Min</span>
                        </div>

                        <!-- Date boxes -->
                        <div class="grid grid-cols-7 gap-1.5">
                            <template v-for="cell in monthCells" :key="cell.key">
                                <div v-if="!cell.date" class="aspect-square" />
                                <button
                                    v-else
                                    type="button"
                                    class="mono flex aspect-square cursor-pointer items-center justify-center rounded-[9px] border text-xs transition-transform active:scale-95"
                                    :class="
                                        calendarCellClass(
                                            cell.tone,
                                            selectedCalendarDate === cell.date,
                                        )
                                    "
                                    :title="formatDate(cell.date)"
                                    @click="
                                        selectedCalendarDate =
                                            selectedCalendarDate === cell.date ? '' : cell.date
                                    "
                                >
                                    {{ cell.day }}
                                </button>
                            </template>
                        </div>

                        <!-- Selected date details -->
                        <div
                            v-if="selectedCalendarDate"
                            class="anim-rise rounded-[12px] border border-line bg-[color:var(--surface-2)] p-3.5"
                        >
                            <p class="text-xs font-bold text-ink">
                                {{ formatDate(selectedCalendarDate) }}
                            </p>
                            <p
                                v-if="selectedDayEntries.length === 0"
                                class="mt-1.5 text-xs text-muted"
                            >
                                Tidak ada catatan kehadiran pada tanggal ini.
                            </p>
                            <ul v-else class="mt-2 space-y-2 divide-y divide-[color:var(--line)]">
                                <li
                                    v-for="entry in selectedDayEntries"
                                    :key="entry.id"
                                    class="pt-2 text-xs first:pt-0"
                                >
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="chip !px-2 !py-0.5 !text-[10px] font-bold uppercase"
                                            :class="statusChip(entry.status)"
                                        >
                                            {{ entry.status }}
                                        </span>
                                        <span v-if="entry.time" class="mono text-[10px] text-muted">
                                            {{ entry.time }}
                                        </span>
                                        <span v-if="entry.group" class="text-[10px] text-muted">
                                            • {{ entry.group }}
                                        </span>
                                    </div>
                                    <p v-if="entry.setoran" class="mt-1 leading-snug text-ink">
                                        {{ entry.setoran }}
                                    </p>
                                    <p
                                        v-if="entry.notes"
                                        class="mt-0.5 text-[11px] italic text-muted"
                                    >
                                        {{ entry.notes }}
                                    </p>
                                </li>
                            </ul>
                        </div>
                        <p v-else class="text-center text-[11px] text-muted">
                            Klik salah satu kotak tanggal untuk melihat detail kehadiran & setoran.
                        </p>
                    </div>

                    <!-- Tab 3: Tests (accordion box per academic) -->
                    <div v-else-if="activeTab === 'tests'" class="space-y-3">
                        <h3 class="section-title flex items-center gap-2">
                            <ClipboardList class="h-4 w-4 text-muted" /> Riwayat Tes
                        </h3>
                        <div
                            v-if="Object.keys(detail.tests).length === 0"
                            class="py-10 text-center text-xs text-muted"
                        >
                            Belum ada riwayat tes.
                        </div>
                        <div v-else class="space-y-2.5">
                            <div
                                v-for="(tests, academic) in detail.tests"
                                :key="academic"
                                class="overflow-hidden rounded-[12px] border border-line bg-[color:var(--surface-2)]"
                            >
                                <button
                                    type="button"
                                    class="flex w-full cursor-pointer items-center justify-between gap-3 px-4 py-3 text-left transition-colors hover:bg-white/[0.03]"
                                    :aria-expanded="!!openTestAcademics[String(academic)]"
                                    @click="toggleTestAcademic(String(academic))"
                                >
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="truncate text-sm font-bold text-ink">
                                            {{ academic }}
                                        </span>
                                        <span
                                            class="chip chip-neutral mono !px-2 !py-0.5 !text-[10px]"
                                        >
                                            {{ tests.length }} tes
                                        </span>
                                    </div>
                                    <ChevronDown
                                        class="h-4 w-4 shrink-0 text-muted transition-transform duration-300"
                                        :class="{
                                            'rotate-180': openTestAcademics[String(academic)],
                                        }"
                                    />
                                </button>

                                <div
                                    class="grid transition-[grid-template-rows] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :class="
                                        openTestAcademics[String(academic)]
                                            ? 'grid-rows-[1fr]'
                                            : 'grid-rows-[0fr]'
                                    "
                                >
                                    <div class="overflow-hidden">
                                        <ul
                                            class="divide-y divide-[color:var(--line)] border-t border-line bg-surface px-4"
                                        >
                                            <li
                                                v-for="test in tests"
                                                :key="test.id"
                                                class="py-2.5 text-xs"
                                            >
                                                <div
                                                    class="flex items-center justify-between gap-2"
                                                >
                                                    <span class="font-semibold text-ink">
                                                        {{ test.test_name }}
                                                        <span class="text-muted">
                                                            (Tes ke-{{ test.attempt_number }})
                                                        </span>
                                                    </span>
                                                    <span
                                                        class="chip !py-0.5 !text-[10px]"
                                                        :class="
                                                            test.result === 'lulus'
                                                                ? 'chip-ok'
                                                                : test.result === 'gagal'
                                                                  ? 'chip-danger'
                                                                  : 'chip-warn'
                                                        "
                                                    >
                                                        {{ test.result_label }}
                                                    </span>
                                                </div>
                                                <p class="mt-1 text-muted">
                                                    {{ formatDate(test.test_date) }}
                                                    <span v-if="test.score">
                                                        • Nilai {{ test.score }}
                                                    </span>
                                                </p>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <div
                    class="flex w-full flex-wrap items-center gap-3"
                    :class="activeTab === 'calendar' ? 'justify-between' : 'justify-end'"
                >
                    <div
                        v-if="activeTab === 'calendar'"
                        class="flex flex-wrap items-center gap-1.5 text-xs font-semibold"
                    >
                        <span class="chip chip-hadir mono"
                            >Hadir {{ monthlyAttendanceSummary.hadir }}</span
                        >
                        <span class="chip chip-alfa mono"
                            >Alfa {{ monthlyAttendanceSummary.alfa }}</span
                        >
                        <span class="chip chip-izin mono"
                            >Izin {{ monthlyAttendanceSummary.izin }}</span
                        >
                        <span
                            v-if="monthlyAttendanceSummary.libur > 0"
                            class="chip chip-neutral mono"
                            >Libur {{ monthlyAttendanceSummary.libur }}</span
                        >
                        <span class="chip chip-neutral mono"
                            >Total {{ monthlyAttendanceSummary.total }}</span
                        >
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
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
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
                        <label class="label" for="st-birth-place">Tempat Lahir</label>
                        <input
                            id="st-birth-place"
                            v-model="form.birth_place"
                            class="input"
                            maxlength="100"
                            placeholder="Kota lahir"
                        />
                    </div>
                    <div>
                        <label class="label" for="st-birth-date">Tanggal Lahir</label>
                        <input
                            id="st-birth-date"
                            v-model="form.birth_date"
                            type="date"
                            class="input"
                        />
                    </div>
                    <div>
                        <label class="label" for="st-academic">Asrama (Akademik)</label>
                        <select
                            id="st-academic"
                            v-model="form.current_academic_group_id"
                            class="select"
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
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="st-class">Kelas / Jenjang</label>
                        <input
                            id="st-class"
                            v-model="form.class_level"
                            list="class-level-options"
                            class="input"
                            maxlength="20"
                            placeholder="1, 2, MI, MTs, MA"
                        />
                        <datalist id="class-level-options">
                            <option value="1" />
                            <option value="2" />
                            <option value="3" />
                            <option value="4" />
                            <option value="5" />
                            <option value="6" />
                            <option value="MI" />
                            <option value="MTs" />
                            <option value="MA" />
                        </datalist>
                    </div>
                    <div>
                        <label class="label" for="st-stifin">STIFIn (opsional)</label>
                        <select id="st-stifin" v-model="form.stifin" class="select">
                            <option value="">— Belum diisi —</option>
                            <option
                                v-for="opt in STIFIN_OPTIONS"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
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
            <p class="text-sm leading-relaxed text-ink">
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
