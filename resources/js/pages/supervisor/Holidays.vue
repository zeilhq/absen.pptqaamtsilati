<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, CalendarDays, CalendarOff, Loader2 } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatDate } from '@/lib/format';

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

const props = defineProps<{
    month: string;
    academics: AcademicSessionGroup[];
    holidaysByDate: Record<string, HolidayEntry[]>;
}>();

const selectedMonth = ref(props.month);

function changeMonth() {
    router.get(
        '/supervisor/holidays',
        { month: selectedMonth.value },
        { preserveState: true, preserveScroll: true },
    );
}

const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const calendarCells = computed(() => {
    const match = /^(\d{4})-(\d{2})$/.exec(props.month);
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
            entries: props.holidaysByDate[dateKey] ?? [],
        });
    }
    return cells;
});

const modal = reactive<{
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
    academicId: props.academics[0]?.id ?? 0,
    selectedScheduleIds: [],
    reason: '',
    busy: false,
    error: '',
});

const currentAcademic = computed(
    () => props.academics.find((a) => a.id === modal.academicId) ?? props.academics[0] ?? null,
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

const visibleSessions = computed(() => {
    const sessions = currentAcademic.value?.sessions ?? [];
    const iso = isoWeekday(modal.date);
    if (!iso) {
        return sessions;
    }
    return sessions.filter((s) => !s.days_of_week || s.days_of_week.includes(iso));
});

function sessionTargetId(session: SessionOption): number {
    const iso = isoWeekday(modal.date);
    if (iso && session.day_schedule_ids?.[iso]) {
        return session.day_schedule_ids[iso];
    }
    return session.primary_id;
}

function syncModalForAcademic(date: string, academicId: number) {
    modal.academicId = academicId;
    modal.error = '';
    const existing = (props.holidaysByDate[date] ?? []).filter(
        (h) => h.academic_group_id === academicId,
    );
    modal.selectedScheduleIds = existing.map((h) => h.kbm_schedule_id);
    modal.reason = existing[0]?.reason ?? '';
}

function openDateModal(date: string) {
    modal.date = date;
    const firstId = props.academics[0]?.id ?? 0;
    syncModalForAcademic(date, firstId);
    modal.open = true;
}

function toggleSession(session: SessionOption) {
    const targetId = sessionTargetId(session);
    const matching = session.schedule_ids.filter((id) => modal.selectedScheduleIds.includes(id));
    if (matching.length > 0 || modal.selectedScheduleIds.includes(targetId)) {
        const removeSet = new Set([targetId, ...session.schedule_ids]);
        modal.selectedScheduleIds = modal.selectedScheduleIds.filter((id) => !removeSet.has(id));
    } else {
        modal.selectedScheduleIds = [...modal.selectedScheduleIds, targetId];
    }
}

function isSessionChecked(session: SessionOption): boolean {
    return (
        modal.selectedScheduleIds.includes(sessionTargetId(session)) ||
        session.schedule_ids.some((id) => modal.selectedScheduleIds.includes(id))
    );
}

function toggleAllSessions() {
    const sessions = visibleSessions.value;
    if (sessions.every((s) => isSessionChecked(s))) {
        modal.selectedScheduleIds = [];
    } else {
        modal.selectedScheduleIds = sessions.map((s) => sessionTargetId(s));
    }
}

function saveHoliday() {
    if (modal.busy || !currentAcademic.value) {
        return;
    }
    const isCanceling = modal.selectedScheduleIds.length === 0;
    const hadExisting = (props.holidaysByDate[modal.date] ?? []).some(
        (h) => h.academic_group_id === currentAcademic.value?.id,
    );
    if (isCanceling && !hadExisting) {
        modal.error = 'Pilih minimal 1 sesi KBM yang libur.';
        return;
    }
    if (!isCanceling && !modal.reason.trim()) {
        modal.error = 'Isi keterangan alasan libur.';
        return;
    }
    modal.busy = true;
    modal.error = '';
    router.post(
        '/supervisor/holidays',
        {
            holiday_date: modal.date,
            academic_group_id: currentAcademic.value.id,
            kbm_schedule_ids: modal.selectedScheduleIds,
            reason: isCanceling ? null : modal.reason.trim(),
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                modal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                modal.error = Object.values(errors)[0] ?? 'Gagal menyimpan libur KBM.';
            },
            onFinish: () => {
                modal.busy = false;
            },
        },
    );
}

const totalHolidayDays = computed(() => Object.keys(props.holidaysByDate).length);
</script>

<template>
    <AppShell
        title="Libur KBM"
        subtitle="Klik tanggal pada kalender untuk mengatur sesi KBM yang libur per akademik."
        :show-period="false"
    >
        <template #actions>
            <div class="flex items-center gap-2">
                <span class="chip chip-neutral mono !py-1.5">
                    {{ totalHolidayDays }} hari libur
                </span>
                <input
                    v-model="selectedMonth"
                    type="month"
                    class="input !h-[38px] !w-auto text-xs"
                    aria-label="Pilih bulan"
                    @change="changeMonth"
                />
            </div>
        </template>

        <section class="card card-pad space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="section-title flex items-center gap-2">
                    <CalendarDays class="h-4 w-4 text-muted" /> Kalender Libur Bulanan
                </h2>
                <span class="text-[11px] text-muted"> Kotak bertanda = ada sesi KBM libur </span>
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
                        @click="openDateModal(cell.date)"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="mono text-xs font-bold sm:text-sm">{{ cell.day }}</span>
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
            :open="modal.open"
            :title="`Libur KBM — ${modal.date ? formatDate(modal.date) : ''}`"
            max-width="max-w-lg"
            @close="modal.open = false"
        >
            <div class="space-y-4">
                <div
                    v-if="modal.error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ modal.error }}
                </div>

                <!-- Pilih Akademik -->
                <div>
                    <label class="label">Pilih Akademik</label>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="ac in academics"
                            :key="ac.id"
                            type="button"
                            class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition-colors"
                            :style="
                                modal.academicId === ac.id
                                    ? {
                                          background: 'var(--accent)',
                                          color: 'var(--accent-ink)',
                                          borderColor: 'var(--accent)',
                                      }
                                    : undefined
                            "
                            :class="
                                modal.academicId === ac.id
                                    ? ''
                                    : 'border-line bg-[color:var(--surface-2)] text-muted hover:text-ink'
                            "
                            @click="syncModalForAcademic(modal.date, ac.id)"
                        >
                            {{ ac.name }}
                        </button>
                    </div>
                </div>

                <!-- Jam KBM milik akademik terpilih -->
                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label class="label !mb-0">
                            Jam KBM ({{ currentAcademic?.name ?? '-' }})
                        </label>
                        <button
                            v-if="visibleSessions.length"
                            type="button"
                            class="text-[11px] font-semibold text-ink underline-offset-2 hover:underline"
                            @click="toggleAllSessions"
                        >
                            {{
                                visibleSessions.every((s) => isSessionChecked(s))
                                    ? 'Batal semua'
                                    : 'Pilih semua'
                            }}
                        </button>
                    </div>

                    <div
                        v-if="!visibleSessions.length"
                        class="rounded-xl border border-dashed border-line px-3 py-5 text-center text-xs text-muted"
                    >
                        Tidak ada jam KBM terjadwal untuk akademik ini pada hari tersebut.
                    </div>
                    <div v-else class="space-y-1.5">
                        <label
                            v-for="slot in visibleSessions"
                            :key="slot.primary_id"
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2 text-xs transition-colors hover:border-[color:var(--ink)]/20"
                        >
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                                :checked="isSessionChecked(slot)"
                                @change="toggleSession(slot)"
                            />
                            <span class="font-bold text-ink">{{ slot.label }}</span>
                            <span class="mono flex-1 text-[11px] text-muted">{{ slot.time }}</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="label" for="sup-holiday-reason"
                        >Keterangan libur karena apa</label
                    >
                    <textarea
                        id="sup-holiday-reason"
                        v-model="modal.reason"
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
                        @click="modal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="modal.busy"
                        @click="saveHoliday"
                    >
                        <Loader2 v-if="modal.busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
