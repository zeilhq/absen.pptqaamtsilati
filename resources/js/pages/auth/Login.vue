<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { AlertCircle, CheckCircle2, Eye, EyeOff, Loader2, LockKeyhole, UserRound } from 'lucide-vue-next';

defineProps<{ status?: string | null }>();

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const showDemo = ref(false);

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
    <div class="flex min-h-dvh bg-canvas text-ink">
        <!-- Brand panel -->
        <section class="relative hidden w-[46%] max-w-[640px] flex-col justify-between overflow-hidden p-10 text-white lg:flex xl:p-14" style="background: linear-gradient(150deg, #0f172a 0%, #1e1b4b 55%, #312e81 100%)">
            <div class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full opacity-30 blur-3xl" style="background: #6366f1" />
            <div class="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full opacity-20 blur-3xl" style="background: #0d9488" />

            <div class="relative flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-lg font-extrabold ring-1 ring-white/20">
                    A
                </div>
                <div>
                    <p class="font-display text-lg font-extrabold tracking-tight">Absensi PPTQA</p>
                    <p class="text-xs text-indigo-200">Sistem Kehadiran Pengajar & Santri</p>
                </div>
            </div>

            <div class="relative">
                <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-indigo-100 ring-1 ring-white/15">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" /> Terintegrasi WhatsApp, Telegram & AI Agent
                </p>
                <h1 class="font-display text-4xl leading-[1.12] font-extrabold tracking-tight xl:text-5xl">
                    Catat kehadiran<br />tanpa ribet,<br />
                    <span class="text-indigo-300">pantau dengan data.</span>
                </h1>
                <p class="mt-5 max-w-md text-sm leading-relaxed text-indigo-100/80">
                    Absensi santri per sesi KBM, persetujuan izin pengajar, rekap bulanan/tahunan, hingga laporan PDF per santri dalam satu tempat.
                </p>

                <div class="mt-8 grid max-w-md grid-cols-3 gap-3">
                    <div class="rounded-2xl bg-white/[0.07] p-3 ring-1 ring-white/10">
                        <span class="mb-2 block h-2 w-2 rounded-full" style="background: #16a34a" />
                        <p class="text-xs font-bold">Hadir</p>
                        <p class="mt-0.5 text-[11px] text-indigo-200/80">Tercatat aktif</p>
                    </div>
                    <div class="rounded-2xl bg-white/[0.07] p-3 ring-1 ring-white/10">
                        <span class="mb-2 block h-2 w-2 rounded-full" style="background: #dc2626" />
                        <p class="text-xs font-bold">Alfa</p>
                        <p class="mt-0.5 text-[11px] text-indigo-200/80">Terus dipantau</p>
                    </div>
                    <div class="rounded-2xl bg-white/[0.07] p-3 ring-1 ring-white/10">
                        <span class="mb-2 block h-2 w-2 rounded-full" style="background: #2563eb" />
                        <p class="text-xs font-bold">Izin</p>
                        <p class="mt-0.5 text-[11px] text-indigo-200/80">Dengan keterangan</p>
                    </div>
                </div>
            </div>

            <p class="relative text-[11px] text-indigo-200/60">© {{ new Date().getFullYear() }} PPTQA. Semua data absensi tercatat aman.</p>
        </section>

        <!-- Form panel -->
        <section class="flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-7 lg:hidden">
                    <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-lg font-extrabold text-white">A</div>
                    <h1 class="font-display text-2xl font-extrabold tracking-tight">Absensi PPTQA</h1>
                    <p class="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan ke dasbor Anda.</p>
                </div>

                <div class="anim-rise card p-6 sm:p-7">
                    <h2 class="font-display text-xl font-extrabold tracking-tight">Selamat datang kembali</h2>
                    <p class="mt-1 text-sm text-slate-500">Gunakan email atau username yang terdaftar.</p>

                    <div v-if="status" class="anim-rise mt-4 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800">
                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" /> {{ status }}
                    </div>

                    <form class="mt-5 space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="login" class="label">Email atau Username</label>
                            <div class="relative">
                                <UserRound class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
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
                            <p v-if="form.errors.login" class="anim-rise mt-1.5 flex items-center gap-1.5 text-xs font-medium text-alfa">
                                <AlertCircle class="h-3.5 w-3.5 shrink-0" /> {{ form.errors.login }}
                            </p>
                        </div>

                        <div>
                            <label for="password" class="label">Kata Sandi</label>
                            <div class="relative">
                                <LockKeyhole class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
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
                                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="anim-rise mt-1.5 flex items-center gap-1.5 text-xs font-medium text-alfa">
                                <AlertCircle class="h-3.5 w-3.5 shrink-0" /> {{ form.errors.password }}
                            </p>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600 select-none">
                            <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-line accent-indigo-600" />
                            Ingat saya di perangkat ini
                        </label>

                        <button type="submit" class="btn btn-primary btn-motion w-full !py-2.5" :disabled="form.processing">
                            <Loader2 v-if="form.processing" class="h-4 w-4 anim-spin" />
                            {{ form.processing ? 'Memproses…' : 'Masuk' }}
                        </button>
                    </form>

                    <div class="mt-5 border-t border-line pt-4">
                        <button type="button" class="link text-xs" @click="showDemo = !showDemo">
                            {{ showDemo ? 'Sembunyikan akun demo' : 'Lihat akun demo' }}
                        </button>
                        <div v-if="showDemo" class="anim-rise mt-3 grid gap-1.5 rounded-xl bg-slate-50 p-3 text-xs">
                            <div v-for="acc in demoAccounts" :key="acc.login" class="flex items-center justify-between gap-3">
                                <span class="font-semibold text-slate-600">{{ acc.role }}</span>
                                <button type="button" class="mono text-slate-500 hover:text-indigo-700" @click="form.login = acc.login">
                                    {{ acc.login }}
                                </button>
                            </div>
                            <p class="mt-1 border-t border-slate-200 pt-1.5 text-slate-400">Kata sandi semua akun demo: <span class="mono font-semibold text-slate-600">password</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
