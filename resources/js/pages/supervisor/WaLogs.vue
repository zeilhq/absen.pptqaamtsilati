<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    Info,
    Loader2,
    MessageCircle,
    Phone,
    RefreshCw,
    Search,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Pagination from '@/components/Pagination.vue';
import { formatDateTime } from '@/lib/format';
import { logChip } from '@/lib/status';
import type { PageLink } from '@/lib/types';
import waLogsRoutes from '@/routes/supervisor/wa-logs';

interface LogRow {
    id: number;
    event_type: string;
    event_label: string;
    recipient: string | null;
    recipient_phone: string | null;
    message: string;
    status: string;
    status_label: string;
    attempts: number;
    error_message: string | null;
    created_at: string | null;
    sent_at: string | null;
}

const props = defineProps<{
    logs: {
        data: LogRow[];
        links: PageLink[];
        from?: number | null;
        to?: number | null;
        total?: number | null;
    };
    statusFilter: string | null;
    eventFilter: string | null;
    eventOptions: Array<{ value: string; label: string }>;
    waEnabled: boolean;
    supervisorsWithWa: number;
}>();

const retryingId = ref<number | null>(null);

const statusOptions = [
    { value: '', label: 'Semua status' },
    { value: 'pending', label: 'Antrean' },
    { value: 'sent', label: 'Terkirim' },
    { value: 'failed', label: 'Gagal' },
];

function applyFilter(patch: { status?: string; event?: string }) {
    const query: Record<string, string> = {};
    const status = patch.status ?? props.statusFilter ?? '';
    const event = patch.event ?? props.eventFilter ?? '';
    if (status) {
        query.status = status;
    }
    if (event) {
        query.event = event;
    }
    router.get(window.location.pathname, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function retry(log: LogRow) {
    if (retryingId.value !== null) {
        return;
    }
    retryingId.value = log.id;
    router.post(
        waLogsRoutes.retry.url(log.id),
        {},
        { preserveScroll: true, onFinish: () => (retryingId.value = null) },
    );
}
</script>

<template>
    <AppShell
        title="Log WhatsApp"
        subtitle="Riwayat notifikasi WhatsApp ke Supervisor — status Terkirim, Antrean, atau Gagal."
    >
        <template #actions>
            <span class="chip" :class="waEnabled ? 'chip-ok' : 'chip-neutral'">
                <MessageCircle class="h-3.5 w-3.5" /> {{ waEnabled ? 'WA Aktif' : 'WA Nonaktif' }}
            </span>
            <span class="chip chip-accent"
                ><Phone class="h-3.5 w-3.5" /> {{ supervisorsWithWa }} supervisor bernomor WA</span
            >
        </template>

        <div
            v-if="!waEnabled"
            class="mb-4 flex items-start gap-2 rounded-2xl border border-izin/30 bg-izin-soft px-4 py-3 text-xs leading-relaxed text-izin-ink"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                <span class="mono">WHATSAPP_ENABLED</span> masih nonaktif. Notifikasi baru tetap
                tercatat sebagai log, namun pengiriman nyata tidak dilakukan sampai kredensial
                WhatsApp Cloud API diatur di <span class="mono">.env</span>.
            </p>
        </div>

        <div
            v-if="supervisorsWithWa === 0"
            class="mb-4 flex items-start gap-2 rounded-2xl border border-izin/30 bg-izin-soft px-4 py-3 text-xs leading-relaxed text-izin-ink"
        >
            <Info class="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                Belum ada Supervisor aktif dengan nomor WhatsApp. Minta Admin mengisi nomor WA di
                menu <strong>Data Pengajar &amp; Santri</strong>.
            </p>
        </div>

        <div class="mb-3 flex flex-wrap items-center gap-2">
            <select
                class="select !w-auto"
                :value="statusFilter ?? ''"
                aria-label="Filter status pengiriman"
                @change="applyFilter({ status: ($event.target as HTMLSelectElement).value })"
            >
                <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>
            <select
                class="select !w-auto sm:max-w-xs"
                :value="eventFilter ?? ''"
                aria-label="Filter jenis kejadian"
                @change="applyFilter({ event: ($event.target as HTMLSelectElement).value })"
            >
                <option value="">Semua kejadian</option>
                <option v-for="opt in eventOptions" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>
            <button
                type="button"
                class="btn btn-outline btn-sm btn-motion"
                @click="applyFilter({ status: statusFilter ?? '', event: eventFilter ?? '' })"
            >
                <RefreshCw class="h-3.5 w-3.5" /> Muat ulang
            </button>
            <span class="ml-auto text-xs text-muted">
                <Search class="mr-1 inline h-3.5 w-3.5" />
                {{ logs.total ?? logs.data.length }} notifikasi
            </span>
        </div>

        <div class="card overflow-hidden">
            <div
                v-if="logs.data.length === 0"
                class="flex flex-col items-center px-4 py-14 text-center"
            >
                <MessageCircle class="h-10 w-10 text-muted" />
                <p class="mt-2 text-sm font-semibold text-ink">Belum ada log notifikasi WhatsApp</p>
                <p class="mt-1 text-xs text-muted">
                    Notifikasi muncul saat Akademik menginput izin pengajar, santri alfa, atau sesi
                    KBM belum diabsen.
                </p>
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Kejadian</th>
                            <th>Penerima</th>
                            <th>Pesan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody v-stagger>
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="whitespace-nowrap text-xs text-ink">
                                <span class="block">{{ formatDateTime(log.created_at) }}</span>
                                <span v-if="log.sent_at" class="block text-[11px] text-muted"
                                    >Terkirim {{ formatDateTime(log.sent_at) }}</span
                                >
                            </td>
                            <td class="text-xs font-semibold text-ink">{{ log.event_label }}</td>
                            <td class="text-xs">
                                <span class="block font-medium text-ink">{{
                                    log.recipient ?? '—'
                                }}</span>
                                <span
                                    v-if="log.recipient_phone"
                                    class="mono block text-[11px] text-muted"
                                    >{{ log.recipient_phone }}</span
                                >
                            </td>
                            <td class="max-w-[320px]">
                                <p
                                    class="line-clamp-3 text-xs leading-relaxed whitespace-pre-line text-ink"
                                    :title="log.message"
                                >
                                    {{ log.message }}
                                </p>
                                <p
                                    v-if="log.error_message"
                                    class="mt-1 text-[11px] font-medium text-alfa"
                                >
                                    {{ log.error_message }}
                                    <span class="font-normal text-muted"
                                        >({{ log.attempts }}× percobaan)</span
                                    >
                                </p>
                            </td>
                            <td>
                                <span class="chip" :class="logChip(log.status)">{{
                                    log.status_label
                                }}</span>
                            </td>
                            <td class="text-right">
                                <button
                                    v-if="log.status === 'failed'"
                                    type="button"
                                    class="btn btn-outline btn-sm btn-motion"
                                    :disabled="retryingId !== null"
                                    @click="retry(log)"
                                >
                                    <Loader2
                                        v-if="retryingId === log.id"
                                        class="h-3.5 w-3.5 anim-spin"
                                    />
                                    <RefreshCw v-else class="h-3.5 w-3.5" /> Kirim Ulang
                                </button>
                                <span v-else class="text-xs text-muted">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 pb-3">
                <Pagination
                    :links="logs.links"
                    :from="logs.from"
                    :to="logs.to"
                    :total="logs.total"
                />
            </div>
        </div>
    </AppShell>
</template>
