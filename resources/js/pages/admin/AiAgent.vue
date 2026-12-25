<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    Bot,
    Check,
    ChevronRight,
    Clock,
    History,
    Loader2,
    MessageSquarePlus,
    Send,
    ShieldAlert,
    Trash2,
    Sparkles,
    X,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import { formatDateTime } from '@/lib/format';
import { renderMarkdown } from '@/lib/markdown';
import aiRoutes from '@/routes/admin/ai-agent';

interface PendingAction {
    id: number;
    tool_name: string;
    label: string;
    summary: string;
    arguments: Record<string, unknown>;
    preview?: { before?: Record<string, unknown>; after?: Record<string, unknown> };
    source_prompt?: string | null;
    status: string;
    status_label: string;
    expires_at: string;
    result_message: string | null;
}
interface ChatMessage {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    created_at?: string | null;
    actions?: PendingAction[];
}
interface ConversationRow {
    id: number;
    title: string;
    messages_count: number;
    updated_at: string | null;
}
interface ActionLogRow {
    id: number;
    tool_name: string;
    label: string;
    arguments: Record<string, unknown> | null;
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
    source_prompt: string | null;
    status: string;
    message: string | null;
    created_at: string | null;
}

const props = defineProps<{
    conversations: ConversationRow[];
    activeConversationId: number | null;
    messages: ChatMessage[];
    pendingActions: PendingAction[];
    actionLogs: ActionLogRow[];
    aiEnabled: boolean;
    model: string;
}>();

const conversations = ref<ConversationRow[]>([...props.conversations]);
const activeId = ref<number | null>(props.activeConversationId);
const messages = ref<ChatMessage[]>(
    props.messages.map((m) => ({ ...m, actions: m.actions ?? [] })),
);
const pending = ref<PendingAction[]>([...props.pendingActions]);
const draft = ref('');
const sending = ref(false);
const actingId = ref<number | null>(null);
const chatError = ref('');
const chatBox = ref<HTMLElement | null>(null);

watch(
    () => props.conversations,
    (next) => {
        conversations.value = [...next];
    },
);

const quickPrompts = [
    'Rekap kehadiran santri bulan ini',
    'Santri mana yang paling sering alfa bulan ini?',
    'Tampilkan izin pengajar yang menunggu ACC',
    'Sesi KBM apa saja yang belum diabsen hari ini?',
];

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

async function postJson(url: string, body: unknown = {}): Promise<Record<string, any>> {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new Error(
            (data as { message?: string }).message || `Permintaan gagal (${response.status}).`,
        );
    }
    return data as Record<string, any>;
}

async function scrollToBottom() {
    await nextTick();
    if (chatBox.value) {
        chatBox.value.scrollTop = chatBox.value.scrollHeight;
    }
}

async function send(text?: string) {
    const content = (text ?? draft.value).trim();
    if (!content || sending.value || !props.aiEnabled) {
        return;
    }
    chatError.value = '';
    draft.value = '';
    messages.value.push({ id: -Date.now(), role: 'user', content });
    sending.value = true;
    await scrollToBottom();

    try {
        const response = await postJson(aiRoutes.chat.url(), {
            message: content,
            conversation_id: activeId.value,
        });
        activeId.value = response.conversation_id as number;
        const newActions = (response.pending_actions ?? []) as PendingAction[];
        messages.value.push({
            id: response.message.id as number,
            role: 'assistant',
            content: response.message.content as string,
            actions: newActions,
        });
        pending.value = [...pending.value, ...newActions];
        router.reload({
            only: ['conversations', 'actionLogs'],
            preserveState: true,
            preserveScroll: true,
        });
        await scrollToBottom();
    } catch (error) {
        chatError.value = (error as Error).message;
    } finally {
        sending.value = false;
    }
}

async function decide(action: PendingAction, kind: 'confirm' | 'cancel') {
    if (actingId.value !== null) {
        return;
    }
    actingId.value = action.id;
    chatError.value = '';
    try {
        const url =
            kind === 'confirm' ? aiRoutes.confirm.url(action.id) : aiRoutes.cancel.url(action.id);
        const sensitiveTools = [
            'data.student.write',
            'data.student.delete',
            'data.user.write',
            'data.user.delete',
        ];
        let password: string | null = null;
        if (kind === 'confirm' && sensitiveTools.includes(action.tool_name)) {
            password = window.prompt('Masukkan password Admin untuk menjalankan aksi data ini:');
            if (!password) {
                actingId.value = null;
                return;
            }
        }
        const response = await postJson(url, password ? { password } : {});
        const updated = response.pending_action as PendingAction;
        pending.value = pending.value.filter((item) => item.id !== action.id);
        for (const message of messages.value) {
            if (message.actions?.length) {
                message.actions = message.actions.map((item) =>
                    item.id === updated.id ? updated : item,
                );
            }
        }
        messages.value.push({
            id: -Date.now(),
            role: 'assistant',
            content: response.message as string,
            actions: [updated],
        });
        router.reload({
            only: ['actionLogs', 'conversations'],
            preserveState: true,
            preserveScroll: true,
        });
        await scrollToBottom();
    } catch (error) {
        chatError.value = (error as Error).message;
    } finally {
        actingId.value = null;
    }
}

async function authorizeAiData() {
    const password = window.prompt('Masukkan password Admin untuk mengaktifkan akses baca/tulis/hapus data AI:');
    if (!password) {
        return;
    }

    try {
        await postJson('/admin/ai-agent/data-authorize', { password });
        chatError.value = '';
        window.alert('Akses data AI aktif selama 15 menit.');
    } catch (error) {
        chatError.value = (error as Error).message;
    }
}

function newConversation() {
    activeId.value = null;
    messages.value = [];
    pending.value = [];
    chatError.value = '';
    draft.value = '';
}

function deleteConversation(conversation: ConversationRow) {
    if (!window.confirm(`Hapus sesi percakapan "${conversation.title}"? Tindakan ini tidak dapat dibatalkan.`)) {
        return;
    }

    router.delete(`/admin/ai-agent/conversations/${conversation.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            conversations.value = conversations.value.filter((item) => item.id !== conversation.id);
            if (activeId.value === conversation.id) {
                activeId.value = null;
                messages.value = [];
                pending.value = [];
            }
        },
    });
}

function openConversation(id: number) {
    if (id === activeId.value) {
        return;
    }
    router.get(aiRoutes.index.url(), { conversation: id }, { preserveScroll: true });
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        void send();
    }
}

function actionChip(status: string): string {
    switch (status) {
        case 'confirmed':
            return 'chip-ok';
        case 'failed':
            return 'chip-danger';
        case 'pending':
            return 'chip-warn';
        default:
            return 'chip-neutral';
    }
}

function logChip(status: string): string {
    return status === 'success' ? 'chip-ok' : 'chip-danger';
}

function entries(value: Record<string, unknown> | null | undefined): Array<[string, string]> {
    if (!value) {
        return [];
    }
    return Object.entries(value).map(([key, val]) => [
        key,
        typeof val === 'string' ? val : JSON.stringify(val),
    ]);
}

function previewKeys(action: PendingAction): string[] {
    return Array.from(
        new Set([
            ...Object.keys(action.preview?.before ?? {}),
            ...Object.keys(action.preview?.after ?? {}),
        ]),
    );
}
</script>

<template>
    <AppShell
        title="AI Agent Admin"
        subtitle="Perintah bahasa alami dengan data nyata — aksi tulis selalu menunggu konfirmasi Anda."
    >
        <template #actions>
            <span class="chip" :class="aiEnabled ? 'chip-ok' : 'chip-danger'">
                <span class="h-1.5 w-1.5 rounded-full bg-current" />
                {{ aiEnabled ? 'AI Aktif' : 'AI Belum Dikonfigurasi' }}
            </span>
            <span class="chip chip-neutral mono !text-[10px]">{{ model }}</span>
        </template>

        <div class="grid gap-4 lg:grid-cols-[260px_minmax(0,1fr)]">
            <!-- Conversations -->
            <aside class="space-y-3">
                <button
                    type="button"
                    class="btn btn-outline btn-motion w-full"
                    @click="newConversation"
                >
                    <MessageSquarePlus class="h-4 w-4" /> Percakapan Baru
                </button>
                <button
                    type="button"
                    class="btn btn-outline btn-motion w-full"
                    @click="authorizeAiData"
                >
                    <ShieldAlert class="h-4 w-4" /> Akses Data (Password Admin)
                </button>
                <div class="card overflow-hidden">
                    <div
                        class="border-b border-line px-3.5 py-2.5 text-xs font-bold tracking-wider text-muted uppercase"
                    >
                        Percakapan
                    </div>
                    <div
                        v-if="conversations.length === 0"
                        class="px-3.5 py-6 text-center text-xs text-muted"
                    >
                        Belum ada riwayat percakapan.
                    </div>
                    <ul v-else class="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
                        <li v-for="conversation in conversations" :key="conversation.id" class="group">
                            <div
                                class="flex items-start gap-1 px-2 py-1 transition-colors"
                                :class="
                                    activeId === conversation.id
                                        ? 'bg-[color:var(--accent-soft)]'
                                        : 'hover:bg-[color:var(--surface-2)]'
                                "
                            >
                                <button
                                    type="button"
                                    class="flex min-w-0 flex-1 items-start gap-2 px-1.5 py-1.5 text-left"
                                    @click="openConversation(conversation.id)"
                                >
                                    <span
                                        class="mt-0.5 shrink-0"
                                        :class="
                                            activeId === conversation.id
                                                ? 'text-[color:var(--ink)]'
                                                : 'text-muted'
                                        "
                                    >
                                        <ChevronRight class="h-3.5 w-3.5" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="line-clamp-2 block text-xs font-semibold text-ink"
                                        >
                                            {{ conversation.title }}
                                        </span>
                                        <span
                                            class="mt-0.5 block text-[10px]"
                                            :class="activeId === conversation.id ? 'text-[color:var(--ink)] opacity-70' : 'text-muted'"
                                            >{{ conversation.messages_count }} pesan</span
                                        >
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    class="mt-1 rounded-md p-1.5 text-muted opacity-70 hover:bg-alfa-soft hover:text-alfa"
                                    :aria-label="`Hapus percakapan ${conversation.title}`"
                                    title="Hapus sesi"
                                    @click="deleteConversation(conversation)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </li>
                    </ul>
                </div>
            </aside>

            <section class="min-w-0 space-y-4">
                <div class="card flex flex-col overflow-hidden">
                    <div
                        v-if="!aiEnabled"
                        class="flex items-start gap-2 border-b border-izin/30 bg-izin-soft px-4 py-3 text-xs leading-relaxed text-izin-ink"
                    >
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                        Asisten AI belum dikonfigurasi. Isi
                        <span class="mono">AI_ENABLED=true</span>,
                        <span class="mono">AI_API_KEY</span>, dan
                        <span class="mono">AI_BASE_URL</span>/<span class="mono">AI_MODEL</span> di
                        <span class="mono">.env</span>.
                    </div>

                    <!-- Messages -->
                    <div
                        ref="chatBox"
                        class="h-[50vh] min-h-[340px] space-y-4 overflow-y-auto bg-[color:var(--surface-2)] p-4 sm:p-5"
                    >
                        <div
                            v-if="messages.length === 0"
                            class="flex h-full flex-col items-center justify-center text-center"
                        >
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-2xl"
                                :style="{
                                    background: 'var(--accent-soft)',
                                    color: 'var(--accent-ink)',
                                }"
                            >
                                <Bot class="h-6 w-6" />
                            </div>
                            <h2 class="font-display mt-3 text-base font-bold text-ink">
                                Halo, saya Asisten AI Absensi PPTQA
                            </h2>
                            <p class="mt-1 max-w-md text-xs leading-relaxed text-muted">
                                Tanyakan rekap kehadiran, santri alfa, izin pengajar, atau sesi KBM
                                yang belum diabsen. Perintah perubahan data akan disiapkan sebagai
                                usulan untuk Anda konfirmasi.
                            </p>
                            <div class="mt-4 flex flex-wrap justify-center gap-2">
                                <button
                                    v-for="(prompt, index) in quickPrompts"
                                    :key="prompt"
                                    type="button"
                                    class="btn btn-outline btn-sm pair-item"
                                    :style="{ '--pair-index': String(index % 2) }"
                                    :disabled="!aiEnabled || sending"
                                    @click="send(prompt)"
                                >
                                    <Sparkles class="h-3.5 w-3.5" /> {{ prompt }}
                                </button>
                            </div>
                        </div>

                        <template v-for="message in messages" :key="message.id">
                            <!-- User bubble -->
                            <div v-if="message.role === 'user'" class="flex justify-end">
                                <div
                                    class="max-w-[85%] rounded-2xl rounded-br-md px-3.5 py-2.5 text-sm leading-relaxed shadow-sm sm:max-w-[75%]"
                                    style="background: var(--accent); color: var(--accent-ink)"
                                >
                                    <p class="whitespace-pre-line">{{ message.content }}</p>
                                </div>
                            </div>

                            <!-- Assistant bubble -->
                            <div v-else class="flex items-start gap-2.5">
                                <div
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                    :style="{
                                        background: 'var(--accent-soft)',
                                        color: 'var(--accent-ink)',
                                    }"
                                >
                                    <Bot class="h-4 w-4" />
                                </div>
                                <div class="min-w-0 max-w-[88%] space-y-2">
                                    <div
                                        class="rounded-2xl rounded-tl-md border border-line bg-[color:var(--surface)] px-3.5 py-2.5 text-sm leading-relaxed text-ink shadow-sm"
                                    >
                                        <div
                                            class="ai-content"
                                            v-html="renderMarkdown(message.content)"
                                        />

                                        <!-- Actions attached to this message -->
                                        <div
                                            v-if="message.actions?.length"
                                            class="mt-2.5 space-y-2 border-t border-line pt-2.5"
                                        >
                                            <div
                                                v-for="action in message.actions"
                                                :key="action.id"
                                                class="rounded-xl border border-line bg-[color:var(--surface-2)] px-3 py-2"
                                            >
                                                <div
                                                    class="flex flex-wrap items-center justify-between gap-2"
                                                >
                                                    <span
                                                        class="text-[11px] font-bold tracking-wide text-ink uppercase"
                                                        >{{ action.label }}</span
                                                    >
                                                    <span
                                                        class="chip !py-0.5 !text-[10px]"
                                                        :class="actionChip(action.status)"
                                                        >{{ action.status_label }}</span
                                                    >
                                                </div>
                                                <p class="mt-1 text-xs leading-relaxed text-ink">
                                                    {{ action.summary }}
                                                </p>
                                                <div
                                                    v-if="previewKeys(action).length > 0"
                                                    class="mt-2 overflow-hidden rounded-lg border border-line"
                                                >
                                                    <table class="w-full text-[11px]">
                                                        <thead>
                                                            <tr
                                                                class="bg-[color:var(--surface-2)] text-muted"
                                                            >
                                                                <th
                                                                    class="px-2 py-1 text-left font-semibold"
                                                                >
                                                                    Nilai Lama
                                                                </th>
                                                                <th
                                                                    class="px-2 py-1 text-left font-semibold"
                                                                >
                                                                    Nilai Baru
                                                                </th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr
                                                                v-for="key in previewKeys(action)"
                                                                :key="key"
                                                                class="border-t border-line"
                                                            >
                                                                <td
                                                                    class="px-2 py-1 align-top text-ink"
                                                                >
                                                                    <span
                                                                        class="block text-[10px] font-semibold text-muted"
                                                                        >{{ key }}</span
                                                                    >{{
                                                                        action.preview?.before?.[
                                                                            key
                                                                        ] ?? '—'
                                                                    }}
                                                                </td>
                                                                <td
                                                                    class="px-2 py-1 align-top font-medium text-ink"
                                                                >
                                                                    <span
                                                                        class="block text-[10px] font-semibold text-muted"
                                                                        >{{ key }}</span
                                                                    >{{
                                                                        action.preview?.after?.[
                                                                            key
                                                                        ] ?? '—'
                                                                    }}
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <p
                                                    v-if="action.result_message"
                                                    class="mt-1 text-[11px] text-muted"
                                                >
                                                    {{ action.result_message }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div
                            v-if="sending"
                            class="flex items-center gap-2.5 text-xs font-medium text-muted"
                        >
                            <div
                                class="flex h-8 w-8 items-center justify-center rounded-xl"
                                :style="{
                                    background: 'var(--accent-soft)',
                                    color: 'var(--accent-ink)',
                                }"
                            >
                                <Bot class="h-4 w-4" />
                            </div>
                            <Loader2 class="h-3.5 w-3.5 anim-spin" /> Asisten sedang membaca data…
                        </div>
                    </div>

                    <!-- Pending confirmations -->
                    <div
                        v-if="pending.length > 0"
                        class="border-t border-izin/30 bg-izin-soft px-4 py-3 sm:px-5"
                    >
                        <p class="mb-2 flex items-center gap-1.5 text-xs font-bold text-amber-900">
                            <ShieldAlert class="h-4 w-4" /> Menunggu Konfirmasi Admin ({{
                                pending.length
                            }})
                        </p>
                        <div class="space-y-2">
                            <div
                                v-for="action in pending"
                                :key="action.id"
                                class="rounded-xl border border-izin/30 bg-white px-3.5 py-3 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p
                                            class="text-[11px] font-bold tracking-wide text-izin-ink uppercase"
                                        >
                                            {{ action.label }}
                                        </p>
                                        <p class="mt-1 text-sm font-semibold text-ink">
                                            {{ action.summary }}
                                        </p>
                                    </div>
                                    <span class="chip chip-warn shrink-0"
                                        ><Clock class="h-3 w-3" /> Berlaku s.d.
                                        {{ formatDateTime(action.expires_at) }}</span
                                    >
                                </div>
                                <p v-if="action.source_prompt" class="mt-1 text-[11px] text-muted">
                                    Perintah: “{{ action.source_prompt }}”
                                </p>
                                <div
                                    v-if="previewKeys(action).length > 0"
                                    class="mt-2 overflow-hidden rounded-lg border border-izin/30"
                                >
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="bg-amber-100/70 text-izin-ink">
                                                <th class="px-2.5 py-1.5 text-left font-semibold">
                                                    Nilai Lama
                                                </th>
                                                <th class="px-2.5 py-1.5 text-left font-semibold">
                                                    Nilai Baru
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white">
                                            <tr
                                                v-for="key in previewKeys(action)"
                                                :key="key"
                                                class="border-t border-amber-100"
                                            >
                                                <td class="px-2.5 py-1.5 align-top text-ink">
                                                    <span
                                                        class="block text-[10px] font-semibold text-muted uppercase"
                                                        >{{ key }}</span
                                                    >{{ action.preview?.before?.[key] ?? '—' }}
                                                </td>
                                                <td
                                                    class="px-2.5 py-1.5 align-top font-semibold text-ink"
                                                >
                                                    <span
                                                        class="block text-[10px] font-semibold text-muted uppercase"
                                                        >{{ key }}</span
                                                    >{{ action.preview?.after?.[key] ?? '—' }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <details class="mt-2 text-xs text-muted">
                                    <summary
                                        class="cursor-pointer font-semibold text-ink select-none"
                                    >
                                        Lihat argumen teknis
                                    </summary>
                                    <pre
                                        class="mono mt-1.5 max-h-40 overflow-auto rounded-lg bg-slate-900 p-2.5 text-[11px] leading-relaxed text-slate-100"
                                        >{{ JSON.stringify(action.arguments, null, 2) }}</pre>
                                </details>
                                <div class="btn-pair mt-2.5 justify-end">
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm pair-item"
                                        style="--pair-index: 0"
                                        :disabled="actingId !== null"
                                        @click="decide(action, 'cancel')"
                                    >
                                        <Loader2
                                            v-if="actingId === action.id"
                                            class="h-3.5 w-3.5 anim-spin"
                                        />
                                        <X v-else class="h-3.5 w-3.5" /> Batalkan
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm pair-item"
                                        style="--pair-index: 1"
                                        :disabled="actingId !== null"
                                        @click="decide(action, 'confirm')"
                                    >
                                        <Loader2
                                            v-if="actingId === action.id"
                                            class="h-3.5 w-3.5 anim-spin"
                                        />
                                        <Check v-else class="h-3.5 w-3.5" /> Setujui &amp; Eksekusi
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Error -->
                    <div
                        v-if="chatError"
                        class="anim-rise flex items-start gap-2 border-t border-alfa/30 bg-alfa-soft px-4 py-2.5 text-xs font-medium text-alfa-ink"
                    >
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" /> {{ chatError }}
                    </div>

                    <!-- Composer -->
                    <div class="border-t border-line bg-surface p-3 sm:p-4">
                        <div class="flex items-end gap-2">
                            <textarea
                                v-model="draft"
                                rows="2"
                                class="textarea !min-h-[48px] flex-1"
                                :disabled="!aiEnabled || sending"
                                placeholder="Tulis perintah, mis. 'Tambah jadwal umum Jumat 08.00–09.00' atau 'Rekap kehadiran santri bulan ini'…"
                                aria-label="Pesan untuk asisten AI"
                                @keydown="onKeydown"
                            />
                            <button
                                type="button"
                                class="btn btn-primary btn-motion !h-[48px] !px-4"
                                :disabled="!aiEnabled || sending || draft.trim() === ''"
                                aria-label="Kirim pesan"
                                @click="send()"
                            >
                                <Loader2 v-if="sending" class="h-4 w-4 anim-spin" />
                                <Send v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <p class="mt-1.5 text-[11px] text-muted">
                            Enter untuk mengirim • Shift+Enter baris baru • Read tool langsung
                            membaca database, write tool hanya usulan sampai dikonfirmasi.
                        </p>
                    </div>
                </div>

                <!-- Action logs -->
                <div class="card overflow-hidden">
                    <div
                        class="flex items-center justify-between gap-2 border-b border-line px-4 py-3"
                    >
                        <h2 class="section-title flex items-center gap-2">
                            <History class="h-4 w-4 text-muted" /> Riwayat Perubahan AI
                        </h2>
                        <span class="text-[11px] text-muted">15 aksi terakhir</span>
                    </div>
                    <div
                        v-if="actionLogs.length === 0"
                        class="px-4 py-8 text-center text-xs text-muted"
                    >
                        Belum ada aksi tulis yang dikonfirmasi. Setiap perubahan yang diterapkan
                        dari AI akan tercatat di sini.
                    </div>
                    <div v-else class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Aksi</th>
                                    <th>Ringkasan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="log in actionLogs" :key="log.id">
                                    <td class="whitespace-nowrap text-xs text-muted">
                                        {{ formatDateTime(log.created_at) }}
                                    </td>
                                    <td class="text-xs font-semibold text-ink">{{ log.label }}</td>
                                    <td class="max-w-[340px] text-xs leading-relaxed text-ink">
                                        {{ log.message }}
                                        <p
                                            v-if="log.source_prompt"
                                            class="mt-1 text-[11px] text-muted"
                                        >
                                            Perintah: “{{ log.source_prompt }}”
                                        </p>
                                        <div
                                            v-if="
                                                entries(log.before).length ||
                                                entries(log.after).length
                                            "
                                            class="mt-1 text-[11px]"
                                        >
                                            <p v-if="entries(log.before).length">
                                                <span class="font-semibold text-muted">Lama:</span>
                                                {{
                                                    entries(log.before)
                                                        .map(([k, v]) => `${k}: ${v}`)
                                                        .join(' • ')
                                                }}
                                            </p>
                                            <p v-if="entries(log.after).length">
                                                <span class="font-semibold text-muted">Baru:</span>
                                                {{
                                                    entries(log.after)
                                                        .map(([k, v]) => `${k}: ${v}`)
                                                        .join(' • ')
                                                }}
                                            </p>
                                        </div>
                                        <details v-if="log.arguments" class="mt-1">
                                            <summary
                                                class="cursor-pointer text-[10px] text-muted select-none"
                                            >
                                                argumen
                                            </summary>
                                            <pre
                                                class="mono mt-1 max-h-32 overflow-auto rounded-lg bg-[color:var(--surface-2)] p-2 text-[10px] text-ink"
                                                >{{ JSON.stringify(log.arguments, null, 2) }}</pre>
                                        </details>
                                    </td>
                                    <td>
                                        <span class="chip" :class="logChip(log.status)">{{
                                            log.status === 'success' ? 'Berhasil' : 'Gagal'
                                        }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </AppShell>
</template>
