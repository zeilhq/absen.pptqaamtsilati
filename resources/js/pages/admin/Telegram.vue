<script setup lang="ts">
import { onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    Bell,
    CheckCircle2,
    Clock,
    Info,
    Loader2,
    LogOut,
    MessageCircle,
    QrCode,
    RefreshCw,
    Save,
    Send,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Pagination from '@/components/Pagination.vue';
import { formatDateTime } from '@/lib/format';
import { logChip } from '@/lib/status';
import telegramRoutes from '@/routes/admin/telegram';

interface LogRow {
    id: number;
    event_type: string;
    event_label: string;
    delivery_mode: string;
    delivery_label: string;
    chat_id: string;
    message: string;
    status: string;
    status_label: string;
    attempts: number;
    error_message: string | null;
    created_at: string | null;
    sent_at: string | null;
    digest_log_id: number | null;
}

const props = defineProps<{
    settings: {
        enabled: boolean;
        delivery_mode: string;
        digest_frequency: string;
        digest_time: string;
        chat_id: string | null;
        events: Record<string, boolean>;
        updated_at: string | null;
    };
    eventOptions: Array<{ value: string; label: string }>;
    deliveryModes: Array<{ value: string; label: string }>;
    logs: {
        data: LogRow[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        from?: number | null;
        to?: number | null;
        total?: number | null;
    };
    statusFilter: string | null;
    botConfigured: boolean;
    envChatId: string;
    enabledByEnv: boolean;
    whatsapp: {
        enabled: boolean;
        base_url: string;
        token_configured: boolean;
        sender: string;
        timeout: number;
        tries: number;
        unrecorded_enabled: boolean;
        unrecorded_grace: number;
    };
}>();

const tab = ref<'settings' | 'whatsapp' | 'logs'>('settings');
const testing = ref(false);
const retryingId = ref<number | null>(null);

const form = useForm({
    enabled: props.settings.enabled,
    delivery_mode: props.settings.delivery_mode,
    digest_frequency: props.settings.digest_frequency,
    digest_time: props.settings.digest_time.slice(0, 5),
    chat_id: props.settings.chat_id ?? '',
    events: { ...props.settings.events },
});

function saveSettings() {
    form.put(telegramRoutes.update.url(), { preserveScroll: true });
}

function sendTest() {
    if (testing.value) {
        return;
    }
    testing.value = true;
    router.post(
        telegramRoutes.test.url(),
        {},
        { preserveScroll: true, onFinish: () => (testing.value = false) },
    );
}

function applyStatusFilter(status: string) {
    const query: Record<string, string> = {};
    if (status) {
        query.status = status;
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
        telegramRoutes.retry.url(log.id),
        {},
        { preserveScroll: true, onFinish: () => (retryingId.value = null) },
    );
}

const statusOptions = [
    { value: '', label: 'Semua status' },
    { value: 'pending', label: 'Antrean' },
    { value: 'sent', label: 'Terkirim' },
    { value: 'failed', label: 'Gagal' },
    { value: 'batched', label: 'Dibatch (digest)' },
];

/* WhatsApp Web (whatsapp-web.js QR gateway) */
const waGateway = reactive<{
    status: string;
    connected: boolean;
    qr: string | null;
    user: { id: string | null; number: string | null; pushname: string | null } | null;
    loading: boolean;
    phone: string;
    message: string;
    sending: boolean;
    feedback: string;
    feedbackType: 'ok' | 'error' | '';
}>({
    status: 'offline',
    connected: false,
    qr: null,
    user: null,
    loading: false,
    phone: '',
    message: 'Assalamu’alaikum, ini pesan tes dari Absensi PPTQA.',
    sending: false,
    feedback: '',
    feedbackType: '',
});

let waPollTimer: number | null = null;

function stopWaPoll() {
    if (waPollTimer !== null) {
        window.clearInterval(waPollTimer);
        waPollTimer = null;
    }
}

async function fetchWaQr(silent = false) {
    if (!silent) {
        waGateway.loading = true;
    }
    try {
        const res = await fetch('/admin/wa-gateway/qr', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) {
            waGateway.status = 'offline';
            waGateway.connected = false;
            waGateway.qr = null;
            return;
        }
        const data = (await res.json()) as {
            connected?: boolean;
            status?: string;
            qr?: string | null;
            user?: { id: string | null; number: string | null; pushname: string | null } | null;
        };
        waGateway.connected = Boolean(data.connected);
        waGateway.status = data.status ?? 'offline';
        waGateway.qr = data.qr ?? null;
        waGateway.user = data.user ?? null;
    } catch {
        waGateway.status = 'offline';
        waGateway.connected = false;
        waGateway.qr = null;
    } finally {
        if (!silent) {
            waGateway.loading = false;
        }
    }
}

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

async function sendWaTest() {
    if (waGateway.sending || !waGateway.phone.trim() || !waGateway.message.trim()) {
        return;
    }
    waGateway.sending = true;
    waGateway.feedback = '';
    waGateway.feedbackType = '';
    try {
        const res = await fetch('/admin/wa-gateway/send', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                phone: waGateway.phone.trim(),
                message: waGateway.message.trim(),
            }),
        });
        const data = (await res.json()) as { ok?: boolean; error?: string };
        if (res.ok && data.ok) {
            waGateway.feedback = 'Pesan WhatsApp berhasil dikirim!';
            waGateway.feedbackType = 'ok';
        } else {
            waGateway.feedback = data.error ?? 'Gagal mengirim pesan WhatsApp.';
            waGateway.feedbackType = 'error';
        }
    } catch {
        waGateway.feedback = 'Tidak dapat menghubungi server.';
        waGateway.feedbackType = 'error';
    } finally {
        waGateway.sending = false;
    }
}

async function logoutWaGateway() {
    if (!window.confirm('Putuskan koneksi WhatsApp Web saat ini?')) {
        return;
    }
    waGateway.loading = true;
    try {
        await fetch('/admin/wa-gateway/logout', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            credentials: 'same-origin',
        });
        await fetchWaQr(true);
    } finally {
        waGateway.loading = false;
    }
}

watch(
    tab,
    (next) => {
        stopWaPoll();
        if (next === 'whatsapp') {
            fetchWaQr();
            waPollTimer = window.setInterval(() => {
                if (!waGateway.connected) {
                    fetchWaQr(true);
                }
            }, 5000);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    stopWaPoll();
});
</script>

<template>
    <AppShell
        title="Notifikasi Telegram"
        subtitle="Notifikasi khusus Admin: pengaturan pengiriman dan riwayat pengiriman."
    >
        <template #actions>
            <div class="seg" role="tablist" aria-label="Tab notifikasi Telegram">
                <button
                    type="button"
                    role="tab"
                    class="seg-btn inline-flex items-center gap-1.5"
                    :class="{ 'seg-btn-active': tab === 'settings' }"
                    @click="tab = 'settings'"
                >
                    <Bell class="h-3.5 w-3.5" /> Telegram
                </button>
                <button
                    type="button"
                    role="tab"
                    class="seg-btn inline-flex items-center gap-1.5"
                    :class="{ 'seg-btn-active': tab === 'whatsapp' }"
                    @click="tab = 'whatsapp'"
                >
                    <MessageCircle class="h-3.5 w-3.5" /> WA API
                </button>
                <button
                    type="button"
                    role="tab"
                    class="seg-btn inline-flex items-center gap-1.5"
                    :class="{ 'seg-btn-active': tab === 'logs' }"
                    @click="tab = 'logs'"
                >
                    <Clock class="h-3.5 w-3.5" /> Log Notifikasi
                </button>
            </div>
        </template>

        <!-- WA API tab -->
        <div v-if="tab === 'whatsapp'" class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_340px]">
            <section class="card card-pad space-y-5">
                <!-- WhatsApp Web QR Gateway -->
                <div
                    class="space-y-4 rounded-2xl border border-line bg-[color:var(--surface-2)]/40 p-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="section-title flex items-center gap-2">
                                <QrCode class="h-4 w-4 text-hadir" /> Koneksi WhatsApp Web (QR)
                            </h2>
                            <p class="mt-0.5 text-xs text-muted">
                                Scan QR menggunakan WhatsApp di HP (Perangkat Tautan) untuk mengirim
                                pesan langsung.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                class="chip !px-2.5 !py-0.5 !text-[11px]"
                                :class="
                                    waGateway.connected
                                        ? 'chip-ok'
                                        : waGateway.status === 'qr'
                                          ? 'chip-warn'
                                          : 'chip-danger'
                                "
                            >
                                {{
                                    waGateway.connected
                                        ? 'Terhubung'
                                        : waGateway.status === 'qr'
                                          ? 'Menunggu Scan QR'
                                          : waGateway.status === 'starting'
                                            ? 'Memulai…'
                                            : 'Gateway Offline'
                                }}
                            </span>
                            <button
                                type="button"
                                class="btn btn-outline btn-sm"
                                :disabled="waGateway.loading"
                                @click="fetchWaQr()"
                            >
                                <Loader2 v-if="waGateway.loading" class="h-3.5 w-3.5 anim-spin" />
                                <RefreshCw v-else class="h-3.5 w-3.5" /> Refresh
                            </button>
                        </div>
                    </div>

                    <!-- Connected state -->
                    <div
                        v-if="waGateway.connected"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-hadir/30 bg-hadir-soft/60 px-4 py-3 text-xs"
                    >
                        <div>
                            <p class="font-bold text-hadir-ink">
                                WhatsApp terhubung
                                <span v-if="waGateway.user?.pushname">
                                    — {{ waGateway.user.pushname }}
                                </span>
                            </p>
                            <p
                                v-if="waGateway.user?.number"
                                class="mono text-[11px] text-hadir-ink/80"
                            >
                                +{{ waGateway.user.number }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="btn btn-danger-soft btn-sm"
                            :disabled="waGateway.loading"
                            @click="logoutWaGateway"
                        >
                            <LogOut class="h-3.5 w-3.5" /> Putuskan
                        </button>
                    </div>

                    <!-- QR Code ready -->
                    <div
                        v-else-if="waGateway.qr"
                        class="flex flex-col items-center gap-3 rounded-xl border border-line bg-[color:var(--surface)] p-5 text-center"
                    >
                        <div class="rounded-xl bg-white p-2.5">
                            <img
                                :src="waGateway.qr"
                                alt="QR Code WhatsApp Web"
                                class="h-56 w-56 object-contain"
                            />
                        </div>
                        <p class="text-xs text-muted">
                            Buka WhatsApp di HP → <strong>Perangkat Tautan</strong> →
                            <strong>Tautkan Perangkat</strong> → scan QR di atas.
                        </p>
                    </div>

                    <!-- Gateway offline instructions -->
                    <div
                        v-else
                        class="rounded-xl border border-dashed border-line bg-[color:var(--surface)] p-4 text-xs text-muted"
                    >
                        <p class="font-semibold text-ink">
                            Gateway WA lokal belum berjalan di <code>http://127.0.0.1:3001</code>.
                        </p>
                        <p class="mt-1">
                            Jalankan perintah berikut sekali di terminal proyek Anda:
                        </p>
                        <pre
                            class="mono mt-2 overflow-x-auto rounded-lg bg-[color:var(--surface-2)] p-2.5 text-[11px] text-ink"
                        >
cd wa-gateway
npm install
npm start</pre>
                    </div>

                    <!-- Quick test send -->
                    <div class="space-y-2.5 border-t border-line pt-3">
                        <p class="text-xs font-bold text-ink">Kirim Pesan Tes WhatsApp</p>
                        <div
                            v-if="waGateway.feedback"
                            class="rounded-xl px-3 py-2 text-xs font-medium"
                            :class="
                                waGateway.feedbackType === 'ok'
                                    ? 'border border-hadir/30 bg-hadir-soft text-hadir-ink'
                                    : 'border border-alfa/30 bg-alfa-soft text-alfa-ink'
                            "
                        >
                            {{ waGateway.feedback }}
                        </div>
                        <div class="grid gap-2 sm:grid-cols-[200px_1fr]">
                            <input
                                v-model="waGateway.phone"
                                type="tel"
                                class="input !h-9 text-xs"
                                placeholder="081234567890"
                            />
                            <div class="flex gap-2">
                                <input
                                    v-model="waGateway.message"
                                    type="text"
                                    class="input !h-9 flex-1 text-xs"
                                    placeholder="Tulis pesan tes…"
                                />
                                <button
                                    type="button"
                                    class="btn btn-primary !h-9 shrink-0 px-3 text-xs"
                                    :disabled="
                                        waGateway.sending ||
                                        !waGateway.connected ||
                                        !waGateway.phone.trim()
                                    "
                                    @click="sendWaTest"
                                >
                                    <Loader2
                                        v-if="waGateway.sending"
                                        class="h-3.5 w-3.5 anim-spin"
                                    />
                                    <Send v-else class="h-3.5 w-3.5" /> Kirim
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <MessageCircle class="h-4 w-4 text-hadir" /> Konfigurasi WhatsApp API
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Status dan parameter koneksi WA API yang aktif dari file konfigurasi
                        <code>.env</code>.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)] px-4 py-3"
                    >
                        <p class="kv-label">Status WA API</p>
                        <div class="mt-1.5 flex items-center gap-2">
                            <span
                                class="chip"
                                :class="whatsapp.enabled ? 'chip-ok' : 'chip-danger'"
                            >
                                {{ whatsapp.enabled ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <span class="mono text-xs text-muted">WA_ENABLED</span>
                        </div>
                    </div>

                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)] px-4 py-3"
                    >
                        <p class="kv-label">Token API</p>
                        <div class="mt-1.5 flex items-center gap-2">
                            <span
                                class="chip"
                                :class="whatsapp.token_configured ? 'chip-ok' : 'chip-warn'"
                            >
                                {{ whatsapp.token_configured ? 'Terpasang' : 'Belum diatur' }}
                            </span>
                            <span class="mono text-xs text-muted">WA_API_TOKEN</span>
                        </div>
                    </div>

                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)] px-4 py-3 sm:col-span-2"
                    >
                        <p class="kv-label">Base URL (<code>WA_API_URL</code>)</p>
                        <p class="mono mt-1 break-all text-sm font-semibold text-ink">
                            {{ whatsapp.base_url || '-' }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)] px-4 py-3"
                    >
                        <p class="kv-label">
                            Sender / Phone Number ID (<code>WA_PHONE_NUMBER_ID</code>)
                        </p>
                        <p class="mono mt-1 text-sm font-semibold text-ink">
                            {{ whatsapp.sender || '-' }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)] px-4 py-3"
                    >
                        <p class="kv-label">Timeout & Retry</p>
                        <p class="mono mt-1 text-sm font-semibold text-ink">
                            {{ whatsapp.timeout }} detik • {{ whatsapp.tries }}× percobaan
                        </p>
                    </div>

                    <div
                        class="rounded-xl border border-line bg-[color:var(--surface-2)] px-4 py-3 sm:col-span-2"
                    >
                        <p class="kv-label">Notifikasi KBM Belum Tercatat</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <span
                                class="chip"
                                :class="whatsapp.unrecorded_enabled ? 'chip-ok' : 'chip-neutral'"
                            >
                                {{ whatsapp.unrecorded_enabled ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <span class="text-xs text-muted"
                                >Tenggang waktu:
                                <strong class="mono text-ink"
                                    >{{ whatsapp.unrecorded_grace }} menit</strong
                                ></span
                            >
                        </div>
                    </div>
                </div>
            </section>

            <aside class="card card-pad space-y-3 text-xs leading-relaxed text-muted">
                <h3 class="section-title flex items-center gap-2 text-ink">
                    <Info class="h-4 w-4 text-izin" /> Cara Mengubah Pengaturan
                </h3>
                <p>
                    Untuk alasan keamanan, token dan kredensial WhatsApp API disimpan di file
                    <code>.env</code> server:
                </p>
                <ul
                    class="mono space-y-1 rounded-xl border border-line bg-[color:var(--surface-2)] p-3 text-[11px] text-ink"
                >
                    <li>WA_ENABLED=true</li>
                    <li>WA_API_URL=...</li>
                    <li>WA_API_TOKEN=...</li>
                    <li>WA_PHONE_NUMBER_ID=...</li>
                    <li>WA_TIMEOUT=10</li>
                    <li>WA_TRIES=3</li>
                    <li>WA_NOTIFY_UNRECORDED=true</li>
                    <li>WA_UNRECORDED_GRACE=15</li>
                </ul>
                <p>
                    Setelah mengubah <code>.env</code>, jalankan
                    <code>php artisan config:clear</code> jika konfigurasi sedang di-cache.
                </p>
            </aside>
        </div>

        <!-- Settings tab -->
        <div v-else-if="tab === 'settings'" class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
            <form class="card card-pad space-y-5" @submit.prevent="saveSettings">
                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <Send class="h-4 w-4" :style="{ color: 'var(--accent)' }" /> Status & Mode
                        Pengiriman
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Semua notifikasi Telegram hanya dikirim ke chat Admin, bukan ke pengajar
                        atau supervisor.
                    </p>
                </div>

                <label
                    class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line px-4 py-3"
                >
                    <span>
                        <span class="block text-sm font-semibold text-ink"
                            >Aktifkan notifikasi Telegram</span
                        >
                        <span class="block text-xs text-muted"
                            >Bila nonaktif, kejadian tidak dikirim (tetap tercatat sebagai log?
                            tidak — event dilewati).</span
                        >
                    </span>
                    <input
                        v-model="form.enabled"
                        type="checkbox"
                        class="h-5 w-5 rounded accent-[var(--accent)]"
                    />
                </label>
                <p v-if="form.errors.enabled" class="text-xs font-medium text-alfa">
                    {{ form.errors.enabled }}
                </p>

                <div>
                    <span class="label">Mode Pengiriman</span>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="mode in deliveryModes"
                            :key="mode.value"
                            class="flex cursor-pointer items-start gap-2.5 rounded-xl border px-3.5 py-3 transition-colors"
                            :class="
                                form.delivery_mode === mode.value
                                    ? 'border-[color:var(--accent)] bg-[color:var(--accent-soft)]/50'
                                    : 'border-line hover:bg-[color:var(--surface-2)]'
                            "
                        >
                            <input
                                v-model="form.delivery_mode"
                                type="radio"
                                :value="mode.value"
                                class="mt-0.5 h-4 w-4 accent-[var(--accent)]"
                            />
                            <span>
                                <span class="block text-sm font-semibold text-ink">{{
                                    mode.label
                                }}</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-muted">
                                    {{
                                        mode.value === 'realtime'
                                            ? 'Setiap kejadian langsung dikirim ke Telegram Admin.'
                                            : 'Kejadian dikumpulkan lalu dirangkum berkala oleh scheduler telegram:send-digest.'
                                    }}
                                </span>
                            </span>
                        </label>
                    </div>
                </div>

                <div
                    v-if="form.delivery_mode === 'digest'"
                    class="grid gap-3 rounded-xl bg-[color:var(--surface-2)] p-3.5 sm:grid-cols-2"
                >
                    <div>
                        <label class="label" for="tg-freq">Frekuensi Ringkasan</label>
                        <select id="tg-freq" v-model="form.digest_frequency" class="select">
                            <option value="hourly">Per jam</option>
                            <option value="daily">Harian</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="tg-time">Jam Kirim Harian (WIB)</label>
                        <input
                            id="tg-time"
                            v-model="form.digest_time"
                            type="time"
                            class="input"
                            :disabled="form.digest_frequency !== 'daily'"
                        />
                    </div>
                    <p class="text-[11px] leading-relaxed text-muted sm:col-span-2">
                        Scheduler <span class="mono">telegram:send-digest</span> berjalan setiap 5
                        menit dan hanya mengirim bila jadwal digest tercapai. Mode per jam mengirim
                        di menit ke-0 setiap jam.
                    </p>
                </div>

                <div>
                    <label class="label" for="tg-chat">Chat ID Admin (opsional)</label>
                    <input
                        id="tg-chat"
                        v-model="form.chat_id"
                        class="input mono"
                        placeholder="Kosongkan untuk memakai TELEGRAM_ADMIN_CHAT_ID dari .env"
                    />
                    <p class="mt-1 text-[11px] text-muted">
                        Beberapa chat ID bisa dipisah koma. Saat ini env:
                        <span class="mono">{{ envChatId || 'belum diatur' }}</span>.
                    </p>
                </div>

                <div>
                    <span class="label">Jenis Kejadian yang Dikirim</span>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="event in eventOptions"
                            :key="event.value"
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line px-3 py-2 text-sm transition-colors hover:bg-[color:var(--surface-2)]"
                        >
                            <input
                                v-model="form.events[event.value]"
                                type="checkbox"
                                class="h-4 w-4 rounded accent-[var(--accent)]"
                            />
                            <span class="font-medium text-ink">{{ event.label }}</span>
                        </label>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4"
                >
                    <p class="text-[11px] text-muted">
                        Terakhir diperbarui: {{ formatDateTime(settings.updated_at) }}
                    </p>
                    <div class="btn-pair">
                        <button
                            type="button"
                            class="btn btn-outline pair-item"
                            style="--pair-index: 0"
                            :disabled="testing"
                            @click="sendTest"
                        >
                            <Loader2 v-if="testing" class="h-4 w-4 anim-spin" />
                            <Send v-else class="h-4 w-4" /> Kirim Pesan Uji
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary pair-item"
                            style="--pair-index: 1"
                            :disabled="form.processing"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 anim-spin" />
                            <Save v-else class="h-4 w-4" /> Simpan Pengaturan
                        </button>
                    </div>
                </div>
            </form>

            <div class="space-y-4">
                <div class="card card-pad">
                    <h3 class="section-title flex items-center gap-2">
                        <Info class="h-4 w-4 text-muted" /> Status Konfigurasi
                    </h3>
                    <ul class="mt-3 space-y-2.5 text-sm">
                        <li class="flex items-center justify-between gap-2">
                            <span class="text-ink">Bot Token</span>
                            <span class="chip" :class="botConfigured ? 'chip-ok' : 'chip-danger'">
                                {{ botConfigured ? 'Terkonfigurasi' : 'Belum diatur' }}
                            </span>
                        </li>
                        <li class="flex items-center justify-between gap-2">
                            <span class="text-ink">Notifikasi .env</span>
                            <span class="chip" :class="enabledByEnv ? 'chip-ok' : 'chip-neutral'">{{
                                enabledByEnv ? 'Aktif' : 'Nonaktif'
                            }}</span>
                        </li>
                        <li class="flex items-center justify-between gap-2">
                            <span class="text-ink">Chat ID Default</span>
                            <span class="mono max-w-[150px] truncate text-xs text-ink">{{
                                envChatId || '—'
                            }}</span>
                        </li>
                        <li class="flex items-center justify-between gap-2">
                            <span class="text-ink">Mode Aktif</span>
                            <span class="chip chip-accent">{{
                                form.delivery_mode === 'realtime' ? 'Real-time' : 'Digest'
                            }}</span>
                        </li>
                    </ul>
                    <p
                        class="mt-3 rounded-lg bg-[color:var(--surface-2)] px-3 py-2 text-[11px] leading-relaxed text-muted"
                    >
                        Pastikan queue worker berjalan (<span class="mono"
                            >php artisan queue:work</span
                        >) agar notifikasi real-time terkirim.
                    </p>
                </div>

                <div class="card card-pad text-xs leading-relaxed text-ink">
                    <p class="mb-1 flex items-center gap-1.5 font-bold text-ink">
                        <CheckCircle2 class="h-3.5 w-3.5 text-hadir" /> Ringkasan mode
                    </p>
                    <p>
                        <strong>Real-time:</strong> langsung masuk antrean saat kejadian terjadi
                        (pengajuan izin, ACC/tolak, santri alfa, KBM belum diabsen, perubahan
                        kelompok/jadwal, ekspor PDF).
                    </p>
                    <p class="mt-1.5">
                        <strong>Digest:</strong> kejadian dikumpulkan dulu, lalu dikirim sebagai
                        satu ringkasan sesuai frekuensi.
                    </p>
                </div>
            </div>
        </div>

        <!-- Logs tab -->
        <div v-else>
            <div
                v-if="!botConfigured"
                class="mb-3 flex items-start gap-2 rounded-xl border border-izin/30 bg-izin-soft px-4 py-3 text-xs text-izin-ink"
            >
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" /> TELEGRAM_BOT_TOKEN belum diatur di
                .env, pengiriman nyata akan gagal.
            </div>

            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <select
                    class="select !w-auto"
                    :value="statusFilter ?? ''"
                    aria-label="Filter status log"
                    @change="applyStatusFilter(($event.target as HTMLSelectElement).value)"
                >
                    <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                    </option>
                </select>
                <button
                    type="button"
                    class="btn btn-outline btn-sm btn-motion"
                    @click="applyStatusFilter(statusFilter ?? '')"
                >
                    <RefreshCw class="h-3.5 w-3.5" /> Muat ulang
                </button>
            </div>

            <div class="card overflow-hidden">
                <div
                    v-if="logs.data.length === 0"
                    class="flex flex-col items-center px-4 py-14 text-center"
                >
                    <Bell class="h-10 w-10 text-muted" />
                    <p class="mt-2 text-sm font-semibold text-ink">
                        Belum ada log notifikasi Telegram
                    </p>
                </div>
                <div v-else class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Kejadian</th>
                                <th>Mode</th>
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
                                <td>
                                    <span class="text-xs font-semibold text-ink">{{
                                        log.event_label
                                    }}</span>
                                    <span class="mono mt-0.5 block text-[10px] text-muted">{{
                                        log.chat_id
                                    }}</span>
                                </td>
                                <td>
                                    <span
                                        class="chip"
                                        :class="
                                            log.delivery_mode === 'digest'
                                                ? 'chip-info'
                                                : 'chip-neutral'
                                        "
                                        >{{ log.delivery_label }}</span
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
                                        :disabled="retryingId === log.id"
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
        </div>
    </AppShell>
</template>
