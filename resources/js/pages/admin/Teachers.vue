<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertCircle, KeyRound, Loader2, Pencil, Plus, Power, Search, ShieldCheck, Trash2, Users } from 'lucide-vue-next';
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
    students: Array<{ id: number; nis: string; name: string }>;
}

const props = defineProps<{
    teachers: TeacherRow[];
    academics: Array<{ id: number; name: string }>;
    roleOptions: Array<{ value: string; label: string }>;
}>();

const search = ref('');
const roleFilter = ref('');
const academicFilter = ref<string>('');
const busy = ref(false);
const error = ref('');
const photoInput = ref<HTMLInputElement | null>(null);
const expandedId = ref<number | null>(null);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    const acId = academicFilter.value ? Number(academicFilter.value) : null;

    return props.teachers.filter((t) => {
        const matchQ = !q || t.name.toLowerCase().includes(q) || t.username.toLowerCase().includes(q) || t.email.toLowerCase().includes(q) || (t.division ?? '').toLowerCase().includes(q);
        const matchRole = !roleFilter.value || t.role === roleFilter.value;
        const matchAcademic = !acId || t.academic_groups.some(a => a.id === acId) || t.led_academic_groups.some(a => a.id === acId);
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
    is_active: true,
    password: '',
});

const passwordForm = reactive<{ open: boolean; teacher: TeacherRow | null; password: string; error: string }>({
    open: false,
    teacher: null,
    password: '',
    error: '',
});
const confirmDialog = reactive<{ open: boolean; teacher: TeacherRow | null }>({ open: false, teacher: null });

function openForm(teacher?: TeacherRow) {
    error.value = '';
    form.id = teacher?.id ?? null;
    form.name = teacher?.name ?? '';
    form.username = teacher?.username ?? '';
    form.email = teacher?.email ?? '';
    form.role = teacher?.role ?? 'pengajar';
    form.wa_number = teacher?.wa_number ?? '';
    form.position = teacher?.position ?? '';
    form.division = teacher?.division ?? '';
    form.address = teacher?.address ?? '';
    form.is_active = teacher?.is_active ?? true;
    form.password = '';
    if (photoInput.value) {
        photoInput.value.value = '';
    }
    form.open = true;
}

function save() {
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
    data.append('is_active', form.is_active ? '1' : '0');
    if (form.password) {
        data.append('password', form.password);
    }
    if (form.id) {
        data.append('_method', 'put');
    }
    const file = photoInput.value?.files?.[0];
    if (file) {
        data.append('photo', file);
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
    router.put(teacherRoutes.resetPassword.url(passwordForm.teacher.id), { password: passwordForm.password }, {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.open = false;
        },
        onError: (errors: Record<string, string>) => {
            passwordForm.error = Object.values(errors)[0] ?? 'Gagal mereset kata sandi.';
        },
    });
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
    <AppShell title="Daftar Pengajar" subtitle="Data pengajar, akademik, dan supervisor beserta akun login dan santri binaan.">
        <template #actions>
            <button type="button" class="btn btn-primary btn-motion" @click="openForm()">
                <Plus class="h-4 w-4" /> Tambah Akun
            </button>
        </template>

        <div class="mb-3 flex flex-wrap items-center gap-2">
            <div class="relative min-w-[220px] flex-1 sm:max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input v-model="search" type="search" class="input !pl-9" placeholder="Cari nama, username, divisi…" aria-label="Cari akun" />
            </div>
            <select v-model="roleFilter" class="select !w-auto" aria-label="Filter peran">
                <option value="">Semua peran</option>
                <option v-for="opt in roleOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
            <select v-model="academicFilter" class="select !w-auto" aria-label="Filter akademik">
                <option value="">Semua akademik</option>
                <option v-for="a in academics" :key="a.id" :value="a.id">{{ a.name }}</option>
            </select>
            <span class="ml-auto text-xs text-slate-500">{{ filtered.length }} dari {{ teachers.length }} akun</span>
        </div>

        <div class="space-y-3">
            <div v-if="filtered.length === 0" class="card flex flex-col items-center px-4 py-14 text-center">
                <ShieldCheck class="h-10 w-10 text-slate-300" />
                <p class="mt-2 text-sm font-semibold text-slate-600">Tidak ada akun ditemukan</p>
            </div>
            <article v-for="teacher in filtered" :key="teacher.id" class="card card-pad">
                <div class="flex flex-wrap items-start gap-4">
                    <img v-if="teacher.photo_url" :src="teacher.photo_url" :alt="teacher.name" class="h-16 w-16 rounded-2xl object-cover" />
                    <div v-else class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-lg font-bold text-slate-500">{{ teacher.name.slice(0, 2).toUpperCase() }}</div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-ink">{{ teacher.name }}</h2>
                            <span class="chip !py-0.5 !text-[10px]" :class="roleChip[teacher.role] ?? 'chip-neutral'">{{ teacher.role_label }}</span>
                            <span class="chip !py-0.5 !text-[10px]" :class="teacher.is_active ? 'chip-ok' : 'chip-neutral'">{{ teacher.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <p class="mono mt-1 text-xs text-slate-500">@{{ teacher.username }} • {{ teacher.email }}</p>
                        <p class="mt-1 text-xs text-slate-600">
                            <span class="font-semibold">{{ teacher.position || 'Pengajar' }}</span>
                            <span v-if="teacher.division"> • {{ teacher.division }}</span>
                            <span v-if="teacher.wa_number"> • WA +{{ teacher.wa_number }}</span>
                        </p>
                        <p v-if="teacher.address" class="mt-0.5 text-[11px] text-slate-500">{{ teacher.address }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]">
                            <span v-for="g in teacher.led_academic_groups" :key="`led-${g.id}`" class="chip chip-info !py-0.5 !text-[10px]">Ketua {{ g.name }}</span>
                            <span v-for="g in teacher.groups" :key="`grp-${g.id}`" class="chip chip-neutral !py-0.5 !text-[10px]">{{ g.name }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="btn btn-outline btn-sm btn-motion" @click="openReset(teacher)">
                            <KeyRound class="h-3.5 w-3.5" /> Reset Sandi
                        </button>
                        <button type="button" class="btn btn-outline btn-sm btn-motion" @click="toggleActive(teacher)">
                            <Power class="h-3.5 w-3.5" /> {{ teacher.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                        <button type="button" class="btn btn-outline btn-sm btn-motion" @click="openForm(teacher)">
                            <Pencil class="h-3.5 w-3.5" /> Edit
                        </button>
                        <button type="button" class="btn btn-danger-soft btn-sm btn-motion" @click="(confirmDialog.teacher = teacher), (confirmDialog.open = true)">
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div v-if="teacher.students.length" class="mt-3 border-t border-line pt-2.5">
                    <button type="button" class="flex items-center gap-1.5 text-xs font-semibold text-slate-600" @click="expandedId = expandedId === teacher.id ? null : teacher.id">
                        <Users class="h-3.5 w-3.5" /> Santri Binaan ({{ teacher.students.length }})
                      </button>
                    <div v-if="expandedId === teacher.id" class="mt-2 flex flex-wrap gap-1.5">
                        <span v-for="s in teacher.students" :key="s.id" class="chip chip-neutral !text-[11px]">
                            {{ s.name }}<span class="mono font-normal text-slate-400">{{ s.nis }}</span>
                        </span>
                    </div>
                </div>
            </article>
        </div>

        <!-- Account form -->
        <Modal :open="form.open" :title="form.id ? 'Edit Akun' : 'Tambah Akun'" max-width="max-w-2xl" @close="form.open = false">
            <form class="space-y-3" @submit.prevent="save">
                <div v-if="error" class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700">
                    <AlertCircle class="mr-1 inline h-3.5 w-3.5" />{{ error }}
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="tc-name">Nama Lengkap</label>
                        <input id="tc-name" v-model="form.name" class="input" required maxlength="120" />
                    </div>
                    <div>
                        <label class="label" for="tc-role">Peran</label>
                        <select id="tc-role" v-model="form.role" class="select">
                            <option v-for="opt in roleOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="tc-username">Username</label>
                        <input id="tc-username" v-model="form.username" class="input" required maxlength="50" placeholder="tanpa spasi" />
                    </div>
                    <div>
                        <label class="label" for="tc-email">Email</label>
                        <input id="tc-email" v-model="form.email" type="email" class="input" required maxlength="150" />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="label" for="tc-position">Jabatan</label>
                        <input id="tc-position" v-model="form.position" class="input" maxlength="120" placeholder="Pengajar / Ketua Akademik" />
                    </div>
                    <div>
                        <label class="label" for="tc-division">Divisi / Akademik</label>
                        <input id="tc-division" v-model="form.division" class="input" maxlength="120" placeholder="Yanbu'a" />
                    </div>
                    <div>
                        <label class="label" for="tc-wa">Nomor WhatsApp</label>
                        <input id="tc-wa" v-model="form.wa_number" class="input mono" maxlength="20" placeholder="081234567890" inputmode="tel" />
                    </div>
                </div>
                <div>
                    <label class="label" for="tc-address">Alamat</label>
                    <textarea id="tc-address" v-model="form.address" rows="2" class="textarea" maxlength="500" />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="tc-pass">{{ form.id ? 'Kata Sandi Baru (opsional)' : 'Kata Sandi' }}</label>
                        <input id="tc-pass" v-model="form.password" type="password" class="input" :required="!form.id" minlength="8" autocomplete="new-password" :placeholder="form.id ? 'Biarkan kosong bila tidak diubah' : 'Minimal 8 karakter'" />
                    </div>
                    <div>
                        <label class="label" for="tc-photo">Foto (opsional)</label>
                        <input id="tc-photo" ref="photoInput" type="file" accept="image/*" class="input !py-1.5 text-xs" />
                    </div>
                </div>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded accent-indigo-600" /> Akun aktif (dapat login)
                </label>
            </form>
            <template #footer>
                <div class="btn-pair">
                    <button type="button" class="btn btn-outline pair-item" style="--pair-index: 0" @click="form.open = false">Batal</button>
                    <button type="button" class="btn btn-primary pair-item" style="--pair-index: 1" :disabled="busy" @click="save">
                        <Loader2 v-if="busy" class="h-4 w-4 anim-spin" /> Simpan
                    </button>
                </div>
            </template>
        </Modal>

        <!-- Reset password -->
        <Modal :open="passwordForm.open" :title="`Reset Kata Sandi — ${passwordForm.teacher?.name ?? ''}`" max-width="max-w-md" @close="passwordForm.open = false">
            <div class="space-y-3">
                <div v-if="passwordForm.error" class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ passwordForm.error }}</div>
                <div>
                    <label class="label" for="rp-pass">Kata Sandi Baru</label>
                    <input id="rp-pass" v-model="passwordForm.password" type="password" class="input" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" />
                </div>
            </div>
            <template #footer>
                <div class="btn-pair">
                    <button type="button" class="btn btn-outline pair-item" style="--pair-index: 0" @click="passwordForm.open = false">Batal</button>
                    <button type="button" class="btn btn-primary pair-item" style="--pair-index: 1" @click="resetPassword">
                        <KeyRound class="h-4 w-4" /> Reset Sandi
                    </button>
                </div>
            </template>
        </Modal>

        <Modal :open="confirmDialog.open" title="Hapus Akun" max-width="max-w-md" @close="confirmDialog.open = false">
            <p class="text-sm leading-relaxed text-slate-600">
                Hapus akun <strong>{{ confirmDialog.teacher?.name }}</strong>? Akun yang masih terhubung dengan kelompok atau absensi tidak dapat dihapus — nonaktifkan saja.
            </p>
            <template #footer>
                <div class="btn-pair">
                    <button type="button" class="btn btn-outline pair-item" style="--pair-index: 0" @click="confirmDialog.open = false">Batal</button>
                    <button type="button" class="btn btn-danger pair-item" style="--pair-index: 1" @click="confirmDelete">
                        <Trash2 class="h-4 w-4" /> Ya, Hapus
                    </button>
                </div>
            </template>
        </Modal>
    </AppShell>
</template>
