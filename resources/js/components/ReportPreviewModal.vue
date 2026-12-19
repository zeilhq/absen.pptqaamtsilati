<script setup lang="ts">
import { computed, ref } from 'vue';
import { Download, FileText, Loader2, X } from 'lucide-vue-next';
import Modal from '@/components/Modal.vue';
import reports from '@/routes/reports';
import { useActionState } from '@/composables/useButtonPair';
import type { ReportStudent } from '@/lib/types';

const props = defineProps<{
    open: boolean;
    student: ReportStudent | null;
    period: { mode: 'monthly' | 'yearly'; month: number; year: number; label?: string };
}>();
const emit = defineEmits<{ close: [] }>();

const downloading = ref(false);
const { done, run } = useActionState(1600);

const periodQuery = computed(() => ({
    period: props.period.mode,
    month: props.period.month,
    year: props.period.year,
}));

const previewUrl = computed(() =>
    props.student ? reports.studentPdf.url(props.student.id, { query: { ...periodQuery.value, preview: 1 } }) : '',
);
const downloadUrl = computed(() =>
    props.student ? reports.studentPdf.url(props.student.id, { query: periodQuery.value }) : '',
);

function download() {
    if (!props.student) {
        return;
    }
    void run('download', () => {
        downloading.value = true;
        // Navigasi biasa agar server mengirim lampiran PDF sekaligus mencatat notifikasi Telegram.
        window.location.href = downloadUrl.value;
        window.setTimeout(() => {
            downloading.value = false;
        }, 1200);
    });
}
</script>

<template>
    <Modal
        :open="open"
        :title="student ? `Pratinjau Laporan — ${student.name}` : 'Pratinjau Laporan'"
        :subtitle="`${student?.nis ?? ''} • ${period.label ?? ''}`"
        max-width="max-w-4xl"
        @close="emit('close')"
    >
        <div v-if="student" class="space-y-3">
            <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">
                <FileText class="h-4 w-4 text-slate-400" />
                Pratinjau tidak mengirim notifikasi Telegram. Hanya tombol <strong>Unduh PDF</strong> yang mencatat ekspor ke Admin.
            </div>
            <iframe
                v-if="open"
                :src="previewUrl"
                class="h-[58vh] min-h-[320px] w-full rounded-xl border border-line bg-white"
                title="Pratinjau laporan PDF"
            />
        </div>

        <template #footer>
            <button type="button" class="btn btn-outline btn-motion pair-item" @click="emit('close')">
                <X class="h-4 w-4" /> Tutup
            </button>
            <button
                type="button"
                class="btn btn-primary btn-motion pair-item"
                :disabled="downloading || done === 'download'"
                @click="download"
            >
                <Loader2 v-if="downloading" class="h-4 w-4 anim-spin" />
                <Download v-else-if="done !== 'download'" class="h-4 w-4" />
                <span v-if="done === 'download'">Terunduh</span>
                <span v-else-if="downloading">Menyiapkan…</span>
                <span v-else>Unduh PDF</span>
            </button>
        </template>
    </Modal>
</template>
