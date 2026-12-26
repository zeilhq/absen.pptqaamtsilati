<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    Check,
    Loader2,
    MessageSquareText,
    RotateCcw,
    UserRound,
    X,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import StatusChip from '@/components/StatusChip.vue';
import { approvalChip } from '@/lib/status';
import { formatDate, formatDateTime } from '@/lib/format';
import type { WaSummary } from '@/lib/types';
import supervisorRoutes from '@/routes/supervisor';

interface LeaveRow {
    id: number;
    teacher: string | null;
    academic_groups: string;
    date: string | null;
    time: string | null;
    reason: string | null;
    status: string;
    approval_status: string;
    approval_label: string;
    inputter: string | null;
    approver: string | null;
    approval_notes: string | null;
    created_at: string | null;
    wa: WaSummary;
}

const props = defineProps<{
    baseUrl?: string;
    requests: LeaveRow[];
    statusFilter: string;
    counts: { pending: number; approved: number; rejected: number };
}>();

const notes = reactive<Record<number, string>>({});
const errors = reactive<Record<number, string>>({});
const processingId = ref<number | null>(null);
const shakeId = ref<number | null>(null);

const tabs = computed<Array<{ value: string; label: string; count: number }>>(() => [
    { value: 'pending', label: 'Menunggu ACC', count: props.counts.pending },
    { value: 'approved', label: 'Disetujui', count: props.counts.approved },
    { value: 'rejected', label: 'Ditolak', count: props.counts.rejected },
]);

function setFilter(status: string) {
    if (status === props.statusFilter) {
        return;
    }
    router.get(window.location.pathname, { status }, { preserveScroll: true, replace: true });
}

function decide(request: LeaveRow, decision: 'approved' | 'rejected') {
    if (processingId.value !== null) {
        return;
    }
    const note = (notes[request.id] ?? '').trim();
    if (decision === 'rejected' && note.length < 3) {
        errors[request.id] = 'Catatan wajib diisi saat menolak pengajuan izin.';
        shakeId.value = null;
        window.setTimeout(() => (shakeId.value = request.id), 0);
        window.setTimeout(() => {
            if (shakeId.value === request.id) {
                shakeId.value = null;
            }
        }, 450);
        document.getElementById(`note-${request.id}`)?.focus();
        return;
    }
    errors[request.id] = '';
    processingId.value = request.id;

    router.post(
        props.baseUrl
            ? `${props.baseUrl}/${request.id}/decide`
            : supervisorRoutes.leaveRequests.decide.url(request.id),
        { decision, notes: note || null },
        {
            preserveScroll: true,
            onSuccess: () => {
                delete notes[request.id];
            },
            onError: (bag: Record<string, string>) => {
                errors[request.id] =
                    bag.notes ??
                    bag.decision ??
                    Object.values(bag)[0] ??
                    'Gagal memproses pengajuan.';
            },
            onFinish: () => {
                processingId.value = null;
            },
        },
    );
}

function revertDecision(request: LeaveRow) {
    if (processingId.value !== null) {
        return;
    }
    if (
        !window.confirm(
            `Batalkan keputusan untuk ${request.teacher ?? 'pengajar ini'} dan kembalikan ke Menunggu ACC?`,
        )
    ) {
        return;
    }
    errors[request.id] = '';
    processingId.value = request.id;

    const url = props.baseUrl
        ? `${props.baseUrl}/${request.id}/revert`
        : `/supervisor/leave-requests/${request.id}/revert`;

    router.post(
        url,
        {},
        {
            preserveScroll: true,
            onError: (bag: Record<string, string>) => {
                errors[request.id] =
                    bag.decision ?? Object.values(bag)[0] ?? 'Gagal membatalkan keputusan.';
            },
            onFinish: () => {
                processingId.value = null;
            },
        },
    );
}
</script>

<template>
    <AppShell
        title="ACC Izin Pengajar"
        subtitle="Tinjau pengajuan izin dari Akademik, lalu setujui atau tolak dengan catatan."
    >
        <template #actions>
            <div class="seg" role="tablist" aria-label="Filter status pengajuan">
                <button
                    v-for="tab in tabs"
                    :key="tab.value"
                    type="button"
                    role="tab"
                    class="seg-btn inline-flex items-center gap-1.5"
                    :class="{ 'seg-btn-active': statusFilter === tab.value }"
                    :aria-selected="statusFilter === tab.value"
                    @click="setFilter(tab.value)"
                >
                    {{ tab.label }}
                    <span
                        class="mono rounded-full bg-[color:var(--surface-2)] px-1.5 py-0.5 text-[10px] font-bold text-ink"
                        >{{ tab.count }}</span
                    >
                </button>
            </div>
        </template>

        <div
            class="mb-4 flex items-start gap-2 rounded-2xl border border-line bg-surface px-4 py-3 text-xs leading-relaxed text-muted"
        >
            <MessageSquareText class="mt-0.5 h-4 w-4 shrink-0 text-muted" />
            <p>
                Persetujuan (<strong>ACC</strong>) menghitung izin sebagai kehadiran resmi pada
                rekap. Penolakan <strong>wajib</strong> disertai catatan alasan. Keputusan dikirim
                ke Telegram Admin, dan status pengajuan diperbarui untuk Akademik.
            </p>
        </div>

        <div
            v-if="requests.length === 0"
            class="card flex flex-col items-center px-4 py-14 text-center"
        >
            <CalendarDays class="h-10 w-10 text-muted" />
            <p class="mt-2 text-sm font-semibold text-ink">Tidak ada pengajuan pada filter ini</p>
            <p class="mt-1 text-xs text-muted">
                Pengajuan izin baru dari Akademik akan muncul di sini.
            </p>
        </div>

        <div v-else v-stagger class="space-y-3">
            <article
                v-for="request in requests"
                :key="request.id"
                class="card card-pad"
                :class="{ 'anim-shake ring-2 ring-red-200': shakeId === request.id }"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display text-base font-bold text-ink">
                                {{ request.teacher ?? '-' }}
                            </h2>
                            <StatusChip status="izin" />
                            <span class="chip" :class="approvalChip(request.approval_status)">{{
                                request.approval_label
                            }}</span>
                        </div>
                        <p
                            class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted"
                        >
                            <span class="inline-flex items-center gap-1"
                                ><CalendarDays class="h-3.5 w-3.5" /> {{ formatDate(request.date)
                                }}<span v-if="request.time"> • {{ request.time }} WIB</span></span
                            >
                            <span class="inline-flex items-center gap-1"
                                ><UserRound class="h-3.5 w-3.5" />
                                {{ request.academic_groups }}</span
                            >
                        </p>
                    </div>
                    <p class="text-[11px] text-muted">
                        Diajukan {{ formatDateTime(request.created_at)
                        }}<span v-if="request.inputter"> oleh {{ request.inputter }}</span>
                    </p>
                </div>

                <div class="mt-3 rounded-xl bg-[color:var(--surface-2)] px-3.5 py-2.5">
                    <p class="text-[11px] font-bold tracking-wide text-muted uppercase">
                        Alasan izin
                    </p>
                    <p class="mt-1 text-sm leading-relaxed text-ink">{{ request.reason }}</p>
                </div>

                <template v-if="request.approval_status === 'pending'">
                    <div class="mt-3">
                        <label class="label" :for="`note-${request.id}`"
                            >Catatan Supervisor
                            <span class="normal-case text-muted">(wajib bila menolak)</span></label
                        >
                        <textarea
                            :id="`note-${request.id}`"
                            v-model="notes[request.id]"
                            rows="2"
                            class="textarea"
                            :class="{ 'field-error': !!errors[request.id] }"
                            placeholder="Contoh: Disetujui, mohon pastikan materi ditinggalkan untuk pengajar pengganti."
                            maxlength="500"
                            :disabled="processingId === request.id"
                        />
                        <p
                            v-if="errors[request.id]"
                            class="anim-rise mt-1.5 flex items-center gap-1 text-xs font-semibold text-alfa"
                        >
                            <AlertCircle class="h-3.5 w-3.5" /> {{ errors[request.id] }}
                        </p>
                    </div>

                    <div class="btn-pair mt-3 justify-end">
                        <button
                            type="button"
                            class="btn btn-danger-soft btn-motion pair-item"
                            style="--pair-index: 0"
                            :disabled="processingId !== null"
                            @click="decide(request, 'rejected')"
                        >
                            <Loader2 v-if="processingId === request.id" class="h-4 w-4 anim-spin" />
                            <X v-else class="h-4 w-4" /> Tolak
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary btn-motion pair-item"
                            style="--pair-index: 1"
                            :disabled="processingId !== null"
                            @click="decide(request, 'approved')"
                        >
                            <Loader2 v-if="processingId === request.id" class="h-4 w-4 anim-spin" />
                            <Check v-else class="h-4 w-4" /> Setujui (ACC)
                        </button>
                    </div>
                </template>

                <div
                    v-else
                    class="mt-3 flex flex-wrap items-start justify-between gap-2 border-t border-line pt-3 text-xs"
                >
                    <div class="space-y-1">
                        <p class="text-muted">
                            Diputuskan oleh
                            <strong class="text-ink">{{ request.approver ?? '-' }}</strong>
                        </p>
                        <p
                            v-if="request.approval_notes"
                            class="rounded-lg bg-[color:var(--surface-2)] px-3 py-2 leading-relaxed text-ink"
                        >
                            <span class="font-semibold">Catatan:</span> {{ request.approval_notes }}
                        </p>
                        <p
                            v-if="errors[request.id]"
                            class="anim-rise flex items-center gap-1 text-xs font-semibold text-alfa"
                        >
                            <AlertCircle class="h-3.5 w-3.5" /> {{ errors[request.id] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline btn-motion !h-8 shrink-0 !px-3 text-xs"
                        :disabled="processingId !== null"
                        @click="revertDecision(request)"
                    >
                        <Loader2 v-if="processingId === request.id" class="h-3.5 w-3.5 anim-spin" />
                        <RotateCcw v-else class="h-3.5 w-3.5" /> Batalkan
                    </button>
                </div>
            </article>
        </div>
    </AppShell>
</template>
