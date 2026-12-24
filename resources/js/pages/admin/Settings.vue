<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    CalendarDays,
    ClipboardCheck,
    GraduationCap,
    Layers,
    Loader2,
    Pencil,
    Plus,
    ShieldCheck,
    Trash2,
} from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import Modal from '@/components/Modal.vue';
import groupRoutes from '@/routes/admin/groups';

interface RequirementItem {
    key: string;
    label: string;
    role: 'admin' | 'leader';
}

interface AcademicRow {
    id: number;
    name: string;
    code: string | null;
    description: string | null;
    leader_id: number | null;
    leader: string | null;
    sort_order: number | null;
    teaching_groups_count: number;
    students_count: number;
    promotion_requirements?: RequirementItem[];
    test_input_teacher_ids?: number[];
    test_input_teachers?: Array<{ id: number; name: string }>;
}

interface RoleRow {
    value: string;
    label: string;
    count: number;
    description: string;
}

interface MenuPermissionItem {
    key: string;
    label: string;
    allowed: boolean;
}

interface MenuPermissionUser {
    id: number;
    name: string;
    role: string;
    overrides: Record<string, boolean>;
}

const props = defineProps<{
    defaultRequirements?: RequirementItem[];
    roles: RoleRow[];
    academics: AcademicRow[];
    leaders: Array<{ id: number; name: string }>;
    teachers?: Array<{ id: number; name: string }>;
    menuPermissions: {
        roles: Record<string, MenuPermissionItem[]>;
        users: MenuPermissionUser[];
    };
}>();

/* Hijri date adjustment */
const hijriOffset = ref<number>(0);
const hijriSavedNotice = ref(false);

try {
    const saved = Number(localStorage.getItem('pptqa-hijri-offset') ?? 0);
    if (Number.isFinite(saved) && saved >= -2 && saved <= 2) {
        hijriOffset.value = saved;
    }
} catch {
    // ignore storage errors
}

const previewHijri = computed(() => {
    const adjusted = new Date();
    adjusted.setDate(adjusted.getDate() + hijriOffset.value);
    try {
        return new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(adjusted);
    } catch {
        return new Intl.DateTimeFormat('id-ID-u-ca-islamic', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(adjusted);
    }
});

function setHijriOffset(val: number) {
    hijriOffset.value = val;
    try {
        localStorage.setItem('pptqa-hijri-offset', String(val));
        window.dispatchEvent(new CustomEvent('pptqa-hijri-changed', { detail: val }));
    } catch {
        // ignore storage errors
    }
    hijriSavedNotice.value = true;
    window.setTimeout(() => {
        hijriSavedNotice.value = false;
    }, 2000);
}

/* Academic CRUD */
const busy = ref(false);
const error = ref('');
const form = reactive<{
    open: boolean;
    id: number | null;
    name: string;
    code: string;
    description: string;
    leader_id: string;
}>({
    open: false,
    id: null,
    name: '',
    code: '',
    description: '',
    leader_id: '',
});

function openForm(academic?: AcademicRow) {
    error.value = '';
    form.id = academic?.id ?? null;
    form.name = academic?.name ?? '';
    form.code = academic?.code ?? '';
    form.description = academic?.description ?? '';
    form.leader_id = academic?.leader_id ? String(academic.leader_id) : '';
    form.open = true;
}

function saveAcademic() {
    if (busy.value) {
        return;
    }
    busy.value = true;
    error.value = '';
    const existing = form.id ? props.academics.find((a) => a.id === form.id) : null;
    const payload = {
        name: form.name,
        code: form.code || null,
        description: form.description || null,
        leader_id: form.leader_id || null,
        promotion_requirements: existing?.promotion_requirements?.length
            ? existing.promotion_requirements
            : null,
    };
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.open = false;
        },
        onError: (errors: Record<string, string>) => {
            error.value = Object.values(errors)[0] ?? 'Gagal menyimpan akademik.';
        },
        onFinish: () => {
            busy.value = false;
        },
    };
    if (form.id) {
        router.put(groupRoutes.academic.update.url(form.id), payload, options);
    } else {
        router.post(groupRoutes.academic.store.url(), payload, options);
    }
}

/* Promotion requirements modal */
const reqModal = reactive<{
    open: boolean;
    academic: AcademicRow | null;
    items: RequirementItem[];
    newLabel: string;
    newRole: 'admin' | 'leader';
    busy: boolean;
    error: string;
}>({
    open: false,
    academic: null,
    items: [],
    newLabel: '',
    newRole: 'admin',
    busy: false,
    error: '',
});

function openReqModal(academic: AcademicRow) {
    reqModal.academic = academic;
    const source = academic.promotion_requirements?.length
        ? academic.promotion_requirements
        : (props.defaultRequirements ?? []);
    reqModal.items = source.map((item) => ({ ...item }));
    reqModal.newLabel = '';
    reqModal.newRole = 'admin';
    reqModal.error = '';
    reqModal.open = true;
}

function resetReqToDefault() {
    reqModal.items = (props.defaultRequirements ?? []).map((item) => ({ ...item }));
}

function addReqItem() {
    const label = reqModal.newLabel.trim();
    if (!label) {
        return;
    }
    const slug = label
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_|_$/g, '')
        .slice(0, 40);
    reqModal.items.push({
        key: `${slug || 'syarat'}_${Date.now().toString(36)}`,
        label,
        role: reqModal.newRole,
    });
    reqModal.newLabel = '';
}

function removeReqItem(index: number) {
    reqModal.items.splice(index, 1);
}

function saveRequirements() {
    const academic = reqModal.academic;
    if (!academic || reqModal.busy) {
        return;
    }
    reqModal.busy = true;
    reqModal.error = '';
    router.put(
        groupRoutes.academic.update.url(academic.id),
        {
            name: academic.name,
            code: academic.code || null,
            description: academic.description || null,
            leader_id: academic.leader_id || null,
            promotion_requirements: reqModal.items.length > 0 ? reqModal.items : null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                reqModal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                reqModal.error = Object.values(errors)[0] ?? 'Gagal menyimpan persyaratan lulus.';
            },
            onFinish: () => {
                reqModal.busy = false;
            },
        },
    );
}

function deleteAcademic(academic: AcademicRow) {
    if (window.confirm(`Hapus akademik "${academic.name}"?`)) {
        router.delete(groupRoutes.academic.destroy.url(academic.id), { preserveScroll: true });
    }
}

/* Test input permission modal */
const testPermModal = reactive<{
    open: boolean;
    academic: AcademicRow | null;
    selectedIds: number[];
    busy: boolean;
    error: string;
}>({
    open: false,
    academic: null,
    selectedIds: [],
    busy: false,
    error: '',
});

function openTestPermModal(academic: AcademicRow) {
    testPermModal.academic = academic;
    testPermModal.selectedIds = [...(academic.test_input_teacher_ids ?? [])];
    testPermModal.error = '';
    testPermModal.open = true;
}

function toggleTestPermTeacher(id: number) {
    testPermModal.selectedIds = testPermModal.selectedIds.includes(id)
        ? testPermModal.selectedIds.filter((item) => item !== id)
        : [...testPermModal.selectedIds, id];
}

function saveTestPermissions() {
    const academic = testPermModal.academic;
    if (!academic || testPermModal.busy) {
        return;
    }
    testPermModal.busy = true;
    testPermModal.error = '';
    router.put(
        `/admin/settings/academics/${academic.id}/test-permissions`,
        {
            teacher_ids: testPermModal.selectedIds,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                testPermModal.open = false;
            },
            onError: (errors: Record<string, string>) => {
                testPermModal.error =
                    Object.values(errors)[0] ?? 'Gagal menyimpan izin pengajar input tes.';
            },
            onFinish: () => {
                testPermModal.busy = false;
            },
        },
    );
}

const offsets = [-2, -1, 0, 1, 2];

const roleMenuPermissions = reactive<Record<string, Record<string, boolean>>>(
    Object.fromEntries(
        Object.entries(props.menuPermissions.roles).map(([role, items]) => [
            role,
            Object.fromEntries(items.map((item) => [item.key, item.allowed])),
        ]),
    ),
);

const expandedPermissionRole = ref<string | null>(null);
const rolePermissionModal = ref<{ open: boolean; role: string | null }>({
    open: false,
    role: null,
});
const userPermissionModal = ref<{ open: boolean; user: MenuPermissionUser | null }>({
    open: false,
    user: null,
});

function togglePermissionRole(role: string) {
    expandedPermissionRole.value = expandedPermissionRole.value === role ? null : role;
}

function openRolePermission(role: string) {
    rolePermissionModal.value = { open: true, role };
}

function openUserPermission(user: MenuPermissionUser) {
    userPermissionModal.value = { open: true, user };
}

function saveRoleMenuPermissions(role: string) {
    router.put('/admin/settings/menu-permissions', {
        role,
        permissions: roleMenuPermissions[role],
    }, { preserveScroll: true });
}

function saveUserMenuPermissions(user: MenuPermissionUser) {
    router.put(`/admin/settings/users/${user.id}/menu-permissions`, {
        overrides: user.overrides,
    }, { preserveScroll: true });
}

function setUserMenuOverride(user: MenuPermissionUser, key: string, event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    if (value === 'inherit') {
        delete user.overrides[key];
    } else {
        user.overrides[key] = value === 'allow';
    }
}

function overrideValue(user: MenuPermissionUser, key: string): string {
    if (!(key in user.overrides)) {
        return 'inherit';
    }

    return user.overrides[key] ? 'allow' : 'deny';
}
</script>

<template>
    <AppShell
        title="Pengaturan"
        subtitle="Kelola daftar akademik (asrama) dan penyesuaian kalender Hijriah."
        :show-period="false"
    >
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(280px,1fr)]">
            <!-- Academic management -->
            <section class="card card-pad space-y-4">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2
                            class="font-display flex items-center gap-2 text-base font-bold text-ink"
                        >
                            <Layers class="h-4 w-4 text-muted" /> Daftar Akademik (Asrama)
                        </h2>
                        <p class="mt-0.5 text-xs text-muted">
                            Perubahan di sini otomatis memperbarui slider & sub-menu di seluruh
                            aplikasi.
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" @click="openForm()">
                        <Plus class="h-3.5 w-3.5" /> Tambah Akademik
                    </button>
                </header>

                <div
                    v-if="academics.length === 0"
                    class="rounded-[12px] border border-line bg-[color:var(--surface-2)] py-10 text-center text-xs text-muted"
                >
                    Belum ada akademik. Klik <strong>Tambah Akademik</strong> untuk menambahkan.
                </div>

                <div v-else class="divide-y divide-[color:var(--line)]">
                    <div
                        v-for="academic in academics"
                        :key="academic.id"
                        class="flex flex-wrap items-center justify-between gap-3 py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold text-ink">{{ academic.name }}</p>
                                <span
                                    v-if="academic.code"
                                    class="chip chip-neutral mono !px-2 !py-0.5 !text-[10px]"
                                >
                                    {{ academic.code }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-muted">
                                Ketua: {{ academic.leader || '—' }} •
                                {{ academic.students_count }} santri •
                                {{ academic.teaching_groups_count }} kelompok
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button
                                type="button"
                                class="btn btn-outline btn-sm"
                                @click="openForm(academic)"
                            >
                                <Pencil class="h-3.5 w-3.5" /> Edit
                            </button>
                            <button
                                type="button"
                                class="btn btn-danger-soft btn-sm"
                                :aria-label="`Hapus ${academic.name}`"
                                @click="deleteAcademic(academic)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Hijri date offset adjustment -->
            <section class="card card-pad space-y-4">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-base font-bold text-ink">
                        <CalendarDays class="h-4 w-4 text-muted" /> Penyesuaian Tanggal Hijriah
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Sesuaikan selisih hari jika penetapan tanggal Hijriah berbeda dari kalender
                        bawaan browser.
                    </p>
                </div>

                <div class="rounded-[12px] border border-line bg-[color:var(--surface-2)] p-4">
                    <p class="text-[11px] font-semibold text-muted uppercase">Pratinjau Hari Ini</p>
                    <p class="font-display mt-1 text-xl font-bold text-ink">{{ previewHijri }}</p>
                    <p class="mono mt-1 text-xs text-muted">
                        Penyesuaian: {{ hijriOffset > 0 ? `+${hijriOffset}` : hijriOffset }} hari
                    </p>
                </div>

                <div class="grid grid-cols-5 gap-1.5">
                    <button
                        v-for="val in offsets"
                        :key="val"
                        type="button"
                        class="flex h-10 cursor-pointer items-center justify-center rounded-[10px] border text-xs font-bold transition-colors"
                        :style="
                            hijriOffset === val
                                ? {
                                      background: 'var(--accent)',
                                      color: 'var(--accent-ink)',
                                      borderColor: 'var(--accent)',
                                  }
                                : undefined
                        "
                        :class="
                            hijriOffset !== val &&
                            'border-line bg-[color:var(--surface-2)] text-muted hover:text-ink'
                        "
                        @click="setHijriOffset(val)"
                    >
                        {{ val > 0 ? `+${val}` : val }}
                    </button>
                </div>

                <p v-if="hijriSavedNotice" class="text-xs font-semibold text-hadir">
                    Tersimpan! Tanggal Hijriah di header langsung diperbarui.
                </p>
            </section>
        </div>

        <!-- Pengaturan Lulus / Persyaratan Kenaikan Tingkat (tabel terpisah) -->
        <section class="card mt-4 overflow-hidden">
            <header
                class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3.5 sm:px-5"
            >
                <div>
                    <h2 class="font-display flex items-center gap-2 text-base font-bold text-ink">
                        <GraduationCap class="h-4 w-4 text-muted" /> Pengaturan Lulus & Kenaikan
                        Tingkat
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Atur daftar persyaratan kenaikan tingkat masing-masing akademik.
                    </p>
                </div>
            </header>
            <div v-if="academics.length === 0" class="px-4 py-10 text-center text-xs text-muted">
                Belum ada akademik.
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Akademik</th>
                            <th>Persyaratan Lulus / Naik</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="academic in academics" :key="`req-${academic.id}`">
                            <td class="font-bold whitespace-nowrap text-ink">
                                {{ academic.name }}
                            </td>
                            <td>
                                <div
                                    v-if="academic.promotion_requirements?.length"
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <span
                                        v-for="req in academic.promotion_requirements"
                                        :key="req.key"
                                        class="chip chip-neutral !px-2 !py-0.5 !text-[11px]"
                                    >
                                        {{ req.label }}
                                        <span class="ml-1 opacity-60">
                                            ({{ req.role === 'admin' ? 'Admin' : 'Ketua' }})
                                        </span>
                                    </span>
                                </div>
                                <span v-else class="text-xs text-muted">
                                    Menggunakan 4 syarat default
                                </span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    @click="openReqModal(academic)"
                                >
                                    <Pencil class="h-3.5 w-3.5" /> Atur Syarat
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Pengaturan Pengajar yang Diizinkan Input Tes -->
        <section class="card mt-4 overflow-hidden">
            <header
                class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3.5 sm:px-5"
            >
                <div>
                    <h2 class="font-display flex items-center gap-2 text-base font-bold text-ink">
                        <ClipboardCheck class="h-4 w-4 text-muted" /> Pengajar Diizinkan Input Tes
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Pilih pengajar yang diberikan akses menginput hasil tes santri di tiap
                        akademik.
                    </p>
                </div>
            </header>
            <div v-if="academics.length === 0" class="px-4 py-10 text-center text-xs text-muted">
                Belum ada akademik.
            </div>
            <div v-else class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Akademik</th>
                            <th>Pengajar yang Diizinkan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="academic in academics" :key="`tperm-${academic.id}`">
                            <td class="font-bold whitespace-nowrap text-ink">
                                {{ academic.name }}
                            </td>
                            <td>
                                <div
                                    v-if="academic.test_input_teachers?.length"
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <span
                                        v-for="t in academic.test_input_teachers"
                                        :key="t.id"
                                        class="chip chip-hadir !px-2 !py-0.5 !text-[11px]"
                                    >
                                        {{ t.name }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-muted">
                                    Belum ada pengajar yang diizinkan (hanya Admin, Supervisor &
                                    Ketua Akademik).
                                </span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    @click="openTestPermModal(academic)"
                                >
                                    <Pencil class="h-3.5 w-3.5" /> Atur Pengajar
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Pengaturan Daftar Grup Pengurus -->
        <section class="card card-pad mt-4 space-y-4">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-base font-bold text-ink">
                        <ShieldCheck class="h-4 w-4 text-muted" /> Pengaturan Daftar Grup Pengurus
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Pilih role untuk melihat akun, lalu buka nama akun untuk mengatur permission
                        menu dashboard.
                    </p>
                </div>
                <Link href="/admin/groups" class="btn btn-primary btn-sm">
                    <Plus class="h-3.5 w-3.5" /> Kelola Grup
                </Link>
            </header>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="role in roles"
                    :key="role.value"
                    v-show="['supervisor', 'akademik', 'pengajar'].includes(role.value)"
                    class="rounded-[14px] border border-line bg-[color:var(--surface-2)] p-4"
                >
                    <button
                        type="button"
                        class="flex w-full items-center justify-between gap-2 text-left"
                        @click="togglePermissionRole(role.value)"
                    >
                        <span class="font-display text-sm font-bold text-ink">
                            {{ role.label }}
                        </span>
                        <span class="chip chip-neutral mono !px-2 !py-0.5 !text-[10px]">
                            {{ role.count }} akun
                        </span>
                    </button>
                    <div v-if="expandedPermissionRole === role.value" class="mt-3 space-y-2 border-t border-line pt-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] text-muted">Nama akun</span>
                            <button type="button" class="btn btn-outline btn-sm" @click="openRolePermission(role.value)">
                                Permission role
                            </button>
                        </div>
                        <button
                            v-for="user in props.menuPermissions.users.filter((item) => item.role === role.value)"
                            :key="user.id"
                            type="button"
                            class="block w-full rounded-[10px] border border-line px-3 py-2 text-left text-xs font-semibold text-ink hover:border-accent"
                            @click="openUserPermission(user)"
                        >
                            {{ user.name }}
                        </button>
                        <p
                            v-if="!props.menuPermissions.users.some((item) => item.role === role.value)"
                            class="text-xs text-muted"
                        >
                            Belum ada akun aktif.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <Modal
            :open="rolePermissionModal.open"
            :title="
                rolePermissionModal.role
                    ? `Permission Role ${roles.find((item) => item.value === rolePermissionModal.role)?.label ?? rolePermissionModal.role}`
                    : 'Permission Role'
            "
            @close="rolePermissionModal.open = false"
        >
            <div v-if="rolePermissionModal.role" class="space-y-3">
                <label
                    v-for="item in props.menuPermissions.roles[rolePermissionModal.role]"
                    :key="item.key"
                    class="flex items-center gap-2 rounded-[10px] border border-line px-3 py-2 text-sm text-muted"
                >
                    <input v-model="roleMenuPermissions[rolePermissionModal.role][item.key]" type="checkbox" />
                    {{ item.label }}
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn btn-outline" @click="rolePermissionModal.open = false">
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary"
                        @click="
                            saveRoleMenuPermissions(rolePermissionModal.role!);
                            rolePermissionModal.open = false;
                        "
                    >
                        Simpan Permission
                    </button>
                </div>
            </div>
        </Modal>

        <Modal
            :open="userPermissionModal.open"
            :title="userPermissionModal.user ? `Permission ${userPermissionModal.user.name}` : 'Permission Akun'"
            @close="userPermissionModal.open = false"
        >
            <div v-if="userPermissionModal.user" class="space-y-3">
                <p class="text-xs text-muted">
                    Pilih <strong>Ikuti role</strong>, <strong>Izinkan</strong>, atau
                    <strong>Tolak</strong> untuk setiap menu.
                </p>
                <div
                    v-for="item in props.menuPermissions.roles[userPermissionModal.user.role]"
                    :key="item.key"
                    class="grid grid-cols-[minmax(0,1fr)_140px] items-center gap-2 rounded-[10px] border border-line px-3 py-2"
                >
                    <span class="text-sm text-muted">{{ item.label }}</span>
                    <select
                        class="select !py-1.5"
                        :value="overrideValue(userPermissionModal.user, item.key)"
                        @change="setUserMenuOverride(userPermissionModal.user!, item.key, $event)"
                    >
                        <option value="inherit">Ikuti role</option>
                        <option value="allow">Izinkan</option>
                        <option value="deny">Tolak</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn btn-outline" @click="userPermissionModal.open = false">
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary"
                        @click="
                            saveUserMenuPermissions(userPermissionModal.user!);
                            userPermissionModal.open = false;
                        "
                    >
                        Simpan Override
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Add/Edit Academic modal -->
        <Modal
            :open="form.open"
            :title="form.id ? 'Edit Akademik' : 'Tambah Akademik'"
            @close="form.open = false"
        >
            <form class="space-y-3" @submit.prevent="saveAcademic">
                <div
                    v-if="error"
                    class="rounded-xl border border-alfa/30 bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="label" for="ac-name">Nama Akademik</label>
                        <input
                            id="ac-name"
                            v-model="form.name"
                            class="input"
                            required
                            maxlength="100"
                            placeholder="Contoh: Yanbu'a"
                        />
                    </div>
                    <div>
                        <label class="label" for="ac-code">Kode</label>
                        <input
                            id="ac-code"
                            v-model="form.code"
                            class="input mono"
                            maxlength="30"
                            placeholder="YNB"
                        />
                    </div>
                </div>
                <div>
                    <label class="label" for="ac-leader">Ketua Akademik (opsional)</label>
                    <select id="ac-leader" v-model="form.leader_id" class="select">
                        <option value="">—</option>
                        <option v-for="leader in leaders" :key="leader.id" :value="leader.id">
                            {{ leader.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="ac-desc">Deskripsi (opsional)</label>
                    <textarea
                        id="ac-desc"
                        v-model="form.description"
                        rows="2"
                        class="textarea"
                        maxlength="500"
                    />
                </div>
            </form>
            <template #footer>
                <button type="button" class="btn btn-outline" @click="form.open = false">
                    Batal
                </button>
                <button
                    type="button"
                    class="btn btn-primary"
                    :disabled="busy"
                    @click="saveAcademic"
                >
                    <Loader2 v-if="busy" class="h-4 w-4 anim-spin" />
                    {{ busy ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>

        <!-- Modal Pengaturan Persyaratan Lulus -->
        <Modal
            :open="reqModal.open"
            :title="`Persyaratan Lulus — ${reqModal.academic?.name ?? ''}`"
            max-width="max-w-lg"
            @close="reqModal.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="reqModal.error"
                    class="rounded-xl border border-alfa/30 bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ reqModal.error }}
                </div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs text-muted">
                        Ubah label, peran, hapus, atau tambah syarat sesuai kebutuhan akademik ini.
                    </p>
                    <button
                        v-if="defaultRequirements?.length"
                        type="button"
                        class="shrink-0 text-[11px] font-semibold text-ink underline-offset-2 hover:underline"
                        @click="resetReqToDefault"
                    >
                        Reset default
                    </button>
                </div>
                <ul
                    v-if="reqModal.items.length"
                    class="max-h-60 space-y-1.5 overflow-y-auto pr-0.5"
                >
                    <li
                        v-for="(req, idx) in reqModal.items"
                        :key="req.key"
                        class="grid grid-cols-[1fr_130px_auto] items-center gap-2 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-2.5 py-2 text-xs"
                    >
                        <input
                            v-model="req.label"
                            type="text"
                            class="input !h-8 text-xs"
                            maxlength="200"
                            aria-label="Nama persyaratan"
                        />
                        <select v-model="req.role" class="select !h-8 text-xs">
                            <option value="admin">Admin</option>
                            <option value="leader">Ketua Akademik</option>
                        </select>
                        <button
                            type="button"
                            class="btn btn-ghost btn-icon !h-8 !w-8 shrink-0 text-alfa"
                            aria-label="Hapus syarat"
                            @click="removeReqItem(idx)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </li>
                </ul>
                <div
                    v-else
                    class="rounded-xl border border-dashed border-line px-4 py-5 text-center text-xs text-muted"
                >
                    Belum ada syarat khusus (memakai 4 syarat default).
                </div>
                <div class="grid gap-2 sm:grid-cols-[1fr_140px_auto]">
                    <input
                        v-model="reqModal.newLabel"
                        type="text"
                        class="input !h-9 text-xs"
                        maxlength="200"
                        placeholder="Contoh: Lulus tes Jilid 3"
                        @keydown.enter.prevent="addReqItem"
                    />
                    <select v-model="reqModal.newRole" class="select !h-9 text-xs">
                        <option value="admin">Admin</option>
                        <option value="leader">Ketua Akademik</option>
                    </select>
                    <button
                        type="button"
                        class="btn btn-outline !h-9 px-3 text-xs"
                        @click="addReqItem"
                    >
                        <Plus class="h-3.5 w-3.5" /> Tambah
                    </button>
                </div>
            </div>
            <template #footer>
                <button type="button" class="btn btn-outline" @click="reqModal.open = false">
                    Batal
                </button>
                <button
                    type="button"
                    class="btn btn-primary"
                    :disabled="reqModal.busy"
                    @click="saveRequirements"
                >
                    <Loader2 v-if="reqModal.busy" class="h-4 w-4 anim-spin" />
                    {{ reqModal.busy ? 'Menyimpan…' : 'Simpan Syarat' }}
                </button>
            </template>
        </Modal>

        <!-- Test Permission Modal -->
        <Modal
            :open="testPermModal.open"
            :title="`Pengajar Input Tes — ${testPermModal.academic?.name ?? ''}`"
            max-width="max-w-md"
            @close="testPermModal.open = false"
        >
            <div class="space-y-3">
                <div
                    v-if="testPermModal.error"
                    class="rounded-xl bg-alfa-soft px-3 py-2 text-xs font-medium text-alfa-ink"
                >
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ testPermModal.error }}
                </div>
                <p class="text-xs text-muted">
                    Centang pengajar yang diizinkan untuk menginput hasil tes pada akademik ini.
                </p>
                <div
                    v-if="!teachers?.length"
                    class="rounded-xl border border-dashed border-line px-3 py-5 text-center text-xs text-muted"
                >
                    Belum ada akun pengajar aktif.
                </div>
                <div v-else class="max-h-72 space-y-1.5 overflow-y-auto pr-1">
                    <label
                        v-for="t in teachers"
                        :key="t.id"
                        class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line bg-[color:var(--surface-2)]/40 px-3 py-2 text-xs transition-colors hover:border-[color:var(--ink)]/20"
                    >
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded accent-[var(--accent)]"
                            :checked="testPermModal.selectedIds.includes(t.id)"
                            @change="toggleTestPermTeacher(t.id)"
                        />
                        <span class="font-semibold text-ink">{{ t.name }}</span>
                    </label>
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button
                        type="button"
                        class="btn btn-outline pair-item"
                        style="--pair-index: 0"
                        @click="testPermModal.open = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="btn btn-primary pair-item"
                        style="--pair-index: 1"
                        :disabled="testPermModal.busy"
                        @click="saveTestPermissions"
                    >
                        <Loader2 v-if="testPermModal.busy" class="h-4 w-4 anim-spin" />
                        Simpan Izin
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
