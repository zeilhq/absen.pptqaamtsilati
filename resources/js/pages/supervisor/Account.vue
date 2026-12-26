<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { KeyRound, Link2, Loader2, Save, Unlink, UserCheck } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';

const props = defineProps<{
    baseUrl?: string;
    roleLabel?: string;
    profile: {
        name: string;
        username: string;
        email: string | null;
        wa_number: string | null;
        address?: string | null;
    };
    google?: {
        configured: boolean;
        connected: boolean;
        email: string | null;
        avatar: string | null;
        connected_at: string | null;
    };
}>();

const disconnectingGoogle = ref(false);

function disconnectGoogle() {
    if (!window.confirm('Putuskan koneksi akun Google dari akun ini?')) {
        return;
    }
    disconnectingGoogle.value = true;
    router.delete('/account/google/disconnect', {
        preserveScroll: true,
        onFinish: () => {
            disconnectingGoogle.value = false;
        },
    });
}

function formatDate(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }
    try {
        return new Date(iso).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return '';
    }
}

const profileForm = useForm({
    name: props.profile.name,
    username: props.profile.username,
    email: props.profile.email ?? '',
    wa_number: props.profile.wa_number ?? '',
    address: props.profile.address ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function saveProfile() {
    profileForm.put(`${props.baseUrl ?? '/supervisor/account'}/profile`, { preserveScroll: true });
}

function savePassword() {
    passwordForm.put(`${props.baseUrl ?? '/supervisor/account'}/password`, {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <AppShell
        title="Pengaturan Akun"
        :subtitle="`Kelola data diri, nomor WhatsApp, dan password akun ${roleLabel ?? 'Anda'}.`"
        :show-period="false"
    >
        <div class="grid gap-4 lg:grid-cols-2">
            <!-- Profil Akun -->
            <section class="card card-pad space-y-4">
                <header>
                    <h2 class="section-title flex items-center gap-2">
                        <UserCheck class="h-4 w-4 text-muted" /> Profil Akun
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Perbarui nama, username login, email, atau nomor WhatsApp.
                    </p>
                </header>

                <form class="space-y-3" @submit.prevent="saveProfile">
                    <div>
                        <label class="label" for="acc-name">Nama Lengkap</label>
                        <input
                            id="acc-name"
                            v-model="profileForm.name"
                            class="input"
                            required
                            maxlength="120"
                        />
                        <p v-if="profileForm.errors.name" class="mt-1 text-xs text-alfa">
                            {{ profileForm.errors.name }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="acc-username">Username</label>
                        <input
                            id="acc-username"
                            v-model="profileForm.username"
                            class="input mono"
                            required
                            maxlength="80"
                        />
                        <p v-if="profileForm.errors.username" class="mt-1 text-xs text-alfa">
                            {{ profileForm.errors.username }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="acc-email">Email (opsional)</label>
                        <input
                            id="acc-email"
                            v-model="profileForm.email"
                            type="email"
                            class="input"
                            maxlength="150"
                        />
                        <p v-if="profileForm.errors.email" class="mt-1 text-xs text-alfa">
                            {{ profileForm.errors.email }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="acc-wa">Nomor WhatsApp (opsional)</label>
                        <input
                            id="acc-wa"
                            v-model="profileForm.wa_number"
                            type="tel"
                            class="input mono"
                            maxlength="30"
                            placeholder="081234567890"
                        />
                        <p v-if="profileForm.errors.wa_number" class="mt-1 text-xs text-alfa">
                            {{ profileForm.errors.wa_number }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="acc-address">Alamat / Data Diri (opsional)</label>
                        <textarea
                            id="acc-address"
                            v-model="profileForm.address"
                            rows="2"
                            class="textarea"
                            maxlength="500"
                            placeholder="Alamat domisili atau catatan data diri…"
                        />
                        <p v-if="profileForm.errors.address" class="mt-1 text-xs text-alfa">
                            {{ profileForm.errors.address }}
                        </p>
                    </div>

                    <div class="pt-1">
                        <button
                            type="submit"
                            class="btn btn-primary btn-motion"
                            :disabled="profileForm.processing"
                        >
                            <Loader2 v-if="profileForm.processing" class="h-4 w-4 anim-spin" />
                            <Save v-else class="h-4 w-4" />
                            Simpan Profil
                        </button>
                    </div>
                </form>
            </section>

            <!-- Ubah Password -->
            <section class="card card-pad space-y-4">
                <header>
                    <h2 class="section-title flex items-center gap-2">
                        <KeyRound class="h-4 w-4 text-muted" /> Keamanan & Password
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Ganti password akun secara berkala untuk menjaga keamanan akses.
                    </p>
                </header>

                <form class="space-y-3" @submit.prevent="savePassword">
                    <div>
                        <label class="label" for="acc-cur-pass">Password Saat Ini</label>
                        <input
                            id="acc-cur-pass"
                            v-model="passwordForm.current_password"
                            type="password"
                            class="input"
                            required
                        />
                        <p
                            v-if="passwordForm.errors.current_password"
                            class="mt-1 text-xs text-alfa"
                        >
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="acc-new-pass">Password Baru</label>
                        <input
                            id="acc-new-pass"
                            v-model="passwordForm.password"
                            type="password"
                            class="input"
                            required
                            minlength="6"
                        />
                        <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-alfa">
                            {{ passwordForm.errors.password }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="acc-conf-pass">Konfirmasi Password Baru</label>
                        <input
                            id="acc-conf-pass"
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            class="input"
                            required
                            minlength="6"
                        />
                    </div>

                    <div class="pt-1">
                        <button
                            type="submit"
                            class="btn btn-outline btn-motion"
                            :disabled="passwordForm.processing"
                        >
                            <Loader2 v-if="passwordForm.processing" class="h-4 w-4 anim-spin" />
                            <KeyRound v-else class="h-4 w-4" />
                            Ubah Password
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <!-- Koneksi Akun Google -->
        <section v-if="google" class="card card-pad mt-4 space-y-4">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-title flex items-center gap-2">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                fill="#4285F4"
                                d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"
                            />
                            <path
                                fill="#34A853"
                                d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"
                            />
                            <path
                                fill="#FBBC05"
                                d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"
                            />
                            <path
                                fill="#EA4335"
                                d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"
                            />
                        </svg>
                        Koneksi Akun Google
                    </h2>
                    <p class="mt-0.5 text-xs text-muted">
                        Hubungkan akun Google Anda agar bisa masuk lebih cepat tanpa mengetik password.
                    </p>
                </div>
                <span
                    class="chip text-[11px]"
                    :class="google.connected ? 'chip-hadir' : 'chip-neutral'"
                >
                    {{ google.connected ? 'Terhubung' : 'Belum terhubung' }}
                </span>
            </header>

            <div
                v-if="google.connected"
                class="flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-line bg-[color:var(--surface-2)] p-3.5"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <img
                        v-if="google.avatar"
                        :src="google.avatar"
                        :alt="google.email ?? 'Google'"
                        class="h-10 w-10 rounded-full object-cover ring-1 ring-line"
                    />
                    <div
                        v-else
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-surface text-sm font-bold text-ink ring-1 ring-line"
                    >
                        G
                    </div>
                    <div class="min-w-0">
                        <p class="mono truncate text-sm font-semibold text-ink">
                            {{ google.email }}
                        </p>
                        <p v-if="google.connected_at" class="text-[11px] text-muted">
                            Terhubung sejak {{ formatDate(google.connected_at) }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="btn btn-outline btn-motion !text-alfa"
                    :disabled="disconnectingGoogle"
                    @click="disconnectGoogle"
                >
                    <Loader2 v-if="disconnectingGoogle" class="h-4 w-4 anim-spin" />
                    <Unlink v-else class="h-4 w-4" />
                    Putuskan Koneksi
                </button>
            </div>

            <div v-else class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-muted">
                    <span v-if="!google.configured">
                        Fitur Google belum dikonfigurasi di server (<span class="mono"
                            >GOOGLE_CLIENT_ID</span
                        >
                        &amp; <span class="mono">GOOGLE_CLIENT_SECRET</span>).
                    </span>
                    <span v-else>
                        Klik tombol di samping untuk memilih dan menghubungkan akun Google Anda.
                    </span>
                </p>
                <a
                    href="/account/google/connect"
                    class="btn btn-outline btn-motion"
                >
                    <Link2 class="h-4 w-4" /> Hubungkan Akun Google
                </a>
            </div>
        </section>
    </AppShell>
</template>
