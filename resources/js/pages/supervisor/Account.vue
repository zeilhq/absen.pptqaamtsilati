<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { KeyRound, Loader2, Save, UserCheck } from 'lucide-vue-next';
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
}>();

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
    </AppShell>
</template>
