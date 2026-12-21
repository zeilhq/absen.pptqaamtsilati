<script setup lang="ts">
import { computed, ref } from 'vue';
import { FileText, GraduationCap, Loader2, Search } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import ReportPreviewModal from '@/components/ReportPreviewModal.vue';
import { usePeriod } from '@/composables/usePeriod';
import reports from '@/routes/reports';

interface StudentRow {
    id: number;
    nis: string;
    name: string;
    status: string;
    status_label: string;
    groups: Array<{ name: string; teacher?: string | null; academic_group?: string | null }>;
}

const props = defineProps<{
    students: StudentRow[];
    scopeLabel: string;
}>();

const { period } = usePeriod();
const search = ref('');
const previewStudent = ref<StudentRow | null>(null);
const downloadingId = ref<number | null>(null);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) {
        return props.students;
    }
    return props.students.filter(
        (s) =>
            s.name.toLowerCase().includes(q) ||
            s.nis.toLowerCase().includes(q) ||
            s.groups.some((g) => g.name.toLowerCase().includes(q)),
    );
});

const periodQuery = computed(() => ({
    period: period.value.mode,
    month: period.value.month,
    year: period.value.year,
}));

function download(student: StudentRow) {
    if (downloadingId.value !== null) {
        return;
    }
    downloadingId.value = student.id;
    window.location.href = reports.studentPdf.url(student.id, { query: periodQuery.value });
    window.setTimeout(() => {
        if (downloadingId.value === student.id) {
            downloadingId.value = null;
        }
    }, 1500);
}
</script>

<template>
    <AppShell title="Laporan PDF Santri" :subtitle="`${scopeLabel} • Periode ${period.label}`">
        <template #actions>
            <div class="relative w-full sm:w-72">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted"
                />
                <input
                    v-model="search"
                    type="search"
                    class="input !pl-9"
                    placeholder="Cari nama, NIS, atau kelompok…"
                    aria-label="Cari santri"
                />
            </div>
        </template>

        <div class="card overflow-hidden">
            <div
                class="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3 text-xs text-muted sm:px-5"
            >
                <GraduationCap class="h-4 w-4 text-muted" />
                Pilih <strong>Pratinjau</strong> untuk melihat laporan, atau
                <strong>Unduh PDF</strong> untuk menyimpan berkas. Ekspor PDF per santri akan
                dicatat dan diringkas ke notifikasi Telegram Admin.
            </div>

            <div v-if="filtered.length === 0" class="px-4 py-12 text-center">
                <FileText class="mx-auto h-10 w-10 text-muted" />
                <p class="mt-2 text-sm font-semibold text-ink">Tidak ada santri ditemukan</p>
                <p class="mt-1 text-xs text-muted">Coba ubah kata kunci pencarian.</p>
            </div>

            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Santri</th>
                            <th>Kelompok</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody v-stagger>
                        <tr v-for="student in filtered" :key="student.id">
                            <td>
                                <p class="font-semibold text-ink">{{ student.name }}</p>
                                <p class="mono mt-0.5 text-xs text-muted">{{ student.nis }}</p>
                            </td>
                            <td>
                                <div v-if="student.groups.length" class="flex flex-col gap-1">
                                    <span v-for="g in student.groups" :key="g.name" class="text-xs">
                                        <span class="font-semibold text-ink">{{ g.name }}</span>
                                        <span v-if="g.academic_group" class="text-muted">
                                            • {{ g.academic_group }}</span
                                        >
                                        <span
                                            v-if="g.teacher"
                                            class="block text-[11px] text-muted"
                                            >{{ g.teacher }}</span
                                        >
                                    </span>
                                </div>
                                <span v-else class="text-xs text-muted">Belum ada kelompok</span>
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
                                <div class="btn-pair justify-end">
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm pair-item"
                                        @click="previewStudent = student"
                                    >
                                        <FileText class="h-3.5 w-3.5" /> Pratinjau
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm pair-item"
                                        :disabled="downloadingId === student.id"
                                        @click="download(student)"
                                    >
                                        <Loader2
                                            v-if="downloadingId === student.id"
                                            class="h-3.5 w-3.5 anim-spin"
                                        />
                                        <span v-else>Unduh PDF</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ReportPreviewModal
            :open="previewStudent !== null"
            :student="previewStudent"
            :period="period"
            @close="previewStudent = null"
        />
    </AppShell>
</template>
