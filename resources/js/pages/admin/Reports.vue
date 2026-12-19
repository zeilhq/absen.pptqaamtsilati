<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Download, Eye, FileText, Filter, Loader2 } from 'lucide-vue-next';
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
    include_tests: boolean;
    include_promotions: boolean;
}

const props = defineProps<{
    reportTypes: Array<{ value: string; label: string }>;
    filters: Filters;
    options: {
        students: Option[];
        academicGroups: Array<{ id: number; name: string }>;
        teachingGroups: Option[];
        teachers: Option[];
    };
}>();

const form = reactive<Filters>({ ...props.filters });
watch(
    () => props.filters,
    (next) => {
        Object.assign(form, next);
    },
    { deep: true },
);
const previewOpen = ref(false);
const downloading = ref(false);

const needsStudent = computed(() => form.type === 'santri');
const needsAcademic = computed(() => ['kelompok', 'akademik', 'santri'].includes(form.type));
const needsGroup = computed(() => ['kelompok', 'pengajar', 'alfa'].includes(form.type));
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
    if (form.include_notes) q.include_notes = 1;
    if (form.include_tests) q.include_tests = 1;
    if (form.include_promotions) q.include_promotions = 1;
    return q;
});

const previewUrl = computed(() =>
    reportRoutes.recapPdf.url({ query: { ...query.value, preview: 1 } }),
);
const downloadUrl = computed(() => reportRoutes.recapPdf.url({ query: query.value }));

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
</script>

<template>
    <AppShell
        title="Laporan PDF"
        subtitle="Laporan rentang tanggal bebas dengan ringkasan berwarna, catatan, tes, dan riwayat kenaikan."
    >
        <div class="grid gap-4 lg:grid-cols-[340px_minmax(0,1fr)]">
            <aside class="card card-pad h-fit space-y-3">
                <h2 class="section-title flex items-center gap-2">
                    <Filter class="h-4 w-4 text-slate-400" /> Filter Laporan
                </h2>

                <div>
                    <label class="label" for="rp-type">Jenis Laporan</label>
                    <select id="rp-type" v-model="form.type" class="select">
                        <option v-for="t in reportTypes" :key="t.value" :value="t.value">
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
                <div v-if="needsAcademic">
                    <label class="label" for="rp-academic">Akademik / Marhalah</label>
                    <select id="rp-academic" v-model="form.academic_group_id" class="select">
                        <option :value="null">Semua akademik</option>
                        <option v-for="g in options.academicGroups" :key="g.id" :value="g.id">
                            {{ g.name }}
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
                    <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700">
                        <input
                            v-model="form.include_notes"
                            type="checkbox"
                            class="h-4 w-4 rounded accent-indigo-600"
                        />
                        Sertakan catatan absensi & setoran
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700">
                        <input
                            v-model="form.include_tests"
                            type="checkbox"
                            class="h-4 w-4 rounded accent-indigo-600"
                        />
                        Sertakan riwayat hasil tes
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700">
                        <input
                            v-model="form.include_promotions"
                            type="checkbox"
                            class="h-4 w-4 rounded accent-indigo-600"
                        />
                        Sertakan riwayat kenaikan tingkat
                    </label>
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
                    <p v-if="!previewOpen" class="text-[11px] text-slate-400">
                        Pratinjau laporan terlebih dahulu sebelum mengunduh.
                    </p>
                </div>
            </aside>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
                    <h2 class="section-title flex items-center gap-2">
                        <FileText class="h-4 w-4 text-slate-400" /> Pratinjau
                    </h2>
                    <span class="text-[11px] text-slate-500"
                        >{{ form.start_date }} s.d. {{ form.end_date }}</span
                    >
                </div>
                <div v-if="!previewOpen" class="flex flex-col items-center px-4 py-20 text-center">
                    <FileText class="h-10 w-10 text-slate-300" />
                    <p class="mt-2 text-sm font-semibold text-slate-600">
                        Atur filter lalu klik Pratinjau Laporan
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        PDF akan tampil di sini sebelum diunduh.
                    </p>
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
