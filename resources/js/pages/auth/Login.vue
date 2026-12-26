<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    AlertCircle,
    CheckCircle2,
    Eye,
    EyeOff,
    Loader2,
    LockKeyhole,
    Moon,
    Sun,
    UserRound,
} from 'lucide-vue-next';

defineProps<{
    status?: string | null;
    googleEnabled?: boolean;
}>();

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const showDemo = ref(false);

const isDark = ref(true);

function applyTheme(dark: boolean) {
    isDark.value = dark;
    document.documentElement.classList.toggle('theme-light', !dark);
    try {
        localStorage.setItem('pptqa-theme', dark ? 'dark' : 'light');
    } catch {
        // ignore storage errors
    }
}

function toggleTheme() {
    applyTheme(!isDark.value);
}

try {
    if (localStorage.getItem('pptqa-theme') === 'light') {
        applyTheme(false);
    }
} catch {
    // ignore storage errors
}

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}

const demoAccounts = [
    { role: 'Admin', login: 'admin@pptqa.test' },
    { role: 'Supervisor', login: 'supervisor@pptqa.test' },
    { role: 'Akademik', login: 'akademik@pptqa.test' },
    { role: 'Pengajar', login: 'pengajar1@pptqa.test' },
];
</script>

<template>
    <Head title="Masuk" />
    <div class="relative flex min-h-dvh bg-canvas text-ink">
        <!-- Theme toggle top-right -->
        <button
            type="button"
            class="btn btn-outline btn-icon btn-motion fixed top-4 right-4 z-30 !h-[40px] !w-[40px] !rounded-[10px]"
            :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
            :aria-label="isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
            @click="toggleTheme"
        >
            <Sun v-if="isDark" class="h-4 w-4" />
            <Moon v-else class="h-4 w-4" />
        </button>

        <!-- Brand panel (Horalo monochrome surface) -->
        <section
            class="relative hidden w-[46%] max-w-[640px] flex-col justify-between overflow-hidden border-r border-line bg-surface p-10 lg:flex xl:p-14"
        >
            <div class="relative flex items-center gap-3">
                <img
                    :src="'/images/logo-pptqa.jpg'"
                    alt="Logo PPTQA"
                    class="h-11 w-11 rounded-[12px] object-cover ring-1 ring-line"
                />
                <div>
                    <p class="font-display text-lg font-bold tracking-tight text-ink">
                        Absensi PPTQA
                    </p>
                    <p class="text-xs text-muted">Sistem Kehadiran Pengajar & Santri</p>
                </div>
            </div>

            <div class="relative">
                <p
                    class="mb-4 inline-flex items-center gap-2 rounded-full border border-line bg-[color:var(--surface-2)] px-3 py-1 text-xs font-semibold text-muted"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-hadir" /> Terintegrasi WhatsApp,
                    Telegram & AI Agent
                </p>
                <h1
                    class="font-display text-4xl leading-[1.1] font-bold tracking-[-0.03em] text-ink xl:text-5xl"
                >
                    Catat kehadiran<br />tanpa ribet,<br />
                    <span class="text-muted">pantau dengan data.</span>
                </h1>
                <p class="mt-5 max-w-md text-sm leading-relaxed text-muted">
                    Absensi santri per sesi KBM, persetujuan izin pengajar, rekap bulanan/tahunan,
                    hingga laporan PDF per santri dalam satu tempat.
                </p>

                <div class="mt-8 grid max-w-md grid-cols-3 gap-3">
                    <div
                        class="rounded-[14px] border border-line bg-[color:var(--surface-2)] p-3.5"
                    >
                        <span class="mb-2 block h-2 w-2 rounded-full bg-hadir" />
                        <p class="text-xs font-bold text-ink">Hadir</p>
                        <p class="mt-0.5 text-[11px] text-muted">Tercatat aktif</p>
                    </div>
                    <div
                        class="rounded-[14px] border border-line bg-[color:var(--surface-2)] p-3.5"
                    >
                        <span class="mb-2 block h-2 w-2 rounded-full bg-alfa" />
                        <p class="text-xs font-bold text-ink">Alfa</p>
                        <p class="mt-0.5 text-[11px] text-muted">Terus dipantau</p>
                    </div>
                    <div
                        class="rounded-[14px] border border-line bg-[color:var(--surface-2)] p-3.5"
                    >
                        <span class="mb-2 block h-2 w-2 rounded-full bg-izin" />
                        <p class="text-xs font-bold text-ink">Izin</p>
                        <p class="mt-0.5 text-[11px] text-muted">Dengan keterangan</p>
                    </div>
                </div>
            </div>

            <p class="relative text-[11px] text-muted">
                © {{ new Date().getFullYear() }} PPTQA. Semua data absensi tercatat aman.
            </p>
        </section>

        <!-- Form panel -->
        <section class="flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-7 lg:hidden">
                    <img
                        :src="'/images/logo-pptqa.jpg'"
                        alt="Logo PPTQA"
                        class="mb-3 h-11 w-11 rounded-[12px] object-cover ring-1 ring-line"
                    />
                    <h1 class="font-display text-2xl font-bold tracking-tight text-ink">
                        Absensi PPTQA
                    </h1>
                    <p class="mt-1 text-sm text-muted">Masuk untuk melanjutkan ke dasbor Anda.</p>
                </div>

                <div class="anim-rise card p-6 sm:p-7">
                    <h2 class="font-display text-xl font-bold tracking-tight text-ink">
                        Selamat datang kembali
                    </h2>
                    <p class="mt-1 text-sm text-muted">
                        Gunakan email atau username yang terdaftar.
                    </p>

                    <div
                        v-if="status"
                        class="anim-rise mt-4 flex items-start gap-2 rounded-[12px] border border-hadir/30 bg-hadir-soft px-3 py-2.5 text-sm text-hadir-ink"
                    >
                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" /> {{ status }}
                    </div>

                    <form class="mt-5 space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="login" class="label">Email atau Username</label>
                            <div class="relative">
                                <UserRound
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted"
                                />
                                <input
                                    id="login"
                                    v-model="form.login"
                                    type="text"
                                    name="login"
                                    autocomplete="username"
                                    autofocus
                                    required
                                    placeholder="nama@pptqa.test atau username"
                                    class="input !pl-9"
                                    :class="{ 'field-error': form.errors.login }"
                                    :aria-invalid="!!form.errors.login"
                                />
                            </div>
                            <p
                                v-if="form.errors.login"
                                class="anim-rise mt-1.5 flex items-center gap-1.5 text-xs font-medium text-alfa"
                            >
                                <AlertCircle class="h-3.5 w-3.5 shrink-0" /> {{ form.errors.login }}
                            </p>
                        </div>

                        <div>
                            <label for="password" class="label">Kata Sandi</label>
                            <div class="relative">
                                <LockKeyhole
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted"
                                />
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    autocomplete="current-password"
                                    required
                                    placeholder="Masukkan kata sandi"
                                    class="input !pr-10 !pl-9"
                                    :class="{ 'field-error': form.errors.password }"
                                    :aria-invalid="!!form.errors.password"
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer rounded-lg p-1.5 text-muted transition-colors hover:bg-[color:var(--surface-2)] hover:text-ink"
                                    :aria-label="
                                        showPassword
                                            ? 'Sembunyikan kata sandi'
                                            : 'Tampilkan kata sandi'
                                    "
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p
                                v-if="form.errors.password"
                                class="anim-rise mt-1.5 flex items-center gap-1.5 text-xs font-medium text-alfa"
                            >
                                <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <label
                            class="flex cursor-pointer items-center gap-2.5 text-sm text-muted select-none"
                        >
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-line accent-[color:var(--accent)]"
                            />
                            Ingat saya di perangkat ini
                        </label>

                        <button
                            type="submit"
                            class="btn btn-primary btn-motion w-full !py-2.5"
                            :disabled="form.processing"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 anim-spin" />
                            {{ form.processing ? 'Memproses…' : 'Masuk' }}
                        </button>
                    </form>

                    <div class="my-4 flex items-center gap-3">
                        <span class="h-px flex-1 bg-line" />
                        <span class="text-[11px] font-semibold tracking-wider text-muted uppercase"
                            >atau</span
                        >
                        <span class="h-px flex-1 bg-line" />
                    </div>

                    <a
                        href="/auth/google/redirect"
                        class="btn btn-outline btn-motion flex w-full items-center justify-center gap-2.5 !py-2.5"
                    >
                        <svg
                            class="h-4 w-4 shrink-0"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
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
                        <span>Masuk dengan Google</span>
                    </a>
                    <p
                        v-if="googleEnabled === false"
                        class="mt-2 text-center text-[11px] text-muted"
                    >
                        Admin perlu mengisi <span class="mono">GOOGLE_CLIENT_ID</span> &amp;
                        <span class="mono">GOOGLE_CLIENT_SECRET</span> di <span class="mono">.env</span>.
                    </p>

                    <div class="mt-5 border-t border-line pt-4">
                        <button
                            type="button"
                            class="cursor-pointer text-xs font-semibold text-muted underline-offset-2 transition-colors hover:text-ink hover:underline"
                            @click="showDemo = !showDemo"
                        >
                            {{ showDemo ? 'Sembunyikan akun demo' : 'Lihat akun demo' }}
                        </button>
                        <div
                            v-if="showDemo"
                            class="anim-rise mt-3 grid gap-1.5 rounded-[12px] border border-line bg-[color:var(--surface-2)] p-3 text-xs"
                        >
                            <div
                                v-for="acc in demoAccounts"
                                :key="acc.login"
                                class="flex items-center justify-between gap-3"
                            >
                                <span class="font-semibold text-ink">{{ acc.role }}</span>
                                <button
                                    type="button"
                                    class="mono cursor-pointer text-muted transition-colors hover:text-ink"
                                    @click="form.login = acc.login"
                                >
                                    {{ acc.login }}
                                </button>
                            </div>
                            <p class="mt-1 border-t border-line pt-1.5 text-muted">
                                Kata sandi semua akun demo:
                                <span class="mono font-semibold text-ink">password</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
