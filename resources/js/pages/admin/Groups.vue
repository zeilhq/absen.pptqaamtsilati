<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarClock,
    ChevronDown,
    Loader2,
    Pencil,
    Plus,
    Trash2,
    TrendingUp,
    Users,
} from 'lucide-vue-next';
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
interface AttendanceStats {
    hadir: number;
    alfa: number;
    izin: number;
    total: number;
    hadir_percentage: number;
}
interface DailyPoint {
    date: string;
    hadir: number;
    alfa: number;
    izin: number;
    total: number;
    hadir_percentage: number;
}
interface TeachingGroupRow {
    id: number;
    name: string;
    teacher_id: number;
    teacher: string | null;
    teachers: Array<{ id: number; name: string; role: string; role_label: string }>;
    academic_group_id: number | null;
    academic_group: string | null;
    academic_level_id: number | null;
    level: string | null;
    students: Array<{
        id: number;
        nis: string;
        name: string;
        attendance: AttendanceStats;
    }>;
    attendance: AttendanceStats;
    daily?: DailyPoint[];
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
    dormitory?: string | null;
    current_academic_group_id: number | null;
    current_level_id: number | null;
}

interface AcademicScheduleOption {
    id: number;
    day_of_week: number;
    day_label: string;
    slot_label: string;
    time: string;
}

const props = defineProps<{
    readOnly?: boolean;
    groupEndpointBase?: string;
    baseUrl?: string;
    pageTitle?: string | null;
    period: { label: string };
    dateRange?: { start_date: string; end_date: string };
    selectedAcademicId?: number | null;
    academicSchedules?: AcademicScheduleOption[];
    teacherKbmSessions?: Record<string, number[]>;
    academicGroups: AcademicRow[];
    teachingGroups: TeachingGroupRow[];
    teachers: TeacherOption[];
    students: StudentOption[];
}>();

const endpointBase = computed(() => props.groupEndpointBase ?? '/admin/groups');

const sessionModal = reactive<{
    open: boolean;
    teacherId: number | null;
    teacherName: string;
    academicId: number | null;
    mode: 'all' | 'custom';
    selectedIds: number[];
    busy: boolean;
    error: string;
}>({
    open: false,
    teacherId: null,
    teacherName: '',
    academicId: null,
    mode: 'all',
    selectedIds: [],
    busy: false,
    error: '',
});

const groupedAcademicSchedules = computed(() => {
    const groups: Array<{ day_of_week: number; day_label: string; items: AcademicScheduleOption[] }> = [];
    for (const slot of props.academicSchedules ?? []) {
        let bucket = groups.find((g) => g.day_of_week === slot.day_of_week);
        if (!bucket) {
            bucket = { day_of_week: slot.day_of_week, day_label: slot.day_label, items: [] };
            groups.push(bucket);
        }
        bucket.items.push(slot);
    }
    return groups;
});

function teacherSessionBadge(teacherId: number): string | null {
    const map = props.teacherKbmSessions ?? {};
    if (!(String(teacherId) in map)) {
        return null;
    }
    const total = (props.academicSchedules ?? []).length;
    const count = map[String(teacherId)].length;
    return total > 0 ? `${count}/${total}` : `${count}`;
}

function openTeacherSessions(teacher: { id: number; name: string }, academicId: number | null) {
    if (props.readOnly || !academicId) {
        return;
    }
    const map = props.teacherKbmSessions ?? {};
    const hasCustom = String(teacher.id) in map;
    sessionModal.teacherId = teacher.id;
    sessionModal.teacherName = teacher.name;
    sessionModal.academicId = academicId;
    sessionModal.mode = hasCustom ? 'custom' : 'all';
    sessionModal.selectedIds = hasCustom
        ? [...map[String(teacher.id)]]
        : (props.academicSchedules ?? []).map((s) => s.id);
    sessionModal.error = '';
    sessionModal.open = true;
}

function toggleSessionId(id: number) {
    const idx = sessionModal.selectedIds.indexOf(id);
    if (idx === -1) {
        sessionModal.selectedIds.push(id);
    } else {
        sessionModal.selectedIds.splice(idx, 1);
    }
}

function toggleDaySessions(dayItems: AcademicScheduleOption[]) {
    const allSelected = dayItems.every((s) => sessionModal.selectedIds.includes(s.id));
    if (allSelected) {
        const drop = new Set(dayItems.map((s) => s.id));
        sessionModal.selectedIds = sessionModal.selectedIds.filter((id) => !drop.has(id));
    } else {
        const next = new Set(sessionModal.selectedIds);
        for (const s of dayItems) {
            next.add(s.id);
        }
        sessionModal.selectedIds = [...next];
    }
}

function saveTeacherSessions() {
    if (!sessionModal.teacherId || !sessionModal.academicId || sessionModal.busy) {
        return;
    }
    sessionModal.busy = true;
    sessionModal.error = '';
    router.put(
        `${endpointBase.value}/academic/${sessionModal.academicId}/teachers/${sessionModal.teacherId}/sessions`,
        {
            mode: sessionModal.mode,
            kbm_schedule_ids: sessionModal.mode === 'custom' ? sessionModal.selectedIds : [],
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                sessionModal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                sessionModal.error = Object.values(errors)[0] ?? 'Gagal menyimpan sesi KBM.';
            },
            onFinish: () => {
                sessionModal.busy = false;
            },
        },
    );
}

const currentAcademicName = computed(
    () =>
        props.academicGroups.find((group) => group.id === props.selectedAcademicId)?.name ??
        'Semua Akademik',
);

const error = ref('');
const busy = ref(false);

/* Teaching group form */
const tgForm = reactive<{
    open: boolean;
    id: number | null;
    name: string;
    academic_group_id: string;
    teacher_ids: number[];
    teacher_search: string;
}>({
    open: false,
    id: null,
    name: '',
    academic_group_id: '',
    teacher_ids: [],
    teacher_search: '',
});
const expandedTeacherGroups = ref<string[]>([]);
const teacherCandidates = computed(() => {
    const q = tgForm.teacher_search.trim().toLowerCase();
    return props.teachers.filter((t) => !q || t.name.toLowerCase().includes(q));
});
const teacherAcademicGroups = computed(() => {
    const candidateIds = new Set(teacherCandidates.value.map((t) => t.id));
    const matchedIds = new Set<number>();
    const groups: Array<{ name: string; teachers: TeacherOption[]; selectedCount: number }> = [];

    for (const academic of props.academicGroups) {
        const memberIds = new Set<number>([
            ...academic.teachers.map((t) => t.id),
            ...(academic.leader_id ? [academic.leader_id] : []),
        ]);
        const list = teacherCandidates.value.filter((t) => memberIds.has(t.id));
        if (list.length > 0) {
            for (const t of list) {
                if (candidateIds.has(t.id)) {
                    matchedIds.add(t.id);
                }
            }
            groups.push({
                name: academic.name,
                teachers: list,
                selectedCount: list.filter((t) => tgForm.teacher_ids.includes(t.id)).length,
            });
        }
    }

    const unassigned = teacherCandidates.value.filter((t) => !matchedIds.has(t.id));
    const supervisors = unassigned.filter((t) => t.role === 'supervisor');
    if (supervisors.length > 0) {
        groups.push({
            name: 'Supervisor',
            teachers: supervisors,
            selectedCount: supervisors.filter((t) => tgForm.teacher_ids.includes(t.id)).length,
        });
    }

    const admins = unassigned.filter((t) => t.role === 'admin');
    if (admins.length > 0) {
        groups.push({
            name: 'Admin',
            teachers: admins,
            selectedCount: admins.filter((t) => tgForm.teacher_ids.includes(t.id)).length,
        });
    }

    const others = unassigned.filter((t) => t.role !== 'supervisor' && t.role !== 'admin');
    if (others.length > 0) {
        groups.push({
            name: 'Tanpa Asrama / Lainnya',
            teachers: others,
            selectedCount: others.filter((t) => tgForm.teacher_ids.includes(t.id)).length,
        });
    }

    return groups;
});

function isTeacherGroupExpanded(name: string): boolean {
    if (tgForm.teacher_search.trim().length > 0) {
        return true;
    }
    return expandedTeacherGroups.value.includes(name);
}

function toggleTeacherGroup(name: string) {
    expandedTeacherGroups.value = expandedTeacherGroups.value.includes(name)
        ? expandedTeacherGroups.value.filter((item) => item !== name)
        : [...expandedTeacherGroups.value, name];
}

function openGroupForm(group?: TeachingGroupRow) {
    error.value = '';
    tgForm.id = group?.id ?? null;
    tgForm.name = group?.name ?? '';
    tgForm.academic_group_id = group?.academic_group_id
        ? String(group.academic_group_id)
        : props.selectedAcademicId
          ? String(props.selectedAcademicId)
          : '';
    tgForm.teacher_ids = group?.teachers?.length
        ? group.teachers.map((t) => t.id)
        : group?.teacher_id
          ? [group.teacher_id]
          : [];
    tgForm.teacher_search = '';
    expandedTeacherGroups.value = [];
    tgForm.open = true;
}

function toggleGroupTeacher(id: number) {
    tgForm.teacher_ids = tgForm.teacher_ids.includes(id)
        ? tgForm.teacher_ids.filter((item) => item !== id)
        : [...tgForm.teacher_ids, id];
}

function saveGroup() {
    if (busy.value) {
        return;
    }
    if (tgForm.teacher_ids.length === 0) {
        error.value = 'Pilih minimal 1 pengajar / pengurus untuk kelompok ini.';
        return;
    }
    busy.value = true;
    error.value = '';
    const payload = {
        name: tgForm.name,
        academic_group_id: tgForm.academic_group_id || null,
        teacher_ids: tgForm.teacher_ids,
        teacher_id: tgForm.teacher_ids[0],
    };
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            tgForm.open = false;
        },
        onError: (errors: Record<string, string>) => {
            error.value = Object.values(errors)[0] ?? 'Gagal menyimpan kelompok.';
        },
        onFinish: () => {
            busy.value = false;
        },
    };
    if (tgForm.id) {
        router.put(`${endpointBase.value}/teaching/${tgForm.id}`, payload, options);
    } else {
        router.post(`${endpointBase.value}/teaching`, payload, options);
    }
}

function deleteGroup(group: TeachingGroupRow) {
    if (window.confirm(`Hapus kelompok ${group.name}?`)) {
        router.delete(`${endpointBase.value}/teaching/${group.id}`, { preserveScroll: true });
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
const expandedDormitories = ref<string[]>([]);
const memberCandidates = computed(() => {
    const q = memberForm.search.trim().toLowerCase();
    return props.students.filter(
        (s) => !q || s.name.toLowerCase().includes(q) || s.nis.includes(q),
    );
});
const dormitoryGroups = computed(() => {
    const map = new Map<string, StudentOption[]>();
    for (const student of memberCandidates.value) {
        const name =
            student.dormitory?.trim() ||
            props.academicGroups.find((g) => g.id === student.current_academic_group_id)?.name ||
            'Tanpa Asrama';
        const list = map.get(name) ?? [];
        list.push(student);
        map.set(name, list);
    }
    return Array.from(map.entries())
        .sort(([a], [b]) => {
            if (a === 'Tanpa Asrama') {
                return 1;
            }
            if (b === 'Tanpa Asrama') {
                return -1;
            }
            return a.localeCompare(b, 'id');
        })
        .map(([name, students]) => ({
            name,
            students,
            selectedCount: students.filter((s) => memberForm.selected.includes(s.id)).length,
        }));
});

function isDormitoryExpanded(name: string): boolean {
    if (memberForm.search.trim().length > 0) {
        return true;
    }
    return expandedDormitories.value.includes(name);
}

function toggleDormitory(name: string) {
    expandedDormitories.value = expandedDormitories.value.includes(name)
        ? expandedDormitories.value.filter((item) => item !== name)
        : [...expandedDormitories.value, name];
}

function openMembers(group: TeachingGroupRow) {
    memberForm.group = group;
    memberForm.selected = group.students.map((s) => s.id);
    memberForm.search = '';
    expandedDormitories.value = [];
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
        `${endpointBase.value}/teaching/${memberForm.group.id}/students`,
        { student_ids: memberForm.selected },
        {
            preserveScroll: true,
            onSuccess: () => {
                memberForm.open = false;
            },
        },
    );
}

/* Donut analytics & detail modal */
const DONUT_RADIUS = 54;
const DONUT_CIRC = 2 * Math.PI * DONUT_RADIUS;

function donutSegments(stats: AttendanceStats) {
    if (stats.total === 0) {
        return [];
    }
    const hadirLen = (stats.hadir / stats.total) * DONUT_CIRC;
    const alfaLen = (stats.alfa / stats.total) * DONUT_CIRC;
    const izinLen = (stats.izin / stats.total) * DONUT_CIRC;

    return [
        {
            label: 'Hadir',
            count: stats.hadir,
            value: hadirLen,
            offset: 0,
            color: 'var(--hadir)',
            dotClass: 'bg-hadir',
        },
        {
            label: 'Alfa',
            count: stats.alfa,
            value: alfaLen,
            offset: -hadirLen,
            color: 'var(--alfa)',
            dotClass: 'bg-alfa',
        },
        {
            label: 'Izin',
            count: stats.izin,
            value: izinLen,
            offset: -(hadirLen + alfaLen),
            color: 'var(--izin)',
            dotClass: 'bg-izin',
        },
    ];
}

const analysisModal = reactive<{
    open: boolean;
    groupId: number | null;
    startDate: string;
    endDate: string;
    loading: boolean;
}>({
    open: false,
    groupId: null,
    startDate: props.dateRange?.start_date ?? '',
    endDate: props.dateRange?.end_date ?? '',
    loading: false,
});

const activeAnalysisGroup = computed(
    () => props.teachingGroups.find((g) => g.id === analysisModal.groupId) ?? null,
);

const analysisStudentsSorted = computed(() => {
    const list = activeAnalysisGroup.value?.students ?? [];
    return [...list].sort(
        (a, b) =>
            b.attendance.alfa - a.attendance.alfa ||
            a.attendance.hadir_percentage - b.attendance.hadir_percentage ||
            a.name.localeCompare(b.name, 'id'),
    );
});

const selectedDayIndex = ref<number | null>(null);

const CHART_W = 560;
const CHART_H = 160;
const CHART_PAD_X = 24;
const CHART_PAD_Y = 18;

const SHORT_MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

function formatShortDate(isoDate: string): string {
    const parts = isoDate.split('-');
    if (parts.length !== 3) {
        return isoDate;
    }
    const day = Number(parts[2]);
    const month = SHORT_MONTHS[Math.max(0, Number(parts[1]) - 1)] ?? '';
    return `${day} ${month}`;
}

const analysisDaily = computed(() => {
    const rows = activeAnalysisGroup.value?.daily ?? [];
    return rows.map((item, idx) => {
        const prev = idx > 0 ? rows[idx - 1] : null;
        const delta = prev ? Number((item.hadir_percentage - prev.hadir_percentage).toFixed(1)) : 0;
        const isUp = delta >= 0;
        return {
            ...item,
            label: formatShortDate(item.date),
            delta,
            isUp,
        };
    });
});

const tradingPoints = computed(() => {
    const rows = analysisDaily.value;
    if (rows.length === 0) {
        return [];
    }
    const plotW = CHART_W - CHART_PAD_X * 2;
    const plotH = CHART_H - CHART_PAD_Y * 2;
    return rows.map((item, idx) => {
        const x = rows.length === 1 ? CHART_W / 2 : CHART_PAD_X + (idx / (rows.length - 1)) * plotW;
        const y = CHART_PAD_Y + ((100 - item.hadir_percentage) / 100) * plotH;
        return {
            ...item,
            x,
            y,
            idx,
        };
    });
});

const tradingLinePath = computed(() =>
    tradingPoints.value
        .map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
        .join(' '),
);

const tradingAreaPath = computed(() => {
    const pts = tradingPoints.value;
    if (pts.length === 0) {
        return '';
    }
    const baseY = CHART_H - CHART_PAD_Y;
    const line = tradingLinePath.value;
    if (pts.length === 1) {
        return `M ${pts[0].x.toFixed(1)} ${baseY} L ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)} Z`;
    }
    return `${line} L ${pts[pts.length - 1].x.toFixed(1)} ${baseY} L ${pts[0].x.toFixed(1)} ${baseY} Z`;
});

const tradingOverallUp = computed(() => {
    const rows = analysisDaily.value;
    if (rows.length < 2) {
        return true;
    }
    return rows[rows.length - 1].hadir_percentage >= rows[0].hadir_percentage;
});

const activeDayPoint = computed(() => {
    const pts = tradingPoints.value;
    if (pts.length === 0) {
        return null;
    }
    if (selectedDayIndex.value !== null && pts[selectedDayIndex.value]) {
        return pts[selectedDayIndex.value];
    }
    return pts[pts.length - 1];
});

function openAnalysis(group: TeachingGroupRow) {
    analysisModal.groupId = group.id;
    analysisModal.startDate = props.dateRange?.start_date ?? '';
    analysisModal.endDate = props.dateRange?.end_date ?? '';
    selectedDayIndex.value = null;
    analysisModal.open = true;
}

function applyAnalysisFilter() {
    if (!analysisModal.startDate || !analysisModal.endDate) {
        return;
    }
    if (analysisModal.startDate > analysisModal.endDate) {
        return;
    }
    analysisModal.loading = true;
    const query: Record<string, string | number> = {
        start_date: analysisModal.startDate,
        end_date: analysisModal.endDate,
    };
    if (props.selectedAcademicId) {
        query.academic_group_id = props.selectedAcademicId;
    }
    router.get(props.baseUrl ?? groupRoutes.index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        only: ['teachingGroups', 'dateRange'],
        onFinish: () => {
            analysisModal.loading = false;
        },
    });
}
</script>

<template>
    <AppShell
        :title="pageTitle || 'Kelompok'"
        :subtitle="`Kelompok, pengajar, dan santri • ${currentAcademicName} • ${period.label}`"
    >
        <template #actions>
            <button
                v-if="!readOnly"
                type="button"
                class="btn btn-primary btn-motion"
                @click="openGroupForm()"
            >
                <Plus class="h-4 w-4" /> Tambah Kelompok
            </button>
        </template>

        <section>
            <div
                v-if="teachingGroups.length === 0"
                class="card flex flex-col items-center px-4 py-12 text-center"
            >
                <Users class="h-10 w-10 text-muted opacity-60" />
                <p class="mt-2 text-sm font-semibold text-ink">
                    Belum ada kelompok di akademik ini.
                </p>
            </div>
            <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="group in teachingGroups"
                    :key="group.id"
                    class="card card-pad flex flex-col justify-between gap-4 transition-colors hover:border-[color:var(--ink)]/25"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3
                                    class="truncate font-display text-base font-bold tracking-tight text-ink"
                                >
                                    {{ group.name }}
                                </h3>
                                <p class="mt-0.5 text-[11px] text-muted">
                                    {{ group.teachers.length || (group.teacher ? 1 : 0) }} pengajar
                                    • {{ group.students.length }} santri
                                </p>
                            </div>
                            <button
                                type="button"
                                class="btn btn-ghost !h-7 shrink-0 !gap-1 !px-2 !text-[11px] text-muted hover:text-ink"
                                @click="openAnalysis(group)"
                            >
                                <TrendingUp class="h-3.5 w-3.5" /> Analisa
                            </button>
                        </div>

                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-center gap-4 rounded-2xl border border-line bg-[color:var(--surface-2)]/50 p-3 text-left transition-all duration-150 hover:border-[color:var(--ink)]/20 hover:bg-[color:var(--surface-2)]"
                            :aria-label="`Lihat analisa kehadiran ${group.name}`"
                            @click="openAnalysis(group)"
                        >
                            <div class="relative h-[82px] w-[82px] shrink-0">
                                <svg
                                    viewBox="0 0 140 140"
                                    class="h-full w-full -rotate-90"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="70"
                                        cy="70"
                                        :r="DONUT_RADIUS"
                                        fill="none"
                                        stroke="var(--line)"
                                        stroke-width="15"
                                    />
                                    <circle
                                        v-for="seg in donutSegments(group.attendance)"
                                        :key="seg.label"
                                        cx="70"
                                        cy="70"
                                        :r="DONUT_RADIUS"
                                        fill="none"
                                        :stroke="seg.color"
                                        stroke-width="15"
                                        :stroke-dasharray="`${seg.value} ${DONUT_CIRC}`"
                                        :stroke-dashoffset="seg.offset"
                                        stroke-linecap="butt"
                                    />
                                </svg>
                                <div
                                    class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center"
                                >
                                    <span class="mono text-sm leading-none font-bold text-ink">
                                        {{
                                            group.attendance.total > 0
                                                ? `${Math.round(group.attendance.hadir_percentage)}%`
                                                : '—'
                                        }}
                                    </span>
                                    <span class="mt-0.5 text-[9px] text-muted">hadir</span>
                                </div>
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5 text-muted">
                                        <span class="h-2 w-2 rounded-full bg-hadir" /> Hadir
                                    </span>
                                    <span class="mono font-bold text-ink">{{
                                        group.attendance.hadir
                                    }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5 text-muted">
                                        <span class="h-2 w-2 rounded-full bg-alfa" /> Alfa
                                    </span>
                                    <span class="mono font-bold text-ink">{{
                                        group.attendance.alfa
                                    }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5 text-muted">
                                        <span class="h-2 w-2 rounded-full bg-izin" /> Izin
                                    </span>
                                    <span class="mono font-bold text-ink">{{
                                        group.attendance.izin
                                    }}</span>
                                </div>
                            </div>
                        </button>

                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="teacher in group.teachers"
                                :key="teacher.id"
                                type="button"
                                class="chip !gap-1 !border !py-0.5 !text-[11px]"
                                :class="[
                                    teacherSessionBadge(teacher.id)
                                        ? 'chip-izin !border-izin/35'
                                        : 'chip-neutral !border-line',
                                    !readOnly
                                        ? 'cursor-pointer transition-colors hover:!border-ink/35'
                                        : 'cursor-default',
                                ]"
                                :title="
                                    readOnly
                                        ? teacher.name
                                        : `Klik untuk atur sesi KBM ${teacher.name}`
                                "
                                @click="
                                    openTeacherSessions(
                                        teacher,
                                        group.academic_group_id ?? selectedAcademicId ?? null,
                                    )
                                "
                            >
                                <CalendarClock v-if="!readOnly" class="h-3 w-3 shrink-0" />
                                <span>{{ teacher.name }}</span>
                                <span
                                    v-if="teacherSessionBadge(teacher.id)"
                                    class="mono ml-0.5 rounded bg-ink/10 px-1 text-[9px] font-bold"
                                >
                                    {{ teacherSessionBadge(teacher.id) }}
                                </span>
                            </button>
                            <span
                                v-if="!group.teachers.length && group.teacher"
                                class="chip chip-neutral !py-0.5 !text-[11px]"
                            >
                                {{ group.teacher }}
                            </span>
                            <span
                                v-if="!group.teachers.length && !group.teacher"
                                class="text-[11px] text-muted"
                            >
                                Belum ada pengajar
                            </span>
                        </div>
                    </div>
                    <div
                        class="flex items-center justify-between gap-2 border-t border-line pt-2.5"
                    >
                        <button
                            type="button"
                            class="btn btn-outline btn-sm"
                            @click="readOnly ? openAnalysis(group) : openMembers(group)"
                        >
                            <Users class="h-3.5 w-3.5" /> Santri ({{ group.students.length }})
                        </button>
                        <div v-if="!readOnly" class="flex shrink-0 gap-1">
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
                </article>
            </div>
        </section>

        <!-- Teaching group modal -->
        <Modal
            :open="tgForm.open"
            :title="tgForm.id ? 'Edit Kelompok' : 'Tambah Kelompok'"
            max-width="max-w-lg"
            @close="tgForm.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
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
                <div>
                    <label class="label" for="tg-academic">Akademik</label>
                    <select id="tg-academic" v-model="tgForm.academic_group_id" class="select">
                        <option value="">— Umum —</option>
                        <option v-for="group in academicGroups" :key="group.id" :value="group.id">
                            {{ group.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="tg-teacher-search"
                        >Pengajar / Pengurus ({{ tgForm.teacher_ids.length }} dipilih)</label
                    >
                    <input
                        id="tg-teacher-search"
                        v-model="tgForm.teacher_search"
                        type="search"
                        class="input mb-2"
                        placeholder="Cari nama pengajar / pengurus…"
                    />
                    <div class="max-h-64 space-y-2 overflow-y-auto pr-0.5">
                        <div
                            v-if="teacherAcademicGroups.length === 0"
                            class="rounded-xl border border-dashed border-line px-4 py-6 text-center text-xs text-muted"
                        >
                            Tidak ada pengajar / pengurus yang cocok.
                        </div>
                        <div
                            v-for="tGroup in teacherAcademicGroups"
                            :key="tGroup.name"
                            class="overflow-hidden rounded-xl border border-line bg-[color:var(--surface-2)]/30"
                        >
                            <button
                                type="button"
                                class="flex w-full cursor-pointer items-center justify-between gap-2 px-3 py-2.5 text-left transition-colors hover:bg-[color:var(--surface-2)]/80"
                                @click="toggleTeacherGroup(tGroup.name)"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <ChevronDown
                                        class="h-4 w-4 shrink-0 text-muted transition-transform duration-200"
                                        :class="
                                            isTeacherGroupExpanded(tGroup.name) ? 'rotate-180' : ''
                                        "
                                    />
                                    <span class="truncate text-xs font-bold text-ink">{{
                                        tGroup.name
                                    }}</span>
                                </div>
                                <span
                                    class="chip !py-0.5 !text-[10px]"
                                    :class="
                                        tGroup.selectedCount > 0 ? 'chip-accent' : 'chip-neutral'
                                    "
                                >
                                    {{ tGroup.selectedCount }}/{{ tGroup.teachers.length }}
                                </span>
                            </button>
                            <div
                                class="grid transition-[grid-template-rows] duration-200 ease-out"
                                :class="
                                    isTeacherGroupExpanded(tGroup.name)
                                        ? 'grid-rows-[1fr]'
                                        : 'grid-rows-[0fr]'
                                "
                            >
                                <div class="overflow-hidden">
                                    <div class="space-y-1 border-t border-line p-2">
                                        <label
                                            v-for="teacher in tGroup.teachers"
                                            :key="`${tGroup.name}-${teacher.id}`"
                                            class="flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs transition-colors hover:bg-[color:var(--surface-2)]"
                                        >
                                            <input
                                                type="checkbox"
                                                class="h-4 w-4 rounded accent-[var(--accent)]"
                                                :checked="tgForm.teacher_ids.includes(teacher.id)"
                                                @change="toggleGroupTeacher(teacher.id)"
                                            />
                                            <span class="flex-1 font-medium text-ink">{{
                                                teacher.name
                                            }}</span>
                                            <span class="text-[11px] text-muted">{{
                                                teacher.role_label
                                            }}</span>
                                        </label>
                                    </div>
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
                <p class="text-[11px] text-muted">
                    Terpilih {{ memberForm.selected.length }} santri. Satu santri dapat masuk ke
                    lebih dari 1 kelompok.
                </p>
                <div class="max-h-80 space-y-2 overflow-y-auto pr-0.5">
                    <div
                        v-if="dormitoryGroups.length === 0"
                        class="rounded-xl border border-dashed border-line px-4 py-6 text-center text-xs text-muted"
                    >
                        Tidak ada santri yang cocok.
                    </div>
                    <div
                        v-for="dorm in dormitoryGroups"
                        :key="dorm.name"
                        class="overflow-hidden rounded-xl border border-line bg-[color:var(--surface-2)]/30"
                    >
                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-center justify-between gap-2 px-3 py-2.5 text-left transition-colors hover:bg-[color:var(--surface-2)]/80"
                            @click="toggleDormitory(dorm.name)"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <ChevronDown
                                    class="h-4 w-4 shrink-0 text-muted transition-transform duration-200"
                                    :class="isDormitoryExpanded(dorm.name) ? 'rotate-180' : ''"
                                />
                                <span class="truncate text-xs font-bold text-ink">{{
                                    dorm.name
                                }}</span>
                            </div>
                            <span
                                class="chip !py-0.5 !text-[10px]"
                                :class="dorm.selectedCount > 0 ? 'chip-accent' : 'chip-neutral'"
                            >
                                {{ dorm.selectedCount }}/{{ dorm.students.length }}
                            </span>
                        </button>
                        <div
                            class="grid transition-[grid-template-rows] duration-200 ease-out"
                            :class="
                                isDormitoryExpanded(dorm.name)
                                    ? 'grid-rows-[1fr]'
                                    : 'grid-rows-[0fr]'
                            "
                        >
                            <div class="overflow-hidden">
                                <div class="space-y-1 border-t border-line p-2">
                                    <label
                                        v-for="student in dorm.students"
                                        :key="student.id"
                                        class="flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs transition-colors hover:bg-[color:var(--surface-2)]"
                                    >
                                        <input
                                            type="checkbox"
                                            class="h-4 w-4 rounded accent-[var(--accent)]"
                                            :checked="memberForm.selected.includes(student.id)"
                                            @change="toggleMember(student.id)"
                                        />
                                        <span class="flex-1 font-medium text-ink">{{
                                            student.name
                                        }}</span>
                                        <span class="mono text-[11px] text-muted">{{
                                            student.nis
                                        }}</span>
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

        <!-- Attendance analysis modal -->
        <Modal
            :open="analysisModal.open"
            :title="`Analisa Kehadiran — ${activeAnalysisGroup?.name ?? ''}`"
            max-width="max-w-2xl"
            @close="analysisModal.open = false"
        >
            <div v-if="activeAnalysisGroup" class="space-y-4">
                <!-- Date range filter -->
                <div
                    class="grid gap-2 rounded-xl border border-line bg-[color:var(--surface-2)]/40 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                >
                    <div>
                        <label class="label" for="analysis-start">Dari tanggal</label>
                        <input
                            id="analysis-start"
                            v-model="analysisModal.startDate"
                            type="date"
                            class="input"
                        />
                    </div>
                    <div>
                        <label class="label" for="analysis-end">Sampai tanggal</label>
                        <input
                            id="analysis-end"
                            v-model="analysisModal.endDate"
                            type="date"
                            class="input"
                        />
                    </div>
                    <button
                        type="button"
                        class="btn btn-primary h-[40px]"
                        :disabled="
                            analysisModal.loading ||
                            !analysisModal.startDate ||
                            !analysisModal.endDate ||
                            analysisModal.startDate > analysisModal.endDate
                        "
                        @click="applyAnalysisFilter"
                    >
                        <Loader2 v-if="analysisModal.loading" class="h-4 w-4 anim-spin" />
                        Terapkan
                    </button>
                </div>

                <!-- Trading-style daily comparison chart -->
                <div class="rounded-2xl border border-line bg-[color:var(--surface-2)]/40 p-3">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-ink">Grafik Kehadiran Per Hari</p>
                            <p v-if="activeDayPoint" class="mt-0.5 text-[11px] text-muted">
                                {{ activeDayPoint.label }} •
                                <span class="mono font-bold text-ink">
                                    {{ formatPercent(activeDayPoint.hadir_percentage) }}
                                </span>
                                <span
                                    v-if="activeDayPoint.idx > 0"
                                    class="mono ml-1.5 font-semibold"
                                    :class="activeDayPoint.isUp ? 'text-hadir' : 'text-alfa'"
                                >
                                    {{ activeDayPoint.isUp ? '▲' : '▼' }}
                                    {{ activeDayPoint.delta >= 0 ? '+' : ''
                                    }}{{ activeDayPoint.delta }}%
                                </span>
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5 text-[10px]">
                            <span class="chip chip-hadir !px-2 !py-0.5 !text-[10px]">
                                Hadir {{ activeAnalysisGroup.attendance.hadir }}
                            </span>
                            <span class="chip chip-alfa !px-2 !py-0.5 !text-[10px]">
                                Alfa {{ activeAnalysisGroup.attendance.alfa }}
                            </span>
                            <span class="chip chip-izin !px-2 !py-0.5 !text-[10px]">
                                Izin {{ activeAnalysisGroup.attendance.izin }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="tradingPoints.length === 0"
                        class="rounded-xl border border-dashed border-line px-4 py-10 text-center text-xs text-muted"
                    >
                        Belum ada catatan absensi pada rentang tanggal ini.
                    </div>
                    <div v-else class="space-y-3">
                        <svg
                            :viewBox="`0 0 ${CHART_W} ${CHART_H}`"
                            class="h-[160px] w-full overflow-visible"
                            role="img"
                            :aria-label="`Grafik naik turun kehadiran ${activeAnalysisGroup.name}`"
                        >
                            <defs>
                                <linearGradient id="groupTrendFill" x1="0" y1="0" x2="0" y2="1">
                                    <stop
                                        offset="0%"
                                        :stop-color="
                                            tradingOverallUp ? 'var(--hadir)' : 'var(--alfa)'
                                        "
                                        stop-opacity="0.28"
                                    />
                                    <stop
                                        offset="100%"
                                        :stop-color="
                                            tradingOverallUp ? 'var(--hadir)' : 'var(--alfa)'
                                        "
                                        stop-opacity="0"
                                    />
                                </linearGradient>
                            </defs>

                            <!-- Grid lines -->
                            <g v-for="level in [100, 50, 0]" :key="level">
                                <line
                                    :x1="CHART_PAD_X"
                                    :x2="CHART_W - CHART_PAD_X"
                                    :y1="
                                        CHART_PAD_Y +
                                        ((100 - level) / 100) * (CHART_H - CHART_PAD_Y * 2)
                                    "
                                    :y2="
                                        CHART_PAD_Y +
                                        ((100 - level) / 100) * (CHART_H - CHART_PAD_Y * 2)
                                    "
                                    stroke="var(--line)"
                                    stroke-dasharray="4 4"
                                />
                                <text
                                    x="2"
                                    :y="
                                        CHART_PAD_Y +
                                        ((100 - level) / 100) * (CHART_H - CHART_PAD_Y * 2) +
                                        3
                                    "
                                    fill="var(--muted)"
                                    font-size="9"
                                    class="mono"
                                >
                                    {{ level }}%
                                </text>
                            </g>

                            <!-- Area fill -->
                            <path :d="tradingAreaPath" fill="url(#groupTrendFill)" />

                            <!-- Line -->
                            <path
                                :d="tradingLinePath"
                                fill="none"
                                :stroke="tradingOverallUp ? 'var(--hadir)' : 'var(--alfa)'"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                            <!-- Up/down interactive points -->
                            <g
                                v-for="pt in tradingPoints"
                                :key="pt.date"
                                class="cursor-pointer"
                                @click="selectedDayIndex = pt.idx"
                            >
                                <circle
                                    :cx="pt.x"
                                    :cy="pt.y"
                                    :r="activeDayPoint?.idx === pt.idx ? 6 : 4"
                                    :fill="pt.isUp ? 'var(--hadir)' : 'var(--alfa)'"
                                    stroke="var(--surface)"
                                    stroke-width="2"
                                />
                                <title>
                                    {{ pt.label }}: {{ pt.hadir_percentage }}% (H {{ pt.hadir }}, A
                                    {{ pt.alfa }}, I {{ pt.izin }})
                                </title>
                            </g>
                        </svg>

                        <!-- Scrollable daily comparison boxes -->
                        <div class="flex gap-2 overflow-x-auto pb-1">
                            <button
                                v-for="pt in tradingPoints"
                                :key="`box-${pt.date}`"
                                type="button"
                                class="min-w-[88px] shrink-0 cursor-pointer rounded-xl border px-3 py-2 text-left transition-colors"
                                :class="
                                    activeDayPoint?.idx === pt.idx
                                        ? 'border-[color:var(--accent)] bg-[color:var(--surface)]'
                                        : 'border-line bg-[color:var(--surface)]/60 hover:border-[color:var(--ink)]/25'
                                "
                                @click="selectedDayIndex = pt.idx"
                            >
                                <p class="text-[10px] font-medium text-muted">{{ pt.label }}</p>
                                <p class="mono mt-0.5 text-sm font-bold text-ink">
                                    {{ Math.round(pt.hadir_percentage) }}%
                                </p>
                                <p
                                    class="mono mt-0.5 text-[10px] font-semibold"
                                    :class="
                                        pt.idx === 0
                                            ? 'text-muted'
                                            : pt.isUp
                                              ? 'text-hadir'
                                              : 'text-alfa'
                                    "
                                >
                                    {{
                                        pt.idx === 0
                                            ? 'Awal'
                                            : `${pt.isUp ? '▲' : '▼'} ${pt.delta >= 0 ? '+' : ''}${pt.delta}%`
                                    }}
                                </p>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Per-student breakdown -->
                <div>
                    <p class="mb-2 text-xs font-bold text-ink">
                        Kehadiran Santri ({{ analysisStudentsSorted.length }})
                    </p>
                    <div
                        v-if="analysisStudentsSorted.length === 0"
                        class="rounded-xl border border-dashed border-line px-4 py-6 text-center text-xs text-muted"
                    >
                        Belum ada santri di kelompok ini.
                    </div>
                    <div
                        v-else
                        class="max-h-64 divide-y divide-line overflow-y-auto rounded-xl border border-line"
                    >
                        <div
                            v-for="student in analysisStudentsSorted"
                            :key="student.id"
                            class="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 text-xs"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-ink">{{ student.name }}</p>
                                <p class="mono text-[10px] text-muted">{{ student.nis }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <span class="chip chip-hadir !px-2 !py-0.5 !text-[10px]"
                                    >H {{ student.attendance.hadir }}</span
                                >
                                <span class="chip chip-alfa !px-2 !py-0.5 !text-[10px]"
                                    >A {{ student.attendance.alfa }}</span
                                >
                                <span class="chip chip-izin !px-2 !py-0.5 !text-[10px]"
                                    >I {{ student.attendance.izin }}</span
                                >
                                <span class="mono w-12 text-right text-[11px] font-bold text-ink">
                                    {{
                                        student.attendance.total > 0
                                            ? `${Math.round(student.attendance.hadir_percentage)}%`
                                            : '—'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <button type="button" class="btn btn-outline" @click="analysisModal.open = false">
                    Tutup
                </button>
            </template>
        </Modal>

        <!-- Atur Sesi KBM Pengajar -->
        <Modal
            :open="sessionModal.open"
            :title="`Atur Sesi KBM — ${sessionModal.teacherName}`"
            max-width="max-w-lg"
            @close="sessionModal.open = false"
        >
            <div class="space-y-4">
                <p class="text-xs text-muted">
                    Pengaturan ini bersifat <strong>rutin mingguan</strong> untuk
                    <strong>{{ currentAcademicName }}</strong> dan berlaku terus hingga diubah
                    kembali.
                </p>

                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        class="btn !justify-center text-xs"
                        :class="sessionModal.mode === 'all' ? 'btn-primary' : 'btn-outline'"
                        @click="sessionModal.mode = 'all'"
                    >
                        Semua Sesi (Default)
                    </button>
                    <button
                        type="button"
                        class="btn !justify-center text-xs"
                        :class="sessionModal.mode === 'custom' ? 'btn-primary' : 'btn-outline'"
                        @click="sessionModal.mode = 'custom'"
                    >
                        Pilih Sesi Tertentu
                    </button>
                </div>

                <div
                    v-if="sessionModal.mode === 'all'"
                    class="rounded-[12px] border border-line bg-[color:var(--surface-2)] p-3 text-xs text-muted"
                >
                    Pengajar ini otomatis tampil dan dihitung di <strong>semua sesi KBM</strong>
                    pada akademik {{ currentAcademicName }}.
                </div>

                <div v-else class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-ink">
                            {{ sessionModal.selectedIds.length }} dari
                            {{ (academicSchedules ?? []).length }} sesi dipilih
                        </span>
                        <div class="flex gap-1.5">
                            <button
                                type="button"
                                class="btn btn-outline !h-7 !px-2.5 text-[11px]"
                                @click="
                                    sessionModal.selectedIds = (academicSchedules ?? []).map(
                                        (s) => s.id,
                                    )
                                "
                            >
                                Pilih Semua
                            </button>
                            <button
                                type="button"
                                class="btn btn-outline !h-7 !px-2.5 text-[11px]"
                                @click="sessionModal.selectedIds = []"
                            >
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="groupedAcademicSchedules.length === 0"
                        class="rounded-[12px] border border-line bg-[color:var(--surface-2)] p-4 text-center text-xs text-muted"
                    >
                        Belum ada jam KBM umum untuk akademik ini.
                    </div>

                    <div v-else class="max-h-[320px] space-y-2.5 overflow-y-auto pr-1">
                        <div
                            v-for="day in groupedAcademicSchedules"
                            :key="day.day_of_week"
                            class="rounded-[12px] border border-line bg-[color:var(--surface-2)]/60 p-3"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-bold text-ink">{{ day.day_label }}</span>
                                <button
                                    type="button"
                                    class="cursor-pointer text-[11px] font-semibold text-muted hover:text-ink"
                                    @click="toggleDaySessions(day.items)"
                                >
                                    {{
                                        day.items.every((s) =>
                                            sessionModal.selectedIds.includes(s.id),
                                        )
                                            ? 'Lepas hari ini'
                                            : 'Pilih hari ini'
                                    }}
                                </button>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <label
                                    v-for="slot in day.items"
                                    :key="slot.id"
                                    class="flex cursor-pointer items-center gap-2 rounded-[10px] border px-2.5 py-1.5 text-xs transition-colors"
                                    :class="
                                        sessionModal.selectedIds.includes(slot.id)
                                            ? 'border-accent bg-accent/10 text-ink'
                                            : 'border-line bg-surface text-muted hover:text-ink'
                                    "
                                >
                                    <input
                                        type="checkbox"
                                        class="h-3.5 w-3.5 accent-[color:var(--accent)]"
                                        :checked="sessionModal.selectedIds.includes(slot.id)"
                                        @change="toggleSessionId(slot.id)"
                                    />
                                    <span class="font-semibold">{{ slot.slot_label }}</span>
                                    <span class="mono text-[11px] opacity-80">{{ slot.time }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <p
                    v-if="sessionModal.error"
                    class="flex items-center gap-1.5 text-xs font-medium text-alfa"
                >
                    <AlertCircle class="h-3.5 w-3.5 shrink-0" /> {{ sessionModal.error }}
                </p>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="sessionModal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="sessionModal.busy"
                        @click="saveTeacherSessions"
                    >
                        <Loader2 v-if="sessionModal.busy" class="h-4 w-4 anim-spin" />
                        Simpan Sesi
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
