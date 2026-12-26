<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    ChevronDown,
    KeyRound,
    Loader2,
    Pencil,
    Plus,
    Power,
    Search,
    ShieldCheck,
    Trash2,
    UserCheck,
    Users,
    XCircle,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import teacherRoutes from '@/routes/admin/teachers';

interface TeacherRow {
    id: number;
    name: string;
    username: string;
    email: string;
    role: string;
    role_label: string;
    is_active: boolean;
    wa_number: string | null;
    position: string | null;
    division: string | null;
    address: string | null;
    photo_url: string | null;
    teaching_groups_count: number;
    academic_groups_count: number;
    groups: Array<{ id: number; name: string }>;
    led_academic_groups: Array<{ id: number; name: string }>;
    academic_groups: Array<{ id: number; name: string }>;
}

interface PendingRegistration {
    id: number;
    name: string;
    username: string;
    email: string;
    google_email: string | null;
    google_avatar: string | null;
    wa_number: string | null;
    position: string | null;
    address: string | null;
    pending_note: string | null;
    created_at: string | null;
}

const props = defineProps<{
    teachers: TeacherRow[];
    pendingRegistrations?: PendingRegistration[];
    academics: Array<{ id: number; name: string }>;
    roleOptions: Array<{ value: string; label: string }>;
}>();

const verifyModal = reactive<{
    open: boolean;
    pending: PendingRegistration | null;
    mode: 'activate' | 'merge';
    role: string;
    academic_group_id: string;
    target_user_id: string;
    busy: boolean;
    error: string;
}>({
    open: false,
    pending: null,
    mode: 'activate',
    role: 'pengajar',
    academic_group_id: '',
    target_user_id: '',
    busy: false,
    error: '',
});

function openVerify(item: PendingRegistration) {
    verifyModal.pending = item;
    verifyModal.mode = 'activate';
    verifyModal.role = 'pengajar';
    verifyModal.academic_group_id = props.academics[0] ? String(props.academics[0].id) : '';
    verifyModal.target_user_id = '';
    verifyModal.error = '';
    verifyModal.open = true;
}

function submitVerify() {
    if (!verifyModal.pending || verifyModal.busy) {
        return;
    }
    if (verifyModal.mode === 'merge' && !verifyModal.target_user_id) {
        verifyModal.error = 'Pilih akun tujuan yang akan digabungkan.';
        return;
    }
    verifyModal.busy = true;
    verifyModal.error = '';
    router.post(
        `/admin/teachers/${verifyModal.pending.id}/approve-google`,
        {
            mode: verifyModal.mode,
            role: verifyModal.mode === 'activate' ? verifyModal.role : null,
            academic_group_id:
                verifyModal.mode === 'activate' && verifyModal.academic_group_id
                    ? Number(verifyModal.academic_group_id)
                    : null,
            target_user_id:
                verifyModal.mode === 'merge' ? Number(verifyModal.target_user_id) : null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                verifyModal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                verifyModal.error = Object.values(errors)[0] ?? 'Gagal memverifikasi pendaftaran.';
            },
            onFinish: () => {
                verifyModal.busy = false;
            },
        },
    );
}

function rejectPending(item: PendingRegistration) {
    if (!window.confirm(`Tolak dan hapus pendaftaran ${item.name} (${item.email})?`)) {
        return;
    }
    router.delete(`/admin/teachers/${item.id}/reject-google`, { preserveScroll: true });
}

const page = usePage();
const search = ref('');
const roleFilter = ref('');
const academicFilter = ref<string>('');

function syncAcademicFromUrl() {
    const query = page.url.split('?')[1] ?? '';
    const params = new URLSearchParams(query);
    const urlRole = params.get('role');
    if (urlRole === 'supervisor' || urlRole === 'admin') {
        roleFilter.value = urlRole;
        academicFilter.value = '';
        return;
    }
    roleFilter.value = '';
    const id = params.get('academic_group_id');
    academicFilter.value = id || (props.academics[0] ? String(props.academics[0].id) : '');
}
syncAcademicFromUrl();
watch(() => page.url, syncAcademicFromUrl);
const busy = ref(false);
const error = ref('');
const photoInput = ref<HTMLInputElement | null>(null);
const expandedId = ref<number | null>(null);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    const acId = academicFilter.value ? Number(academicFilter.value) : null;

    return props.teachers.filter((t) => {
        const matchQ =
            !q ||
            t.name.toLowerCase().includes(q) ||
            t.username.toLowerCase().includes(q) ||
            t.email.toLowerCase().includes(q) ||
            (t.division ?? '').toLowerCase().includes(q);
        const matchRole = !roleFilter.value || t.role === roleFilter.value;
        const matchAcademic =
            !acId ||
            t.academic_groups.some((a) => a.id === acId) ||
            t.led_academic_groups.some((a) => a.id === acId);
        return matchQ && matchRole && matchAcademic;
    });
});

const form = reactive<{
    open: boolean;
    id: number | null;
    name: string;
    username: string;
    email: string;
    role: string;
    wa_number: string;
    position: string;
    division: string;
    address: string;
    academic_group_id: string;
    is_active: boolean;
    password: string;
}>({
    open: false,
    id: null,
    name: '',
    username: '',
    email: '',
    role: 'pengajar',
    wa_number: '',
    position: '',
    division: '',
    address: '',
    academic_group_id: '',
    is_active: true,
    password: '',
});

const passwordForm = reactive<{
    open: boolean;
    teacher: TeacherRow | null;
    password: string;
    error: string;
}>({
    open: false,
    teacher: null,
    password: '',
    error: '',
});
const confirmDialog = reactive<{ open: boolean; teacher: TeacherRow | null }>({
    open: false,
    teacher: null,
});

function openForm(teacher?: TeacherRow) {
    error.value = '';
    form.id = teacher?.id ?? null;
    form.name = teacher?.name ?? '';
    form.username = teacher?.username ?? '';
    form.email = teacher?.email ?? '';
    form.role =
        teacher?.role ??
        (roleFilter.value === 'supervisor' || roleFilter.value === 'admin'
            ? roleFilter.value
            : 'pengajar');
    form.wa_number = teacher?.wa_number ?? '';
    form.position = teacher?.position ?? '';
    form.division = teacher?.division ?? '';
    form.address = teacher?.address ?? '';
    form.academic_group_id = teacher
        ? ''
        : academicFilter.value || (props.academics[0] ? String(props.academics[0].id) : '');
    form.is_active = teacher?.is_active ?? true;
    form.password = '';
    if (photoInput.value) {
        photoInput.value.value = '';
    }
    form.open = true;
}

async function compressToWebp(file: File, maxSize = 600, quality = 0.78): Promise<File> {
    if (!file.type.startsWith('image/')) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
        const width = Math.max(1, Math.round(bitmap.width * scale));
        const height = Math.max(1, Math.round(bitmap.height * scale));

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            bitmap.close();
            return file;
        }
        ctx.drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/webp', quality),
        );
        if (!blob) {
            return file;
        }

        const baseName = file.name.replace(/\.[^.]+$/, '') || 'photo';
        return new File([blob], `${baseName}.webp`, { type: 'image/webp' });
    } catch {
        return file;
    }
}

async function save() {
    if (busy.value) {
        return;
    }
    if (!form.id && form.password.length < 8) {
        error.value = 'Kata sandi minimal 8 karakter.';
        return;
    }
    busy.value = true;
    error.value = '';
    const data = new FormData();
    data.append('name', form.name);
    data.append('username', form.username);
    data.append('email', form.email);
    data.append('role', form.role);
    data.append('wa_number', form.wa_number);
    data.append('position', form.position);
    data.append('division', form.division);
    data.append('address', form.address);
    if (!form.id && form.academic_group_id) {
        data.append('academic_group_id', form.academic_group_id);
    }
    data.append('is_active', form.is_active ? '1' : '0');
    if (form.password) {
        data.append('password', form.password);
    }
    if (form.id) {
        data.append('_method', 'put');
    }
    const file = photoInput.value?.files?.[0];
    if (file) {
        data.append('photo', await compressToWebp(file));
    }
    router.post(form.id ? teacherRoutes.update.url(form.id) : teacherRoutes.store.url(), data, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.open = false;
        },
        onError: (errors: Record<string, string>) => {
            error.value = Object.values(errors)[0] ?? 'Gagal menyimpan akun.';
        },
        onFinish: () => {
            busy.value = false;
        },
    });
}

function openReset(teacher: TeacherRow) {
    passwordForm.teacher = teacher;
    passwordForm.password = '';
    passwordForm.error = '';
    passwordForm.open = true;
}

function resetPassword() {
    if (!passwordForm.teacher || passwordForm.password.length < 8) {
        passwordForm.error = 'Kata sandi minimal 8 karakter.';
        return;
    }
    router.put(
        teacherRoutes.resetPassword.url(passwordForm.teacher.id),
        { password: passwordForm.password },
        {
            preserveScroll: true,
            onSuccess: () => {
                passwordForm.open = false;
            },
            onError: (errors: Record<string, string>) => {
                passwordForm.error = Object.values(errors)[0] ?? 'Gagal mereset kata sandi.';
            },
        },
    );
}

function toggleActive(teacher: TeacherRow) {
    router.post(teacherRoutes.toggleActive.url(teacher.id), {}, { preserveScroll: true });
}

function confirmDelete() {
    const teacher = confirmDialog.teacher;
    confirmDialog.open = false;
    if (!teacher) {
        return;
    }
    router.delete(teacherRoutes.destroy.url(teacher.id), { preserveScroll: true });
}

const roleChip: Record<string, string> = {
    pengajar: 'chip-accent',
    akademik: 'chip-info',
    supervisor: 'chip-warn',
    admin: 'chip-neutral',
};
</script>

<template>
    <AppShell
        title="Daftar Pengurus"
        subtitle="Data pengajar, akademik, dan supervisor beserta akun login."
    >
        <template #actions>
            <button type="button" class="btn btn-primary btn-motion" @click="openForm()">
                <Plus class="h-4 w-4" /> Tambah Akun
            </button>
        </template>

        <!-- Pending Google Sign-Up Verification -->
        <section
            v-if="pendingRegistrations && pendingRegistrations.length > 0"
            class="card card-pad mb-4 space-y-3 border-izin/40"
        >
            <header class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="section-title flex items-center gap-2 text-ink">
                        <UserCheck class="h-4 w-4 text-izin" />
                        Pendaftaran Google Menunggu Verifikasi
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Tentukan role &amp; akademik untuk akun baru, atau gabungkan ke akun yang
                        sudah ada.
                    </p>
                </div>
                <span class="chip chip-izin text-[11px]">
                    {{ pendingRegistrations.length }} menunggu
                </span>
            </header>

            <div class="grid gap-2.5 md:grid-cols-2">
                <div
                    v-for="item in pendingRegistrations"
                    :key="item.id"
                    class="flex flex-col justify-between gap-3 rounded-[14px] border border-line bg-[color:var(--surface-2)] p-3.5"
                >
                    <div class="flex items-start gap-3">
                        <img
                            v-if="item.google_avatar"
                            :src="item.google_avatar"
                            :alt="item.name"
                            class="h-10 w-10 shrink-0 rounded-full object-cover ring-1 ring-line"
                        />
                        <div
                            v-else
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-sm font-bold text-ink ring-1 ring-line"
                        >
                            {{ item.name.slice(0, 1).toUpperCase() }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ item.name }}</p>
                            <p class="mono truncate text-xs text-muted">
                                {{ item.google_email ?? item.email }}
                            </p>
                            <p v-if="item.wa_number" class="mono mt-0.5 text-[11px] text-muted">
                                WA: {{ item.wa_number }}
                            </p>
                            <p v-if="item.position" class="mt-0.5 text-[11px] text-ink">
                                {{ item.position }}
                            </p>
                            <p v-if="item.pending_note" class="mt-1 text-[11px] text-muted">
                                Catatan: "{{ item.pending_note }}"
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="btn btn-outline !h-8 !px-2.5 text-xs !text-alfa"
                            @click="rejectPending(item)"
                        >
                            <XCircle class="h-3.5 w-3.5" /> Tolak
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary !h-8 !px-3 text-xs"
                            @click="openVerify(item)"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" /> Verifikasi
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <div class="mb-3 flex flex-wrap items-center gap-2">
            <div class="relative min-w-[220px] flex-1 sm:max-w-sm">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted"
                />
                <input
                    v-model="search"
                    type="search"
                    class="input h-[40px] !pl-9"
                    placeholder="Cari nama, username, divisi…"
                    aria-label="Cari akun"
                />
            </div>
            <span class="chip chip-neutral mono ml-auto text-[11px]"
                >{{ filtered.length }} dari {{ teachers.length }} akun</span
            >
        </div>

        <div class="space-y-3">
            <div
                v-if="filtered.length === 0"
                class="card flex flex-col items-center px-4 py-14 text-center"
            >
                <ShieldCheck class="h-10 w-10 text-muted opacity-60" />
                <p class="mt-2 text-sm font-semibold text-ink">Tidak ada akun ditemukan</p>
                <p class="mt-0.5 text-xs text-muted">
                    Coba ubah kata kunci pencarian atau filter di atas.
                </p>
            </div>
            <article
                v-for="teacher in filtered"
                :key="teacher.id"
                class="card card-pad transition-colors hover:border-[color:var(--ink)]/15"
            >
                <div class="flex flex-wrap items-start gap-4">
                    <img
                        v-if="teacher.photo_url"
                        :src="teacher.photo_url"
                        :alt="teacher.name"
                        class="h-14 w-14 rounded-2xl object-cover"
                    />
                    <div
                        v-else
                        class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[color:var(--surface-2)] text-base font-bold text-muted"
                    >
                        {{ teacher.name.slice(0, 2).toUpperCase() }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-ink">{{ teacher.name }}</h2>
                            <span
                                class="chip !py-0.5 !text-[10px]"
                                :class="roleChip[teacher.role] ?? 'chip-neutral'"
                                >{{ teacher.role_label }}</span
                            >
                            <span
                                class="chip !py-0.5 !text-[10px]"
                                :class="teacher.is_active ? 'chip-ok' : 'chip-neutral'"
                                >{{ teacher.is_active ? 'Aktif' : 'Nonaktif' }}</span
                            >
                        </div>
                        <p class="mono mt-1 text-xs text-muted">
                            @{{ teacher.username }} • {{ teacher.email }}
                        </p>
                        <p class="mt-1 text-xs text-muted">
                            <span class="font-semibold text-ink">{{
                                teacher.position || 'Pengajar'
                            }}</span>
                            <span v-if="teacher.division"> • {{ teacher.division }}</span>
                            <span v-if="teacher.wa_number"> • WA +{{ teacher.wa_number }}</span>
                        </p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]">
                            <span
                                v-for="g in teacher.led_academic_groups"
                                :key="`led-${g.id}`"
                                class="chip chip-info !py-0.5 !text-[10px]"
                                >Ketua {{ g.name }}</span
                            >
                            <span
                                v-for="g in teacher.groups"
                                :key="`grp-${g.id}`"
                                class="chip chip-neutral !py-0.5 !text-[10px]"
                                >{{ g.name }}</span
                            >
                        </div>
                    </div>

                    <div
                        class="flex w-full flex-row flex-wrap items-center justify-start gap-1.5 border-t border-line pt-3 sm:w-40 sm:flex-col sm:items-stretch sm:border-t-0 sm:border-l sm:pt-0 sm:pl-4"
                    >
                        <button
                            type="button"
                            class="btn btn-outline btn-sm btn-motion justify-start sm:w-full"
                            @click="openReset(teacher)"
                        >
                            <KeyRound class="h-3.5 w-3.5" /> Reset Sandi
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline btn-sm btn-motion justify-start sm:w-full"
                            @click="toggleActive(teacher)"
                        >
                            <Power class="h-3.5 w-3.5" />
                            {{ teacher.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline btn-sm btn-motion justify-start sm:w-full"
                            @click="openForm(teacher)"
                        >
                            <Pencil class="h-3.5 w-3.5" /> Edit
                        </button>
                        <button
                            type="button"
                            class="btn btn-danger-soft btn-sm btn-motion justify-start sm:w-full"
                            @click="
                                ((confirmDialog.teacher = teacher), (confirmDialog.open = true))
                            "
                        >
                            <Trash2 class="h-3.5 w-3.5" /> Hapus
                        </button>
                    </div>
                </div>

            </article>
        </div>

        <!-- Account form -->
        <Modal
            :open="form.open"
            :title="form.id ? 'Edit Akun' : 'Tambah Akun'"
            max-width="max-w-2xl"
            @close="form.open = false"
        >
            <form class="space-y-3" @submit.prevent="save">
                <div
                    v-if="error"
                    class="rounded-xl border border-alfa/30 bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>
                <div
                    class="grid gap-3"
                    :class="
                        roleFilter !== 'admin' && roleFilter !== 'supervisor'
                            ? 'sm:grid-cols-2'
                            : 'grid-cols-1'
                    "
                >
                    <div>
                        <label class="label" for="tc-name">Nama Lengkap</label>
                        <input
                            id="tc-name"
                            v-model="form.name"
                            class="input"
                            required
                            maxlength="120"
                        />
                    </div>
                    <div v-if="roleFilter !== 'admin' && roleFilter !== 'supervisor'">
                        <label class="label" for="tc-role">Peran di Akademik</label>
                        <select id="tc-role" v-model="form.role" class="select">
                            <option value="pengajar">Pengajar</option>
                            <option value="akademik">Ketua Akademik</option>
                        </select>
                    </div>
                </div>
                <div v-if="!form.id && (form.role === 'pengajar' || form.role === 'akademik')">
                    <label class="label" for="tc-academic">Akademik</label>
                    <select id="tc-academic" v-model="form.academic_group_id" class="select">
                        <option value="">Pilih akademik…</option>
                        <option v-for="ac in academics" :key="ac.id" :value="String(ac.id)">
                            {{ ac.name }}
                        </option>
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="tc-username">Username</label>
                        <input
                            id="tc-username"
                            v-model="form.username"
                            class="input"
                            required
                            maxlength="50"
                            placeholder="tanpa spasi"
                        />
                    </div>
                    <div>
                        <label class="label" for="tc-email">Email</label>
                        <input
                            id="tc-email"
                            v-model="form.email"
                            type="email"
                            class="input"
                            required
                            maxlength="150"
                        />
                    </div>
                </div>
                <div>
                    <label class="label" for="tc-wa">Nomor WhatsApp</label>
                    <input
                        id="tc-wa"
                        v-model="form.wa_number"
                        class="input mono"
                        maxlength="20"
                        placeholder="081234567890"
                        inputmode="tel"
                    />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="tc-pass">{{
                            form.id ? 'Kata Sandi Baru (opsional)' : 'Kata Sandi'
                        }}</label>
                        <input
                            id="tc-pass"
                            v-model="form.password"
                            type="password"
                            class="input"
                            :required="!form.id"
                            minlength="8"
                            autocomplete="new-password"
                            :placeholder="
                                form.id ? 'Biarkan kosong bila tidak diubah' : 'Minimal 8 karakter'
                            "
                        />
                    </div>
                    <div>
                        <label class="label" for="tc-photo">Foto (opsional)</label>
                        <input
                            id="tc-photo"
                            ref="photoInput"
                            type="file"
                            accept="image/*"
                            class="input !py-1.5 text-xs"
                        />
                    </div>
                </div>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-ink">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-4 w-4 rounded accent-[var(--accent)]"
                    />
                    Akun aktif (dapat login)
                </label>
            </form>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="form.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="busy"
                        @click="save"
                    >
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Reset password -->
        <Modal
            :open="passwordForm.open"
            :title="`Reset Kata Sandi — ${passwordForm.teacher?.name ?? ''}`"
            max-width="max-w-md"
            @close="passwordForm.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="passwordForm.error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    {{ passwordForm.error }}
                </div>
                <div>
                    <label class="label" for="rp-pass">Kata Sandi Baru</label>
                    <input
                        id="rp-pass"
                        v-model="passwordForm.password"
                        type="password"
                        class="input"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                    />
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="passwordForm.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        @click="resetPassword"
                    >
                        <KeyRound class="h-4 w-4" /> Reset Sandi
                    </button>
                </div>
            </template>
        </Modal>

        <Modal
            :open="verifyModal.open"
            title="Verifikasi Pendaftaran Google"
            max-width="max-w-lg"
            @close="verifyModal.open = false"
        >
            <div v-if="verifyModal.pending" class="space-y-4">
                <div
                    class="rounded-[12px] border border-line bg-[color:var(--surface-2)] p-3 text-xs"
                >
                    <p class="font-semibold text-ink">{{ verifyModal.pending.name }}</p>
                    <p class="mono text-muted">
                        {{ verifyModal.pending.google_email ?? verifyModal.pending.email }} ·
                        @{{ verifyModal.pending.username }}
                    </p>
                    <p v-if="verifyModal.pending.wa_number" class="mono mt-0.5 text-muted">
                        WA: {{ verifyModal.pending.wa_number }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        class="btn !justify-center text-xs"
                        :class="verifyModal.mode === 'activate' ? 'btn-primary' : 'btn-outline'"
                        @click="verifyModal.mode = 'activate'"
                    >
                        Aktifkan Akun Baru
                    </button>
                    <button
                        type="button"
                        class="btn !justify-center text-xs"
                        :class="verifyModal.mode === 'merge' ? 'btn-primary' : 'btn-outline'"
                        @click="verifyModal.mode = 'merge'"
                    >
                        Gabungkan ke Akun Ada
                    </button>
                </div>

                <div v-if="verifyModal.mode === 'activate'" class="space-y-3">
                    <div>
                        <label class="label" for="verify-role">Role Akun</label>
                        <select id="verify-role" v-model="verifyModal.role" class="select">
                            <option v-for="r in roleOptions" :key="r.value" :value="r.value">
                                {{ r.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="verify-academic">Akademik (opsional)</label>
                        <select
                            id="verify-academic"
                            v-model="verifyModal.academic_group_id"
                            class="select"
                        >
                            <option value="">— Belum ditempatkan —</option>
                            <option v-for="ac in academics" :key="ac.id" :value="String(ac.id)">
                                {{ ac.name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div v-else class="space-y-2">
                    <label class="label" for="verify-target">Pilih Akun Tujuan</label>
                    <select
                        id="verify-target"
                        v-model="verifyModal.target_user_id"
                        class="select"
                    >
                        <option value="">— Pilih pengguna —</option>
                        <option v-for="t in teachers" :key="t.id" :value="String(t.id)">
                            {{ t.name }} ({{ t.role_label }} · {{ t.email }})
                        </option>
                    </select>
                    <p class="text-[11px] text-muted">
                        Google ID &amp; email dari pendaftaran ini akan dipindahkan ke akun yang
                        dipilih, lalu data pendaftaran sementara akan dihapus.
                    </p>
                </div>

                <p
                    v-if="verifyModal.error"
                    class="flex items-center gap-1.5 text-xs font-medium text-alfa"
                >
                    <AlertCircle class="h-3.5 w-3.5 shrink-0" /> {{ verifyModal.error }}
                </p>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="verifyModal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="verifyModal.busy"
                        @click="submitVerify"
                    >
                        <Loader2 v-if="verifyModal.busy" class="h-4 w-4 anim-spin" />
                        <CheckCircle2 v-else class="h-4 w-4" />
                        {{
                            verifyModal.mode === 'merge'
                                ? 'Gabungkan Akun'
                                : 'Verifikasi & Aktifkan'
                        }}
                    </button>
                </div>
            </template>
        </Modal>

        <Modal
            :open="confirmDialog.open"
            title="Hapus Akun"
            max-width="max-w-md"
            @close="confirmDialog.open = false"
        >
            <p class="text-sm leading-relaxed text-ink">
                Hapus akun <strong>{{ confirmDialog.teacher?.name }}</strong>? Akun yang masih
                terhubung dengan kelompok atau absensi tidak dapat dihapus — nonaktifkan saja.
            </p>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="confirmDialog.open = false"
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
