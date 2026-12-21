<script setup lang="ts">
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    CalendarDays,
    Clock,
    Loader2,
    MessageSquarePlus,
    Plus,
    StickyNote,
    Trash2,
    Users,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import { formatDate, todayString } from '@/lib/format';
import supervisorRoutes from '@/routes/supervisor';

interface NoteRow {
    id: number;
    title: string | null;
    content: string;
    note_date: string | null;
    author: string | null;
    author_id: number;
    created_at: string | null;
}

const props = defineProps<{
    date: string;
    dateLabel: string;
    alfaToday: Array<{
        id: number;
        student: string | null;
        nis: string | null;
        teaching_group: string | null;
        teacher: string | null;
        time: string | null;
        notes: string | null;
    }>;
    unrecorded: Array<{
        teaching_group: string;
        teacher: string;
        schedule: string;
        is_custom: boolean;
        students_count: number;
    }>;
    notes: NoteRow[];
}>();

const form = reactive({ title: '', content: '', note_date: props.date || todayString() });
const busy = ref(false);
const error = ref('');
const shake = ref(false);
const deleting = ref<NoteRow | null>(null);

function changeDate(value: string) {
    if (!value) {
        return;
    }
    router.get(window.location.pathname, { date: value }, { preserveScroll: true });
}

function triggerShake() {
    shake.value = false;
    window.setTimeout(() => (shake.value = true), 0);
    window.setTimeout(() => (shake.value = false), 450);
}

function saveNote() {
    if (busy.value) {
        return;
    }
    error.value = '';
    if (form.content.trim().length < 3) {
        error.value = 'Isi catatan koordinasi wajib diisi (min. 3 karakter).';
        triggerShake();
        document.getElementById('note-content')?.focus();
        return;
    }
    busy.value = true;
    router.post(
        supervisorRoutes.monitoring.notes.store.url(),
        {
            title: form.title.trim() || null,
            content: form.content.trim(),
            note_date: form.note_date || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                form.title = '';
                form.content = '';
            },
            onError: (errors: Record<string, string>) => {
                error.value = Object.values(errors)[0] ?? 'Gagal menyimpan catatan.';
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

function confirmDelete() {
    const note = deleting.value;
    deleting.value = null;
    if (!note) {
        return;
    }
    router.delete(supervisorRoutes.monitoring.notes.destroy.url(note.id), { preserveScroll: true });
}
</script>

<template>
    <AppShell
        title="Pantauan Santri & Koordinasi"
        subtitle="Daftar santri alfa, sesi KBM yang belum diabsen, dan papan catatan koordinasi."
    >
        <template #actions>
            <div class="flex items-center gap-2">
                <input
                    type="date"
                    class="input !w-auto"
                    :value="date"
                    aria-label="Pilih tanggal pantauan"
                    @change="changeDate(($event.target as HTMLInputElement).value)"
                />
                <button
                    type="button"
                    class="btn btn-outline btn-motion"
                    @click="changeDate(todayString())"
                >
                    Hari Ini
                </button>
            </div>
        </template>

        <div
            class="mb-4 flex items-center gap-2 rounded-2xl border border-line bg-surface px-4 py-3 text-sm"
        >
            <CalendarDays class="h-4 w-4 text-muted" />
            <span class="font-semibold text-ink">{{ dateLabel }}</span>
            <span class="ml-auto flex flex-wrap gap-1.5 text-xs">
                <span class="chip chip-alfa">{{ alfaToday.length }} santri alfa</span>
                <span class="chip chip-izin">{{ unrecorded.length }} sesi belum diabsen</span>
            </span>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <!-- Alfa today -->
            <section class="card overflow-hidden">
                <div class="border-b border-line px-4 py-3 sm:px-5">
                    <h2 class="section-title flex items-center gap-2">
                        <AlertTriangle class="h-4 w-4 text-alfa" /> Santri Alfa Hari Ini
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Santri yang tercatat alfa beserta catatan pengajar.
                    </p>
                </div>
                <div
                    v-if="alfaToday.length === 0"
                    class="px-4 py-10 text-center text-xs text-muted"
                >
                    Tidak ada santri alfa pada tanggal ini.
                </div>
                <div v-else class="divide-y divide-slate-100">
                    <div
                        v-for="row in alfaToday"
                        :key="row.id"
                        class="flex items-start gap-3 px-4 py-3 sm:px-5"
                    >
                        <span
                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-alfa-soft text-xs font-bold text-alfa-ink"
                            >{{ (row.student ?? '?').slice(0, 2).toUpperCase() }}</span
                        >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-ink">
                                    {{ row.student ?? '-' }}
                                    <span class="mono text-[11px] font-normal text-muted">{{
                                        row.nis
                                    }}</span>
                                </p>
                                <span class="text-[11px] text-muted">{{
                                    row.time ? `${row.time} WIB` : ''
                                }}</span>
                            </div>
                            <p class="text-[11px] text-muted">
                                {{ row.teaching_group }} • {{ row.teacher }}
                            </p>
                            <p
                                v-if="row.notes"
                                class="mt-1.5 rounded-lg bg-alfa-soft/50 px-2.5 py-1.5 text-xs leading-relaxed text-alfa-ink"
                            >
                                {{ row.notes }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Unrecorded sessions -->
            <section class="card overflow-hidden">
                <div class="border-b border-line px-4 py-3 sm:px-5">
                    <h2 class="section-title flex items-center gap-2">
                        <Clock class="h-4 w-4 text-izin" /> Sesi KBM Belum Diabsen
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Sesi yang sudah melewati jam selesai (plus toleransi) namun belum memiliki
                        absensi santri.
                    </p>
                </div>
                <div
                    v-if="unrecorded.length === 0"
                    class="px-4 py-10 text-center text-xs text-muted"
                >
                    Tidak ada sesi yang terlewat. Semua sudah diabsen atau belum waktunya.
                </div>
                <div v-else class="divide-y divide-slate-100">
                    <div
                        v-for="(row, index) in unrecorded"
                        :key="index"
                        class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-5"
                    >
                        <div class="min-w-0">
                            <p
                                class="flex flex-wrap items-center gap-1.5 text-sm font-semibold text-ink"
                            >
                                {{ row.teaching_group }}
                                <span
                                    class="chip !py-0.5 !text-[10px]"
                                    :class="row.is_custom ? 'chip-accent' : 'chip-neutral'"
                                    >{{ row.is_custom ? 'Khusus' : 'Umum' }}</span
                                >
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ row.teacher }} • {{ row.schedule }} WIB
                            </p>
                        </div>
                        <span class="chip chip-izin"
                            ><Users class="h-3 w-3" /> {{ row.students_count }} santri</span
                        >
                    </div>
                </div>
            </section>
        </div>

        <!-- Coordination notes -->
        <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,380px)_minmax(0,1fr)]">
            <form
                class="card card-pad h-fit space-y-3.5"
                :class="{ 'anim-shake': shake }"
                @submit.prevent="saveNote"
            >
                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <MessageSquarePlus class="h-4 w-4" :style="{ color: 'var(--accent)' }" />
                        Tambah Catatan Koordinasi
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Catatan untuk tim pengajar, akademik, dan supervisor lain.
                    </p>
                </div>

                <div
                    v-if="error"
                    class="anim-rise rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>

                <div>
                    <label class="label" for="note-title"
                        >Judul <span class="normal-case text-muted">(opsional)</span></label
                    >
                    <input
                        id="note-title"
                        v-model="form.title"
                        class="input"
                        maxlength="120"
                        placeholder="Contoh: Pengajar pengganti Halaqah Bilal"
                    />
                </div>
                <div>
                    <label class="label" for="note-content"
                        >Isi Catatan <span class="text-alfa">*</span></label
                    >
                    <textarea
                        id="note-content"
                        v-model="form.content"
                        class="textarea"
                        :class="{ 'field-error': error !== '' }"
                        rows="3"
                        maxlength="1000"
                        placeholder="Tuliskan koordinasi, tindak lanjut, atau pengingat…"
                    />
                </div>
                <div>
                    <label class="label" for="note-date">Tanggal Catatan</label>
                    <input id="note-date" v-model="form.note_date" type="date" class="input" />
                </div>

                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        :disabled="busy"
                        @click="((form.title = ''), (form.content = ''), (error = ''))"
                    >
                        Bersihkan
                    </button>
                    <button
                        type="submit"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="busy"
                    >
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" />
                        <Plus v-else class="h-4 w-4" /> Simpan Catatan
                    </button>
                </div>
            </form>

            <section>
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="section-title flex items-center gap-2">
                        <StickyNote class="h-4 w-4 text-muted" /> Papan Koordinasi ({{
                            notes.length
                        }})
                    </h2>
                </div>

                <div
                    v-if="notes.length === 0"
                    class="card px-4 py-10 text-center text-xs text-muted"
                >
                    Belum ada catatan koordinasi.
                </div>
                <div v-else v-stagger class="space-y-2.5">
                    <article v-for="note in notes" :key="note.id" class="card card-pad">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-ink">
                                    {{ note.title || 'Catatan Koordinasi' }}
                                </h3>
                                <p class="mt-0.5 text-[11px] text-muted">
                                    {{ formatDate(note.note_date) }} •
                                    {{ note.author ?? 'Supervisor' }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="btn btn-danger-soft btn-icon btn-motion shrink-0"
                                title="Hapus catatan"
                                aria-label="Hapus catatan"
                                @click="deleting = note"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-ink">
                            {{ note.content }}
                        </p>
                    </article>
                </div>
            </section>
        </div>

        <Modal
            :open="deleting !== null"
            title="Hapus Catatan Koordinasi"
            max-width="max-w-md"
            @close="deleting = null"
        >
            <p class="text-sm leading-relaxed text-ink">
                Hapus catatan <strong>{{ deleting?.title || 'ini' }}</strong>? Tindakan ini tidak
                dapat dibatalkan.
            </p>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="deleting = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-danger pair-item"
                        style="--pair-index: 1"
                        @click="confirmDelete"
                    >
                        <Trash2 class="h-4 w-4" /> Ya, Hapus
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
