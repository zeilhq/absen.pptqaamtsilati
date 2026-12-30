<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Download, Eye, FileText, Filter, ImageDown, Loader2 } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import { todayString } from '@/lib/format';
import reportRoutes from '@/routes/admin/reports';

interface Option {
    id: number;
    label: string;
}
interface Filters {
    type: string;
    start_date: string;
    end_date: string;
    student_id: number | null;
    academic_group_id: number | null;
    teaching_group_id: number | null;
    teacher_id: number | null;
    include_notes: boolean;
    include_absence_notes: boolean;
    include_leave_notes: boolean;
    include_tests: boolean;
    include_promotions: boolean;
}

const props = defineProps<{
    scope?: 'academic' | 'supervisor';
    endpointBase?: string;
    reportTypes: Array<{ value: string; label: string }>;
    filters: Filters;
    options: {
        students: Option[];
        academicGroups: Array<{ id: number; name: string }>;
        teachingGroups: Option[];
        teachers: Option[];
    };
}>();

const isSupervisorScope = computed(() => props.scope === 'supervisor');

const availableReportTypes = computed(() =>
    isSupervisorScope.value
        ? props.reportTypes.filter((t) => t.value === 'santri' || t.value === 'pengajar')
        : props.reportTypes,
);

const form = reactive<Filters>({ ...props.filters });
watch(
    () => props.filters,
    (next) => {
        Object.assign(form, next);
    },
    { deep: true },
);

watch(
    isSupervisorScope,
    (isSup) => {
        if (isSup && form.type !== 'santri' && form.type !== 'pengajar') {
            form.type = 'santri';
        }
    },
    { immediate: true },
);
const previewOpen = ref(false);
const downloading = ref(false);
const downloadingImage = ref(false);

const needsStudent = computed(() => !isSupervisorScope.value && form.type === 'santri');
const needsGroup = computed(
    () => !isSupervisorScope.value && ['kelompok', 'pengajar', 'alfa'].includes(form.type),
);
const isTeacherReport = computed(() => form.type === 'pengajar');
const needsTeacher = computed(() => form.type === 'pengajar');

const query = computed<Record<string, string | number>>(() => {
    const q: Record<string, string | number> = {
        type: form.type,
        start_date: form.start_date,
        end_date: form.end_date,
    };
    if (form.student_id) q.student_id = form.student_id;
    if (form.academic_group_id) q.academic_group_id = form.academic_group_id;
    if (form.teaching_group_id) q.teaching_group_id = form.teaching_group_id;
    if (form.teacher_id) q.teacher_id = form.teacher_id;
    if (isTeacherReport.value) {
        if (form.include_absence_notes) q.include_absence_notes = 1;
        if (form.include_leave_notes) q.include_leave_notes = 1;
    } else {
        if (form.include_notes) q.include_notes = 1;
        if (form.include_tests) q.include_tests = 1;
        if (form.include_promotions) q.include_promotions = 1;
    }
    return q;
});

const previewUrl = computed(() => {
    if (props.endpointBase) {
        const params = new URLSearchParams();
        for (const [k, v] of Object.entries(query.value)) {
            params.set(k, String(v));
        }
        params.set('preview', '1');
        return `${props.endpointBase}/recap-pdf?${params.toString()}`;
    }
    return reportRoutes.recapPdf.url({ query: { ...query.value, preview: 1 } });
});
const downloadUrl = computed(() => {
    if (props.endpointBase) {
        const params = new URLSearchParams();
        for (const [k, v] of Object.entries(query.value)) {
            params.set(k, String(v));
        }
        return `${props.endpointBase}/recap-pdf?${params.toString()}`;
    }
    return reportRoutes.recapPdf.url({ query: query.value });
});

watch(
    () => [
        form.type,
        form.start_date,
        form.end_date,
        form.student_id,
        form.academic_group_id,
        form.teaching_group_id,
        form.teacher_id,
        form.include_notes,
        form.include_absence_notes,
        form.include_leave_notes,
        form.include_tests,
        form.include_promotions,
    ],
    () => {
        previewOpen.value = false;
    },
);

function shiftDate(days: number): string {
    const d = new Date(`${todayString()}T00:00:00`);
    d.setDate(d.getDate() + days);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function applyPreset(preset: '7d' | '1m' | '1y') {
    const today = todayString();
    form.end_date = today;
    if (preset === '7d') {
        form.start_date = shiftDate(-6);
    } else if (preset === '1m') {
        form.start_date = shiftDate(-29);
    } else {
        form.start_date = shiftDate(-364);
    }
}

function preview() {
    if (form.start_date > form.end_date) {
        [form.start_date, form.end_date] = [form.end_date, form.start_date];
    }
    previewOpen.value = true;
}

function download() {
    if (downloading.value) {
        return;
    }
    downloading.value = true;
    window.location.href = downloadUrl.value;
    window.setTimeout(() => {
        downloading.value = false;
    }, 1800);
}

interface RecapJsonRow {
    label: string;
    sub?: string;
    hadir: number;
    alfa: number;
    izin: number;
    total: number;
    hadir_percentage: number;
}
interface RecapJson {
    meta: {
        type: string;
        type_label: string;
        range_label: string;
        generated_at: string;
    };
    summary: {
        hadir: number;
        alfa: number;
        izin: number;
        libur?: number;
        total: number;
        hadir_percentage: number;
    } | null;
    holidays?: Array<{
        date: string;
        academic: string;
        kbm_label: string;
        time?: string | null;
        reason: string;
        text: string;
    }>;
    rows: RecapJsonRow[];
}

async function downloadImage() {
    if (downloadingImage.value) {
        return;
    }
    downloadingImage.value = true;
    try {
        const params = new URLSearchParams();
        for (const [k, v] of Object.entries(query.value)) {
            params.set(k, String(v));
        }
        const dataUrlBase = props.endpointBase ?? '/admin/reports';
        const res = await fetch(`${dataUrlBase}/recap-data?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) {
            throw new Error('Gagal memuat data laporan.');
        }
        const data = (await res.json()) as RecapJson;

        const scale = 2;
        const width = 1000;
        const padX = 48;
        const rowH = 38;
        const holidayItems = (data.holidays ?? []).slice(0, 12);
        const holidayBoxH = holidayItems.length > 0 ? 44 + holidayItems.length * 22 : 0;
        const headerH = 220 + holidayBoxH;
        const footerH = 56;
        const tableRows = data.rows.slice(0, 80);
        const tableH = 44 + Math.max(tableRows.length, 1) * rowH;
        const height = headerH + tableH + footerH;

        const canvas = document.createElement('canvas');
        canvas.width = width * scale;
        canvas.height = height * scale;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return;
        }
        ctx.scale(scale, scale);

        // Background
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);

        // Header bar
        ctx.fillStyle = '#111113';
        ctx.fillRect(0, 0, width, 96);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 24px system-ui, -apple-system, sans-serif';
        ctx.fillText(data.meta.type_label, padX, 46);
        ctx.fillStyle = '#d4d4d8';
        ctx.font = '14px system-ui, -apple-system, sans-serif';
        ctx.fillText(
            `Periode: ${data.meta.range_label}   •   Dicetak: ${data.meta.generated_at}`,
            padX,
            72,
        );

        // KPI Summary cards
        const summary = data.summary ?? {
            hadir: 0,
            alfa: 0,
            izin: 0,
            total: 0,
            hadir_percentage: 0,
        };
        const cards = [
            { label: 'HADIR', value: String(summary.hadir), bg: '#ecfdf5', fg: '#047857' },
            { label: 'ALFA', value: String(summary.alfa), bg: '#fef2f2', fg: '#b91c1c' },
            { label: 'IZIN', value: String(summary.izin), bg: '#fffbeb', fg: '#b45309' },
            {
                label: 'PERSENTASE HADIR',
                value: `${summary.hadir_percentage}%`,
                bg: '#f4f4f5',
                fg: '#111113',
            },
        ];
        const cardGap = 14;
        const cardW = (width - padX * 2 - cardGap * 3) / 4;
        cards.forEach((c, idx) => {
            const x = padX + idx * (cardW + cardGap);
            const y = 118;
            ctx.fillStyle = c.bg;
            ctx.beginPath();
            ctx.roundRect(x, y, cardW, 74, 12);
            ctx.fill();
            ctx.fillStyle = c.fg;
            ctx.font = 'bold 11px system-ui, -apple-system, sans-serif';
            ctx.fillText(c.label, x + 16, y + 26);
            ctx.font = 'bold 26px system-ui, -apple-system, sans-serif';
            ctx.fillText(c.value, x + 16, y + 58);
        });

        // Holiday notes banner (if any)
        if (holidayItems.length > 0) {
            const hy = 208;
            ctx.fillStyle = '#fffbeb';
            ctx.beginPath();
            ctx.roundRect(padX, hy, width - padX * 2, holidayBoxH - 14, 10);
            ctx.fill();
            ctx.fillStyle = '#92400e';
            ctx.font = 'bold 12px system-ui, -apple-system, sans-serif';
            ctx.fillText('KETERANGAN LIBUR KBM:', padX + 16, hy + 24);
            ctx.font = '12px system-ui, -apple-system, sans-serif';
            holidayItems.forEach((h, i) => {
                const line = `${h.date} • ${h.academic} • ${h.text}`;
                ctx.fillText(
                    line.length > 96 ? `${line.slice(0, 95)}…` : line,
                    padX + 16,
                    hy + 44 + i * 22,
                );
            });
        }

        // Table header
        const tableY = headerH;
        const cols = [
            { label: 'Nama', x: padX + 12, align: 'left' as CanvasTextAlign },
            { label: 'Hadir', x: width - padX - 280, align: 'right' as CanvasTextAlign },
            { label: 'Alfa', x: width - padX - 205, align: 'right' as CanvasTextAlign },
            { label: 'Izin', x: width - padX - 135, align: 'right' as CanvasTextAlign },
            { label: 'Total', x: width - padX - 72, align: 'right' as CanvasTextAlign },
            { label: '%', x: width - padX - 12, align: 'right' as CanvasTextAlign },
        ];
        ctx.fillStyle = '#f4f4f5';
        ctx.fillRect(padX, tableY, width - padX * 2, 40);
        ctx.fillStyle = '#52525b';
        ctx.font = 'bold 12px system-ui, -apple-system, sans-serif';
        cols.forEach((col) => {
            ctx.textAlign = col.align;
            ctx.fillText(col.label, col.x, tableY + 25);
        });

        // Table rows
        ctx.textAlign = 'left';
        if (tableRows.length === 0) {
            ctx.fillStyle = '#71717a';
            ctx.font = '13px system-ui, -apple-system, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Tidak ada data pada rentang tanggal ini.', width / 2, tableY + 66);
        } else {
            tableRows.forEach((r, idx) => {
                const ry = tableY + 40 + idx * rowH;
                if (idx % 2 === 1) {
                    ctx.fillStyle = '#fafafa';
                    ctx.fillRect(padX, ry, width - padX * 2, rowH);
                }
                ctx.strokeStyle = '#e4e4e7';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(padX, ry + rowH);
                ctx.lineTo(width - padX, ry + rowH);
                ctx.stroke();

                ctx.textAlign = 'left';
                ctx.fillStyle = '#18181b';
                ctx.font = '600 13px system-ui, -apple-system, sans-serif';
                const nameText = r.label.length > 42 ? `${r.label.slice(0, 41)}…` : r.label;
                ctx.fillText(nameText, cols[0].x, ry + 24);

                ctx.font = '600 13px monospace';
                ctx.textAlign = 'right';
                ctx.fillStyle = '#047857';
                ctx.fillText(String(r.hadir), cols[1].x, ry + 24);
                ctx.fillStyle = '#b91c1c';
                ctx.fillText(String(r.alfa), cols[2].x, ry + 24);
                ctx.fillStyle = '#b45309';
                ctx.fillText(String(r.izin), cols[3].x, ry + 24);
                ctx.fillStyle = '#18181b';
                ctx.fillText(String(r.total), cols[4].x, ry + 24);
                ctx.fillText(`${r.hadir_percentage}%`, cols[5].x, ry + 24);
            });
        }

        // Footer
        ctx.textAlign = 'center';
        ctx.fillStyle = '#a1a1aa';
        ctx.font = '11px system-ui, -apple-system, sans-serif';
        ctx.fillText(
            `Absensi PPTQA • ${data.meta.type_label} (${data.meta.range_label})`,
            width / 2,
            height - 22,
        );

        const link = document.createElement('a');
        link.download = `laporan-${form.type}-${form.start_date}-${form.end_date}.png`;
        link.href = canvas.toDataURL('image/png');
        link.click();
    } catch {
        window.alert('Gagal membuat gambar laporan.');
    } finally {
        downloadingImage.value = false;
    }
}
</script>

<template>
    <AppShell
        :title="isSupervisorScope ? 'Laporan Rekap — Supervisor' : 'Laporan PDF'"
        :subtitle="
            isSupervisorScope
                ? 'Rekap menyeluruh semua pengajar & semua santri dari seluruh akademik.'
                : 'Laporan rentang tanggal bebas dengan ringkasan berwarna, catatan, tes, dan riwayat kenaikan.'
        "
    >
        <div
            v-if="isSupervisorScope"
            class="mb-4 rounded-xl border border-line bg-[color:var(--surface-2)]/60 px-4 py-2.5 text-xs text-ink"
        >
            <span class="chip chip-accent mr-2 !px-2 !py-0.5 !text-[10px] font-bold">
                SUPERVISOR
            </span>
            Menampilkan rekap lintas semua akademik (seluruh pengajar dan santri).
        </div>
        <div class="grid gap-4 lg:grid-cols-[340px_minmax(0,1fr)]">
            <aside class="card card-pad h-fit space-y-3">
                <h2 class="section-title flex items-center gap-2">
                    <Filter class="h-4 w-4 text-muted" /> Filter Laporan
                </h2>

                <div>
                    <label class="label" for="rp-type">Jenis Laporan</label>
                    <select id="rp-type" v-model="form.type" class="select">
                        <option v-for="t in availableReportTypes" :key="t.value" :value="t.value">
                            {{ t.label }}
                        </option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="label" for="rp-start">Tanggal Mulai</label>
                        <input
                            id="rp-start"
                            v-model="form.start_date"
                            type="date"
                            class="input text-xs"
                        />
                    </div>
                    <div>
                        <label class="label" for="rp-end">Tanggal Selesai</label>
                        <input
                            id="rp-end"
                            v-model="form.end_date"
                            type="date"
                            class="input text-xs"
                        />
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" class="btn btn-outline btn-sm" @click="applyPreset('7d')">
                        7 Hari
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" @click="applyPreset('1m')">
                        1 Bulan
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" @click="applyPreset('1y')">
                        1 Tahun
                    </button>
                </div>

                <div v-if="needsStudent">
                    <label class="label" for="rp-student">Santri</label>
                    <select id="rp-student" v-model="form.student_id" class="select">
                        <option :value="null">Semua santri</option>
                        <option v-for="s in options.students" :key="s.id" :value="s.id">
                            {{ s.label }}
                        </option>
                    </select>
                </div>
                <div v-if="needsGroup">
                    <label class="label" for="rp-group">Kelompok Pengajar</label>
                    <select id="rp-group" v-model="form.teaching_group_id" class="select">
                        <option :value="null">Semua kelompok</option>
                        <option v-for="g in options.teachingGroups" :key="g.id" :value="g.id">
                            {{ g.label }}
                        </option>
                    </select>
                </div>
                <div v-if="needsTeacher">
                    <label class="label" for="rp-teacher">Pengajar</label>
                    <select id="rp-teacher" v-model="form.teacher_id" class="select">
                        <option :value="null">Semua pengajar</option>
                        <option v-for="t in options.teachers" :key="t.id" :value="t.id">
                            {{ t.label }}
                        </option>
                    </select>
                </div>

                <div class="space-y-1.5 border-t border-line pt-3">
                    <template v-if="isTeacherReport">
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-ink">
                            <input
                                v-model="form.include_absence_notes"
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                            />
                            Sertakan keterangan absen
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-ink">
                            <input
                                v-model="form.include_leave_notes"
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                            />
                            Sertakan keterangan izin
                        </label>
                    </template>
                    <template v-else>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-ink">
                            <input
                                v-model="form.include_notes"
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                            />
                            Sertakan catatan absensi & setoran
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-ink">
                            <input
                                v-model="form.include_tests"
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                            />
                            Sertakan riwayat hasil tes
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-ink">
                            <input
                                v-model="form.include_promotions"
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                            />
                            Sertakan riwayat kenaikan tingkat
                        </label>
                    </template>
                </div>

                <div class="flex flex-col gap-2 border-t border-line pt-3">
                    <button type="button" class="btn btn-outline btn-motion" @click="preview">
                        <Eye class="h-4 w-4" /> Pratinjau Laporan
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary btn-motion"
                        :disabled="!previewOpen || downloading"
                        @click="download"
                    >
                        <Loader2 v-if="downloading" class="h-4 w-4 anim-spin" />
                        <Download v-else class="h-4 w-4" /> Unduh PDF
                    </button>
                    <button
                        type="button"
                        class="btn btn-outline btn-motion"
                        :disabled="downloadingImage"
                        @click="downloadImage"
                    >
                        <Loader2 v-if="downloadingImage" class="h-4 w-4 anim-spin" />
                        <ImageDown v-else class="h-4 w-4" /> Unduh Foto (PNG)
                    </button>
                    <p v-if="!previewOpen" class="text-[11px] text-muted">
                        Pratinjau laporan terlebih dahulu sebelum mengunduh PDF.
                    </p>
                </div>
            </aside>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
                    <h2 class="section-title flex items-center gap-2">
                        <FileText class="h-4 w-4 text-muted" /> Pratinjau
                    </h2>
                    <span class="text-[11px] text-muted"
                        >{{ form.start_date }} s.d. {{ form.end_date }}</span
                    >
                </div>
                <div v-if="!previewOpen" class="flex flex-col items-center px-4 py-20 text-center">
                    <FileText class="h-10 w-10 text-muted opacity-50" />
                    <p class="mt-2 text-sm font-semibold text-ink">
                        Atur filter lalu klik Pratinjau Laporan
                    </p>
                    <p class="mt-1 text-xs text-muted">PDF akan tampil di sini sebelum diunduh.</p>
                </div>
                <iframe
                    v-else
                    :key="previewUrl"
                    :src="previewUrl"
                    class="h-[75vh] min-h-[420px] w-full bg-white"
                    title="Pratinjau laporan PDF"
                />
            </section>
        </div>
    </AppShell>
</template>
