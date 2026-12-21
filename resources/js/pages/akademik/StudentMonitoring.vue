<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Calendar, ChevronRight, Eye, Search } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import SlidingTabs from '@/components/SlidingTabs.vue';
import StatusChip from '@/components/StatusChip.vue';
import { formatDate, formatNumber, formatPercent } from '@/lib/format';

interface HistoryRow {
    id: number;
    date: string | null;
    time: string | null;
    group: string | null;
    status: string;
    status_label: string;
    setoran: string | null;
    notes: string | null;
}

interface StudentRow {
    id: number;
    nis: string;
    name: string;
    dormitory: string | null;
    groups: string[];
    hadir: number;
    alfa: number;
    izin: number;
    total: number;
    hadir_percentage: number;
    history: HistoryRow[];
}

const props = defineProps<{
    startDate: string;
    endDate: string;
    academics: Array<{ id: number; name: string }>;
    selectedAcademicId: number | null;
    teachingGroups: Array<{ id: number; name: string; teacher: string | null }>;
    selectedGroupId: number | null;
    summary: {
        students: number;
        hadir: number;
        alfa: number;
        izin: number;
        total: number;
        hadir_percentage: number;
    };
    rows: StudentRow[];
}>();

const startInput = ref(props.startDate);
const endInput = ref(props.endDate);
const groupFilter = ref<number | ''>(props.selectedGroupId ?? '');
const searchQuery = ref('');
const detailStudent = ref<StudentRow | null>(null);

function applyFilters(academicId: number | null = props.selectedAcademicId) {
    const query: Record<string, string | number> = {
        start_date: startInput.value,
        end_date: endInput.value,
    };
    if (academicId) {
        query.academic_group_id = academicId;
    }
    if (groupFilter.value) {
        query.teaching_group_id = Number(groupFilter.value);
    }
    router.get('/akademik/student-monitoring', query, {
        preserveState: true,
        preserveScroll: true,
    });
}

const filteredRows = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) {
        return props.rows;
    }
    return props.rows.filter(
        (row) =>
            row.name.toLowerCase().includes(q) ||
            row.nis.toLowerCase().includes(q) ||
            (row.dormitory?.toLowerCase().includes(q) ?? false),
    );
});
</script>

<template>
    <AppShell
        title="Monitor Statistik Santri"
        :subtitle="`Statistik kehadiran santri (${formatDate(startDate)} – ${formatDate(endDate)})`"
    >
        <template #actions>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Calendar
                        class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-muted"
                    />
                    <input
                        v-model="startInput"
                        type="date"
                        class="input !h-[38px] !w-auto !pl-8 text-xs"
                        aria-label="Tanggal mulai"
                        @change="applyFilters()"
                    />
                </div>
                <span class="text-xs text-muted">s/d</span>
                <input
                    v-model="endInput"
                    type="date"
                    class="input !h-[38px] !w-auto text-xs"
                    aria-label="Tanggal selesai"
                    @change="applyFilters()"
                />
            </div>
        </template>

        <div class="space-y-4">
            <SlidingTabs
                v-if="academics.length > 1"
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
                @select="(k) => ((groupFilter = ''), applyFilters(k === 'all' ? null : Number(k)))"
            />

            <!-- Summary KPIs -->
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="card card-pad">
                    <p class="text-xs font-semibold text-muted">Total Santri Aktif</p>
                    <p class="font-display mt-1 text-2xl font-bold text-ink">
                        {{ formatNumber(summary.students) }}
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-xs font-semibold text-muted">Persentase Hadir</p>
                    <p class="font-display mt-1 text-2xl font-bold text-hadir-ink">
                        {{ formatPercent(summary.hadir_percentage) }}
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-xs font-semibold text-muted">Hadir / Izin</p>
                    <p class="font-display mt-1 text-2xl font-bold text-ink">
                        {{ formatNumber(summary.hadir) }}
                        <span class="text-sm font-semibold text-izin-ink">
                            / {{ formatNumber(summary.izin) }} izin
                        </span>
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-xs font-semibold text-muted">Alfa</p>
                    <p class="font-display mt-1 text-2xl font-bold text-alfa-ink">
                        {{ formatNumber(summary.alfa) }}
                    </p>
                </div>
            </div>

            <!-- Student stats table -->
            <section class="card card-pad space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="section-title flex items-center gap-2">
                            <Eye class="h-4 w-4 text-muted" /> Daftar Statistik Santri
                        </h2>
                        <p class="mt-0.5 text-xs text-muted">
                            Klik nama santri untuk melihat detail absensi & setoran pada rentang
                            tanggal terpilih.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            v-model="groupFilter"
                            class="select !h-9 !w-auto text-xs"
                            aria-label="Filter kelompok"
                            @change="applyFilters()"
                        >
                            <option value="">Semua Kelompok</option>
                            <option v-for="g in teachingGroups" :key="g.id" :value="g.id">
                                {{ g.name }} ({{ g.teacher ?? '-' }})
                            </option>
                        </select>
                        <div class="relative w-full sm:w-56">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-muted"
                            />
                            <input
                                v-model="searchQuery"
                                type="text"
                                class="input !h-9 !pl-8 text-xs"
                                placeholder="Cari nama / NIS / asrama…"
                            />
                        </div>
                    </div>
                </header>

                <div
                    v-if="filteredRows.length === 0"
                    class="rounded-xl border border-dashed border-line py-10 text-center text-xs text-muted"
                >
                    Tidak ada data santri ditemukan.
                </div>

                <div v-else class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Santri</th>
                                <th>Kelompok</th>
                                <th class="text-center">Hadir</th>
                                <th class="text-center">Alfa</th>
                                <th class="text-center">Izin</th>
                                <th class="text-right">Kehadiran</th>
                                <th />
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in filteredRows"
                                :key="row.id"
                                class="cursor-pointer transition-colors hover:bg-[color:var(--surface-2)]/50"
                                @click="detailStudent = row"
                            >
                                <td>
                                    <p class="font-semibold text-ink">{{ row.name }}</p>
                                    <p class="mono text-[11px] text-muted">
                                        {{ row.nis }}
                                        <span v-if="row.dormitory"> · {{ row.dormitory }}</span>
                                    </p>
                                </td>
                                <td class="text-xs text-muted">
                                    {{ row.groups.join(', ') || '—' }}
                                </td>
                                <td class="mono text-center text-xs font-bold text-hadir-ink">
                                    {{ row.hadir }}
                                </td>
                                <td class="mono text-center text-xs font-bold text-alfa-ink">
                                    {{ row.alfa }}
                                </td>
                                <td class="mono text-center text-xs font-bold text-izin-ink">
                                    {{ row.izin }}
                                </td>
                                <td class="mono text-right text-xs font-bold text-ink">
                                    {{ row.total > 0 ? formatPercent(row.hadir_percentage) : '—' }}
                                </td>
                                <td class="text-right">
                                    <ChevronRight class="inline h-4 w-4 text-muted" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Modal
            :open="detailStudent !== null"
            :title="`Riwayat Santri — ${detailStudent?.name ?? ''}`"
            max-width="max-w-lg"
            @close="detailStudent = null"
        >
            <div v-if="detailStudent" class="space-y-3">
                <div class="grid grid-cols-4 gap-2 text-center">
                    <div class="rounded-xl bg-[color:var(--surface-2)]/60 p-2.5">
                        <p class="text-[10px] text-muted">Hadir</p>
                        <p class="mono text-sm font-bold text-hadir-ink">
                            {{ detailStudent.hadir }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-[color:var(--surface-2)]/60 p-2.5">
                        <p class="text-[10px] text-muted">Alfa</p>
                        <p class="mono text-sm font-bold text-alfa-ink">
                            {{ detailStudent.alfa }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-[color:var(--surface-2)]/60 p-2.5">
                        <p class="text-[10px] text-muted">Izin</p>
                        <p class="mono text-sm font-bold text-izin-ink">
                            {{ detailStudent.izin }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-[color:var(--surface-2)]/60 p-2.5">
                        <p class="text-[10px] text-muted">Persen</p>
                        <p class="mono text-sm font-bold text-ink">
                            {{
                                detailStudent.total > 0
                                    ? formatPercent(detailStudent.hadir_percentage)
                                    : '—'
                            }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="detailStudent.history.length === 0"
                    class="py-8 text-center text-xs text-muted"
                >
                    Belum ada catatan absensi pada rentang tanggal ini.
                </div>
                <ul
                    v-else
                    class="max-h-72 divide-y divide-[color:var(--line)] overflow-y-auto pr-1"
                >
                    <li
                        v-for="item in detailStudent.history"
                        :key="item.id"
                        class="flex items-start justify-between gap-3 py-2.5"
                    >
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-ink">
                                {{ formatDate(item.date) }}
                                <span v-if="item.time" class="mono text-muted">
                                    · {{ item.time }} WIB
                                </span>
                                <span v-if="item.group" class="text-muted">
                                    · {{ item.group }}
                                </span>
                            </p>
                            <p v-if="item.setoran" class="mt-0.5 text-[11px] text-ink">
                                Setoran: {{ item.setoran }}
                            </p>
                            <p v-if="item.notes" class="mt-0.5 text-[11px] text-muted">
                                {{ item.notes }}
                            </p>
                        </div>
                        <StatusChip :status="item.status" />
                    </li>
                </ul>
            </div>
        </Modal>
    </AppShell>
</template>
