<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarCheck,
    CalendarDays,
    CalendarOff,
    ChevronRight,
    GraduationCap,
    Loader2,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatDate } from '@/lib/format';
import attendanceRoutes from '@/routes/admin/attendance';

interface SessionOption {
    schedule_ids: number[];
    primary_id: number;
    days_of_week?: number[];
    day_schedule_ids?: Record<number, number>;
    label: string;
    time: string;
}

interface AcademicSessionGroup {
    id: number;
    name: string;
    sessions: SessionOption[];
}

interface HolidayEntry {
    id: number;
    academic_group_id: number | null;
    academic_name: string | null;
    kbm_schedule_id: number;
    time: string | null;
    reason: string;
}

interface AcademicOption {
    id: number;
    name: string;
}

interface TeachingGroupCard {
    id: number;
    name: string;
    teacher_id: number | null;
    teacher_name: string;
    academic_group_id: number | null;
    academic_group_name: string | null;
    students_count: number;
}

interface TodayScheduleOption {
    id: number;
    label: string;
    time: string;
    is_holiday: boolean;
    holiday_reason?: string | null;
}

const props = defineProps<{
    tab?: string;
    month?: string;
    holidayAcademics?: AcademicSessionGroup[];
    holidaysByDate?: Record<string, HolidayEntry[]>;
    academics: AcademicOption[];
    selectedAcademicId?: number | null;
    teachingGroups: TeachingGroupCard[];
    todayDate?: string;
    todaySchedules?: TodayScheduleOption[];
}>();

const isHolidayTab = computed(() => props.tab === 'libur');
const selectedMonth = ref(props.month ?? new Date().toISOString().slice(0, 7));

function changeHolidayMonth() {
    router.get(
        attendanceRoutes.index.url({ query: { tab: 'libur', month: selectedMonth.value } }),
        {},
        { preserveState: true, preserveScroll: true },
    );
}

const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const calendarCells = computed(() => {
    const monthStr = props.month || selectedMonth.value;
    const match = /^(\d{4})-(\d{2})$/.exec(monthStr);
    if (!match) {
        return [];
    }
    const year = Number(match[1]);
    const month = Number(match[2]);
    const daysInMonth = new Date(year, month, 0).getDate();
    const firstWeekday = (new Date(year, month - 1, 1).getDay() + 6) % 7;

    const cells: Array<{
        key: string;
        date: string | null;
        day: number | null;
        entries: HolidayEntry[];
    }> = [];

    for (let i = 0; i < firstWeekday; i++) {
        cells.push({ key: `pad-${i}`, date: null, day: null, entries: [] });
    }
    for (let day = 1; day <= daysInMonth; day++) {
        const dateKey = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        cells.push({
            key: dateKey,
            date: dateKey,
            day,
            entries: props.holidaysByDate?.[dateKey] ?? [],
        });
    }
    return cells;
});

const calModal = reactive<{
    open: boolean;
    date: string;
    academicId: number;
    selectedScheduleIds: number[];
    reason: string;
    busy: boolean;
    error: string;
}>({
    open: false,
    date: '',
    academicId: props.holidayAcademics?.[0]?.id ?? 0,
    selectedScheduleIds: [],
    reason: '',
    busy: false,
    error: '',
});

const calCurrentAcademic = computed(
    () =>
        (props.holidayAcademics ?? []).find((a) => a.id === calModal.academicId) ??
        props.holidayAcademics?.[0] ??
        null,
);

function isoWeekday(dateStr: string): number | null {
    if (!dateStr) {
        return null;
    }
    const parsed = new Date(`${dateStr}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) {
        return null;
    }
    const day = parsed.getDay();
    return day === 0 ? 7 : day;
}

const calVisibleSessions = computed(() => {
    const sessions = calCurrentAcademic.value?.sessions ?? [];
    const iso = isoWeekday(calModal.date);
    if (!iso) {
        return sessions;
    }
    return sessions.filter((s) => !s.days_of_week || s.days_of_week.includes(iso));
});

function calSessionTargetId(session: SessionOption): number {
    const iso = isoWeekday(calModal.date);
    if (iso && session.day_schedule_ids?.[iso]) {
        return session.day_schedule_ids[iso];
    }
    return session.primary_id;
}

function syncCalModalAcademic(date: string, academicId: number) {
    calModal.academicId = academicId;
    calModal.error = '';
    const existing = (props.holidaysByDate?.[date] ?? []).filter(
        (h) => h.academic_group_id === academicId,
    );
    calModal.selectedScheduleIds = existing.map((h) => h.kbm_schedule_id);
    calModal.reason = existing[0]?.reason ?? '';
}

function openCalDateModal(date: string) {
    calModal.date = date;
    const firstId = props.holidayAcademics?.[0]?.id ?? 0;
    syncCalModalAcademic(date, firstId);
    calModal.open = true;
}

function toggleCalSession(session: SessionOption) {
    const targetId = calSessionTargetId(session);
    const matching = session.schedule_ids.filter((id) => calModal.selectedScheduleIds.includes(id));
    if (matching.length > 0 || calModal.selectedScheduleIds.includes(targetId)) {
        const removeSet = new Set([targetId, ...session.schedule_ids]);
        calModal.selectedScheduleIds = calModal.selectedScheduleIds.filter(
            (id) => !removeSet.has(id),
        );
    } else {
        calModal.selectedScheduleIds = [...calModal.selectedScheduleIds, targetId];
    }
}

function isCalSessionChecked(session: SessionOption): boolean {
    return (
        calModal.selectedScheduleIds.includes(calSessionTargetId(session)) ||
        session.schedule_ids.some((id) => calModal.selectedScheduleIds.includes(id))
    );
}

function toggleAllCalSessions() {
    const sessions = calVisibleSessions.value;
    if (sessions.every((s) => isCalSessionChecked(s))) {
        calModal.selectedScheduleIds = [];
    } else {
        calModal.selectedScheduleIds = sessions.map((s) => calSessionTargetId(s));
    }
}

function saveCalendarHoliday() {
    if (calModal.busy || !calCurrentAcademic.value) {
        return;
    }
    const isCanceling = calModal.selectedScheduleIds.length === 0;
    const hadExisting = (props.holidaysByDate?.[calModal.date] ?? []).some(
        (h) => h.academic_group_id === calCurrentAcademic.value?.id,
    );
    if (isCanceling && !hadExisting) {
        calModal.error = 'Pilih minimal 1 sesi KBM yang libur.';
        return;
    }
    if (!isCanceling && !calModal.reason.trim()) {
        calModal.error = 'Isi keterangan alasan libur.';
        return;
    }
    calModal.busy = true;
    calModal.error = '';
    router.post(
        '/admin/attendance/holidays',
        {
            holiday_date: calModal.date,
            academic_group_id: calCurrentAcademic.value.id,
            kbm_schedule_ids: calModal.selectedScheduleIds,
            reason: isCanceling ? null : calModal.reason.trim(),
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                calModal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                calModal.error = Object.values(errors)[0] ?? 'Gagal menyimpan libur KBM.';
            },
            onFinish: () => {
                calModal.busy = false;
            },
        },
    );
}

const totalHolidayDays = computed(() => Object.keys(props.holidaysByDate ?? {}).length);

const currentAcademicName = computed(
    () => props.academics.find((a) => a.id === props.selectedAcademicId)?.name ?? 'Akademik',
);

const holidayModal = reactive<{
    open: boolean;
    date: string;
    scheduleIds: number[];
    reason: string;
    busy: boolean;
    error: string;
}>({
    open: false,
    date: props.todayDate ?? new Date().toISOString().slice(0, 10),
    scheduleIds: [],
    reason: '',
    busy: false,
    error: '',
});

const availableSchedules = computed(() => props.todaySchedules ?? []);

function openHolidayModal() {
    holidayModal.error = '';
    holidayModal.date = props.todayDate ?? new Date().toISOString().slice(0, 10);
    holidayModal.scheduleIds = availableSchedules.value
        .filter((s) => s.is_holiday)
        .map((s) => s.id);
    if (holidayModal.scheduleIds.length === 0) {
        holidayModal.scheduleIds = availableSchedules.value.map((s) => s.id);
    }
    const existingReason = availableSchedules.value.find((s) => s.holiday_reason)?.holiday_reason;
    holidayModal.reason = existingReason ?? '';
    holidayModal.open = true;
}

function toggleHolidaySchedule(id: number) {
    holidayModal.scheduleIds = holidayModal.scheduleIds.includes(id)
        ? holidayModal.scheduleIds.filter((item) => item !== id)
        : [...holidayModal.scheduleIds, id];
}

function selectAllHolidaySchedules() {
    if (holidayModal.scheduleIds.length === availableSchedules.value.length) {
        holidayModal.scheduleIds = [];
    } else {
        holidayModal.scheduleIds = availableSchedules.value.map((s) => s.id);
    }
}

function saveHoliday() {
    if (holidayModal.busy) {
        return;
    }
    const isCanceling = holidayModal.scheduleIds.length === 0;
    if (isCanceling && todayHolidayCount.value === 0) {
        holidayModal.error = 'Pilih minimal 1 jam KBM yang libur.';
        return;
    }
    if (!isCanceling && !holidayModal.reason.trim()) {
        holidayModal.error = 'Isi keterangan alasan libur.';
        return;
    }
    holidayModal.busy = true;
    holidayModal.error = '';
    router.post(
        '/admin/attendance/holidays',
        {
            academic_group_id: props.selectedAcademicId ?? props.academics[0]?.id ?? null,
            holiday_date: holidayModal.date,
            kbm_schedule_ids: holidayModal.scheduleIds,
            reason: isCanceling ? null : holidayModal.reason.trim(),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                holidayModal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                holidayModal.error =
                    Object.values(errors)[0] ?? 'Gagal menyimpan keterangan libur KBM.';
            },
            onFinish: () => {
                holidayModal.busy = false;
            },
        },
    );
}

const todayHolidayCount = computed(
    () => availableSchedules.value.filter((s) => s.is_holiday).length,
);

const todayHolidayTitle = computed(() =>
    availableSchedules.value
        .filter((s) => s.is_holiday)
        .map((s) => `${s.label}${s.holiday_reason ? ` (${s.holiday_reason})` : ''}`)
        .join(' · '),
);

const holidayError = ref('');

function openTeacherAttendance() {
    const academicId = props.selectedAcademicId ?? props.academics[0]?.id;
    const query: Record<string, number> = {};
    if (academicId) {
        query.academic_group_id = academicId;
    }
    router.visit(attendanceRoutes.pengajar.url({ query }));
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');
}

function santriHref(group: TeachingGroupCard): string {
    const query: Record<string, number> = { teaching_group_id: group.id };
    if (group.academic_group_id) {
        query.academic_group_id = group.academic_group_id;
    }

    return attendanceRoutes.santri.url({ query });
}
</script>

<template>
    <AppShell
        title="Absensi"
        subtitle="Klik nama pengajar untuk mengabsen santri, atau pilih tab Absen Pengajar sesuai akademik."
    >
        <template #actions>
            <div class="flex flex-wrap items-center gap-2">
                <template v-if="isHolidayTab">
                    <span class="chip chip-neutral mono !py-1.5">
                        {{ totalHolidayDays }} hari libur
                    </span>
                    <input
                        v-model="selectedMonth"
                        type="month"
                        class="input !h-[38px] !w-auto text-xs"
                        aria-label="Pilih bulan"
                        @change="changeHolidayMonth"
                    />
                </template>
                <div class="seg" role="tablist" aria-label="Jenis absensi">
                    <button
                        type="button"
                        role="tab"
                        class="seg-btn seg-btn-active inline-flex items-center gap-1.5"
                        aria-selected="true"
                    >
                        <GraduationCap class="h-3.5 w-3.5" /> Absen Santri
                    </button>
                    <button
                        type="button"
                        role="tab"
                        class="seg-btn inline-flex items-center gap-1.5"
                        aria-selected="false"
                        @click="openTeacherAttendance"
                    >
                        <Users class="h-3.5 w-3.5" /> Absen Pengajar
                    </button>
                </div>
            </div>
        </template>

        <!-- Tab Libur (Kalender kotak-kotak seperti Supervisor) -->
        <div v-if="isHolidayTab" class="space-y-4">
            <section class="card card-pad space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="section-title flex items-center gap-2">
                        <CalendarDays class="h-4 w-4 text-muted" /> Kalender Libur Bulanan
                    </h2>
                    <span class="text-[11px] text-muted">
                        Klik tanggal untuk atur jam KBM yang libur per akademik
                    </span>
                </div>

                <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-bold text-muted">
                    <span v-for="d in WEEKDAYS" :key="d" class="py-1">{{ d }}</span>
                </div>

                <div class="grid grid-cols-7 gap-1.5">
                    <template v-for="cell in calendarCells" :key="cell.key">
                        <div v-if="!cell.date" class="aspect-square sm:aspect-[4/3]" />
                        <button
                            v-else
                            type="button"
                            class="group flex aspect-square cursor-pointer flex-col justify-between rounded-xl border p-1.5 text-left transition-all hover:border-[color:var(--ink)]/35 active:scale-95 sm:aspect-[4/3] sm:p-2.5"
                            :class="
                                cell.entries.length > 0
                                    ? 'border-izin/45 bg-izin-soft/60 text-izin-ink'
                                    : 'border-line bg-[color:var(--surface-2)]/50 text-ink hover:bg-[color:var(--surface-2)]'
                            "
                            @click="openCalDateModal(cell.date)"
                        >
                            <div class="flex items-center justify-between gap-1">
                                <span class="mono text-xs font-bold sm:text-sm">{{
                                    cell.day
                                }}</span>
                                <CalendarOff
                                    v-if="cell.entries.length > 0"
                                    class="h-3.5 w-3.5 shrink-0 opacity-80"
                                />
                            </div>
                            <div v-if="cell.entries.length > 0" class="hidden sm:block">
                                <p class="truncate text-[10px] font-semibold leading-tight">
                                    {{ cell.entries.length }} KBM libur
                                </p>
                                <p class="truncate text-[10px] opacity-80">
                                    {{ cell.entries[0]?.reason }}
                                </p>
                            </div>
                        </button>
                    </template>
                </div>
            </section>

            <!-- Popup pilih jam KBM per akademik -->
            <Modal
                :open="calModal.open"
                :title="`Libur KBM — ${calModal.date ? formatDate(calModal.date) : ''}`"
                max-width="max-w-lg"
                @close="calModal.open = false"
            >
                <div class="space-y-4">
                    <div
                        v-if="calModal.error"
                        class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                    >
                        <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ calModal.error }}
                    </div>

                    <div>
                        <label class="label">Pilih Akademik</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="ac in holidayAcademics ?? []"
                                :key="ac.id"
                                type="button"
                                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition-colors"
                                :style="
                                    calModal.academicId === ac.id
                                        ? {
                                              background: 'var(--accent)',
                                              color: 'var(--accent-ink)',
                                              borderColor: 'var(--accent)',
                                          }
                                        : undefined
                                "
                                :class="
                                    calModal.academicId === ac.id
                                        ? ''
                                        : 'border-line bg-[color:var(--surface-2)] text-muted hover:text-ink'
                                "
                                @click="syncCalModalAcademic(calModal.date, ac.id)"
                            >
                                {{ ac.name }}
                            </button>
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label class="label !mb-0">
                                Jam KBM ({{ calCurrentAcademic?.name ?? '-' }})
                            </label>
                            <button
                                v-if="calVisibleSessions.length"
                                type="button"
                                class="text-[11px] font-semibold text-ink underline-offset-2 hover:underline"
                                @click="toggleAllCalSessions"
                            >
                                {{
                                    calVisibleSessions.every((s) => isCalSessionChecked(s))
                                        ? 'Batal semua'
                                        : 'Pilih semua'
                                }}
                            </button>
                        </div>

                        <div
                            v-if="!calVisibleSessions.length"
                            class="rounded-xl border border-dashed border-line px-3 py-5 text-center text-xs text-muted"
                        >
                            Tidak ada jam KBM terjadwal untuk akademik ini pada hari tersebut.
                        </div>
                        <div v-else class="space-y-1.5">
                            <label
                                v-for="slot in calVisibleSessions"
                                :key="slot.primary_id"
                                class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2 text-xs transition-colors hover:border-[color:var(--ink)]/20"
                            >
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded accent-[var(--accent)]"
                                    :checked="isCalSessionChecked(slot)"
                                    @change="toggleCalSession(slot)"
                                />
                                <span class="font-bold text-ink">{{ slot.label }}</span>
                                <span class="mono flex-1 text-[11px] text-muted">{{
                                    slot.time
                                }}</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="admin-cal-holiday-reason"
                            >Keterangan libur karena apa</label
                        >
                        <textarea
                            id="admin-cal-holiday-reason"
                            v-model="calModal.reason"
                            rows="3"
                            maxlength="255"
                            class="textarea"
                            placeholder="Contoh: Peringatan Hari Besar / Rapat Pengurus"
                        />
                    </div>
                </div>
                <template #footer>
                    <div class="btn-pair">
                        <button
                            type="button"
                            class="btn btn-outline pair-item"
                            style="--pair-index: 0"
                            @click="calModal.open = false"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary pair-item"
                            style="--pair-index: 1"
                            :disabled="calModal.busy"
                            @click="saveCalendarHoliday"
                        >
                            <Loader2 v-if="calModal.busy" class="h-4 w-4 anim-spin" /> Simpan
                        </button>
                    </div>
                </template>
            </Modal>
        </div>

        <!-- Daftar langsung nama pengajar untuk mengabsen santri -->
        <div v-else class="space-y-4">
            <div
                v-if="teachingGroups.length"
                class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <Link
                    v-for="group in teachingGroups"
                    :key="group.id"
                    :href="santriHref(group)"
                    class="card card-pad group flex items-center gap-3.5 transition hover:-translate-y-0.5 hover:border-[color:var(--ink)]/25"
                >
                    <div
                        class="mono flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[color:var(--surface-2)] text-xs font-bold text-ink"
                    >
                        {{ initials(group.teacher_name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate font-display text-[15px] font-bold text-ink">
                                {{ group.teacher_name }}
                            </p>
                            <span
                                v-if="todayHolidayCount > 0"
                                class="chip chip-izin shrink-0 !px-2 !py-0.5 !text-[10px] font-semibold"
                                :title="todayHolidayTitle"
                            >
                                {{
                                    todayHolidayCount === availableSchedules.length
                                        ? 'KBM Libur'
                                        : `${todayHolidayCount} KBM Libur`
                                }}
                            </span>
                        </div>
                        <p class="truncate text-xs text-muted">{{ group.name }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span
                                v-if="group.academic_group_name"
                                class="chip chip-neutral !px-2 !py-0.5 !text-[10px]"
                            >
                                {{ group.academic_group_name }}
                            </span>
                            <span class="chip chip-ok mono !px-2 !py-0.5 !text-[10px]">
                                {{ group.students_count }} santri
                            </span>
                        </div>
                    </div>
                    <ChevronRight
                        class="h-4 w-4 shrink-0 text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-ink"
                    />
                </Link>
            </div>

            <div v-else class="card card-pad py-12 text-center">
                <CalendarCheck class="mx-auto h-10 w-10 text-muted opacity-60" />
                <p class="mt-2 text-sm font-semibold text-ink">Tidak ada pengajar ditemukan.</p>
                <p class="mt-0.5 text-xs text-muted">
                    Tambahkan kelompok pengajar pada menu Kelompok atau ubah filter akademik.
                </p>
            </div>
        </div>

        <!-- Modal Input Libur KBM -->
        <Modal
            :open="holidayModal.open"
            :title="`Libur KBM — ${currentAcademicName}`"
            max-width="max-w-md"
            @close="holidayModal.open = false"
        >
            <div class="space-y-3.5">
                <div
                    v-if="holidayModal.error || holidayError"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{
                        holidayModal.error || holidayError
                    }}
                </div>

                <div>
                    <label class="label" for="holiday-date">Tanggal</label>
                    <input
                        id="holiday-date"
                        v-model="holidayModal.date"
                        type="date"
                        class="input"
                    />
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label class="label !mb-0">Pilih KBM yang libur</label>
                        <button
                            v-if="availableSchedules.length > 0"
                            type="button"
                            class="text-[11px] font-semibold text-ink underline-offset-2 hover:underline"
                            @click="selectAllHolidaySchedules"
                        >
                            {{
                                holidayModal.scheduleIds.length === availableSchedules.length
                                    ? 'Batal semua'
                                    : 'Pilih semua'
                            }}
                        </button>
                    </div>
                    <div
                        v-if="availableSchedules.length === 0"
                        class="rounded-xl border border-dashed border-line px-3 py-4 text-center text-xs text-muted"
                    >
                        Belum ada jadwal KBM untuk hari ini.
                    </div>
                    <div v-else class="space-y-1.5">
                        <label
                            v-for="slot in availableSchedules"
                            :key="slot.id"
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2 text-xs transition-colors hover:border-[color:var(--ink)]/20"
                        >
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                                :checked="holidayModal.scheduleIds.includes(slot.id)"
                                @change="toggleHolidaySchedule(slot.id)"
                            />
                            <span class="font-bold text-ink">{{ slot.label }}</span>
                            <span class="mono flex-1 text-[11px] text-muted">{{ slot.time }}</span>
                            <span
                                v-if="slot.is_holiday"
                                class="chip chip-izin !px-2 !py-0.5 !text-[10px]"
                            >
                                Libur
                            </span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="label" for="holiday-reason">Keterangan libur karena apa</label>
                    <textarea
                        id="holiday-reason"
                        v-model="holidayModal.reason"
                        rows="3"
                        maxlength="255"
                        class="textarea"
                        placeholder="Contoh: Peringatan Maulid Nabi / Rapat pengurus"
                    />
                    <p class="mt-1 text-[11px] text-muted">
                        Di kalender santri akan tampil: <em>KBM libur karena …</em>
                    </p>
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="holidayModal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="holidayModal.busy || availableSchedules.length === 0"
                        @click="saveHoliday"
                    >
                        <Loader2 v-if="holidayModal.busy" class="h-4 w-4 anim-spin" />
                        Simpan Libur
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
