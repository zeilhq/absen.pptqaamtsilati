<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    ArrowUpCircle,
    CheckCircle2,
    Clock,
    GraduationCap,
    Loader2,
    Save,
    Send,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import { formatDate } from '@/lib/format';
import adminRoutes from '@/routes/admin';
import akademikRoutes from '@/routes/akademik';

interface ChecklistItem {
    key: string;
    label: string;
    role: string;
    checked: boolean;
    editable: boolean;
}
interface Candidate {
    student_id: number;
    nis: string;
    name: string;
    from_academic_group: string | null;
    from_academic_group_id: number | null;
    level: string | null;
    to_academic_group: string;
    to_academic_group_id: number;
    destination_leader: string | null;
    checklist: ChecklistItem[];
    ready: boolean;
    promoted_at: string | null;
    admin_checked_at: string | null;
    leader_checked_at: string | null;
    notes: string | null;
    notified_at: string | null;
}
interface PromotedRow {
    id: number;
    student: string | null;
    nis: string | null;
    from: string | null;
    to: string | null;
    promoted_at: string | null;
    admin: string | null;
    leader: string | null;
    notified_at: string | null;
}

const props = defineProps<{
    year: number;
    scope: 'admin' | 'akademik';
    students: Candidate[];
    promoted: PromotedRow[];
    academicStats: Array<{ id: number; name: string; students: number; leader: string | null }>;
    yearlyStats: { year: number; candidates: number; ready: number; promoted: number };
}>();

const drafts = reactive<Record<number, { checklist: ChecklistItem[]; notes: string }>>({});
function syncDrafts(students: Candidate[]) {
    for (const key of Object.keys(drafts)) {
        delete drafts[Number(key)];
    }
    for (const student of students) {
        drafts[student.student_id] = {
            checklist: student.checklist.map((item) => ({ ...item })),
            notes: student.notes ?? '',
        };
    }
}
syncDrafts(props.students);
watch(
    () => props.students,
    (students) => syncDrafts(students),
);

const busyId = ref<number | null>(null);
const promotingId = ref<number | null>(null);

function updateUrl(studentId: number): string {
    return props.scope === 'admin'
        ? adminRoutes.promotions.update.url(studentId, { query: { year: props.year } })
        : akademikRoutes.promotions.update.url(studentId, { query: { year: props.year } });
}

function saveChecklist(student: Candidate) {
    const draft = drafts[student.student_id];
    if (!draft || busyId.value !== null) {
        return;
    }
    busyId.value = student.student_id;
    router.put(
        updateUrl(student.student_id),
        {
            checklist: draft.checklist.map((item) => ({ key: item.key, checked: item.checked })),
            notes: draft.notes || null,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                busyId.value = null;
            },
        },
    );
}

function promote(student: Candidate) {
    if (promotingId.value !== null) {
        return;
    }
    if (
        !window.confirm(
            `Pindahkan ${student.name} dari ${student.from_academic_group} ke ${student.to_academic_group}? Ketua Akademik tujuan akan diberi tahu.`,
        )
    ) {
        return;
    }
    promotingId.value = student.student_id;
    router.post(
        adminRoutes.promotions.promote.url(student.student_id, { query: { year: props.year } }),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                promotingId.value = null;
            },
        },
    );
}

const canEdit = (item: ChecklistItem) => item.editable;
</script>

<template>
    <AppShell
        title="Kenaikan Tingkat"
        :subtitle="`Checklist kesiapan Admin & Ketua Akademik • Tahun ${year}`"
    >
        <template #actions>
            <span class="chip chip-accent">{{
                scope === 'admin' ? 'Admin' : 'Ketua Akademik'
            }}</span>
        </template>

        <div class="space-y-4">
            <!-- Yearly stats -->
            <div class="grid gap-3 sm:grid-cols-4">
                <div class="card card-pad">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                        Kandidat {{ yearlyStats.year }}
                    </p>
                    <p class="mono mt-1 text-3xl font-extrabold text-ink">
                        {{ yearlyStats.candidates }}
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                        Siap Naik
                    </p>
                    <p class="mono mt-1 text-3xl font-extrabold text-hadir">
                        {{ yearlyStats.ready }}
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                        Sudah Pindah
                    </p>
                    <p
                        class="mono mt-1 text-3xl font-extrabold"
                        :style="{ color: 'var(--accent-ink)' }"
                    >
                        {{ yearlyStats.promoted }}
                    </p>
                </div>
                <div class="card card-pad">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                        Sebaran Akademik
                    </p>
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        <span
                            v-for="academic in academicStats"
                            :key="academic.id"
                            class="chip chip-neutral !text-[10px]"
                            >{{ academic.name }}: {{ academic.students }}</span
                        >
                    </div>
                </div>
            </div>

            <!-- Candidates -->
            <div
                v-if="students.length === 0"
                class="card flex flex-col items-center px-4 py-14 text-center"
            >
                <GraduationCap class="h-10 w-10 text-slate-300" />
                <p class="mt-2 text-sm font-semibold text-slate-600">
                    Tidak ada kandidat kenaikan tingkat untuk tahun ini.
                </p>
            </div>

            <article v-for="student in students" :key="student.student_id" class="card card-pad">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-ink">{{ student.name }}</h2>
                            <span class="mono text-[11px] text-slate-500">{{ student.nis }}</span>
                            <span v-if="student.ready" class="chip chip-ok !py-0.5 !text-[10px]"
                                ><CheckCircle2 class="h-3 w-3" /> Siap Naik Tingkat</span
                            >
                            <span v-else class="chip chip-warn !py-0.5 !text-[10px]"
                                ><Clock class="h-3 w-3" /> Checklist Belum Lengkap</span
                            >
                        </div>
                        <p class="mt-1 text-xs text-slate-600">
                            <strong>{{ student.from_academic_group }}</strong>
                            <span v-if="student.level"> ({{ student.level }})</span>
                            <ArrowUpCircle class="mx-1 inline h-3.5 w-3.5 text-slate-400" />
                            <strong>{{ student.to_academic_group }}</strong>
                            <span class="text-slate-500">
                                • Ketua tujuan:
                                {{ student.destination_leader || 'belum ditunjuk' }}</span
                            >
                        </p>
                    </div>
                    <span v-if="student.promoted_at" class="chip chip-ok"
                        >Dipindahkan {{ formatDate(student.promoted_at.slice(0, 10)) }}</span
                    >
                </div>

                <div class="mt-3 grid gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,240px)]">
                    <div class="space-y-1.5">
                        <label
                            v-for="(item, index) in drafts[student.student_id]?.checklist ?? []"
                            :key="item.key"
                            class="flex items-start gap-2 rounded-xl border border-line px-3 py-2 text-xs"
                            :class="item.checked ? 'bg-emerald-50/60' : 'bg-slate-50/60'"
                        >
                            <input
                                v-model="item.checked"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded accent-indigo-600"
                                :disabled="!canEdit(item)"
                            />
                            <span class="flex-1">
                                <span class="block font-semibold text-slate-700">{{
                                    item.label
                                }}</span>
                                <span class="text-[11px] text-slate-500"
                                    >{{
                                        item.role === 'admin'
                                            ? 'Diisi Admin'
                                            : 'Diisi Ketua Akademik'
                                    }}{{
                                        item.editable ? '' : ' • hanya bisa diisi perannya'
                                    }}</span
                                >
                            </span>
                            <span class="text-[10px] text-slate-400">#{{ index + 1 }}</span>
                        </label>
                        <div>
                            <label class="label" :for="`promo-notes-${student.student_id}`"
                                >Catatan (opsional)</label
                            >
                            <textarea
                                :id="`promo-notes-${student.student_id}`"
                                v-model="drafts[student.student_id].notes"
                                rows="2"
                                class="textarea"
                                maxlength="1000"
                            />
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <button
                            type="button"
                            class="btn btn-outline btn-motion"
                            :disabled="busyId !== null"
                            @click="saveChecklist(student)"
                        >
                            <Loader2
                                v-if="busyId === student.student_id"
                                class="h-4 w-4 anim-spin"
                            />
                            <Save v-else class="h-4 w-4" /> Simpan Checklist
                        </button>
                        <button
                            v-if="scope === 'admin'"
                            type="button"
                            class="btn btn-primary btn-motion"
                            :disabled="
                                !student.ready || promotingId !== null || !!student.promoted_at
                            "
                            @click="promote(student)"
                        >
                            <Loader2
                                v-if="promotingId === student.student_id"
                                class="h-4 w-4 anim-spin"
                            />
                            <Send v-else class="h-4 w-4" />
                            Pindahkan
                        </button>
                        <p class="text-[11px] leading-relaxed text-slate-500">
                            Checklist tersimpan otomatis per tahun. Tombol Pindahkan hanya aktif
                            bila semua item sudah dicentang; santri dipindah ke akademik tujuan dan
                            Ketua Akademik tujuan diberi notifikasi.
                        </p>
                        <p v-if="student.notified_at" class="text-[11px] text-hadir">
                            Notifikasi terkirim {{ formatDate(student.notified_at.slice(0, 10)) }}
                        </p>
                    </div>
                </div>
            </article>

            <!-- Promoted history -->
            <section v-if="promoted.length" class="card overflow-hidden">
                <div class="border-b border-line px-4 py-3">
                    <h2 class="section-title">Riwayat Kenaikan {{ year }}</h2>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Santri</th>
                                <th>Dari</th>
                                <th>Ke</th>
                                <th>Tanggal</th>
                                <th>Admin</th>
                                <th>Ketua Akademik</th>
                                <th>Notifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in promoted" :key="row.id">
                                <td>
                                    <p class="text-sm font-semibold text-ink">{{ row.student }}</p>
                                    <p class="mono text-[11px] text-slate-500">{{ row.nis }}</p>
                                </td>
                                <td class="text-xs text-slate-600">{{ row.from }}</td>
                                <td class="text-xs font-semibold text-slate-700">{{ row.to }}</td>
                                <td class="text-xs text-slate-500">
                                    {{
                                        row.promoted_at
                                            ? formatDate(row.promoted_at.slice(0, 10))
                                            : '—'
                                    }}
                                </td>
                                <td class="text-xs text-slate-500">{{ row.admin || '—' }}</td>
                                <td class="text-xs text-slate-500">{{ row.leader || '—' }}</td>
                                <td>
                                    <span
                                        class="chip !py-0.5 !text-[10px]"
                                        :class="row.notified_at ? 'chip-ok' : 'chip-neutral'"
                                        >{{ row.notified_at ? 'Terkirim' : 'Belum' }}</span
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppShell>
</template>
