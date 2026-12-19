<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarCheck, GraduationCap, Users } from 'lucide-vue-next';
import AppShell from '@/layouts/AppShell.vue';
import attendanceRoutes from '@/routes/admin/attendance';

defineProps<{
    academics: Array<{ id: number; name: string }>;
}>();
</script>

<template>
    <AppShell
        title="Absensi Akademik"
        subtitle="Pilih akademik untuk melakukan atau memantau absensi santri dan pengajar."
    >
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="academic in academics"
                :key="academic.id"
                class="card card-pad flex flex-col justify-between space-y-4"
            >
                <div>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 font-bold text-indigo-600"
                        >
                            {{ academic.name.slice(0, 2).toUpperCase() }}
                        </div>
                        <div>
                            <h2 class="font-display text-base font-bold text-ink">
                                {{ academic.name }}
                            </h2>
                            <p class="text-xs text-slate-500">Kelola absensi akademik ini</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-line pt-2">
                    <Link
                        :href="
                            attendanceRoutes.santri.url({
                                query: { academic_group_id: academic.id },
                            })
                        "
                        class="btn btn-outline btn-sm justify-center"
                    >
                        <GraduationCap class="mr-1 h-3.5 w-3.5" /> Absen Santri
                    </Link>
                    <Link
                        :href="
                            attendanceRoutes.pengajar.url({
                                query: { academic_group_id: academic.id },
                            })
                        "
                        class="btn btn-outline btn-sm justify-center"
                    >
                        <Users class="mr-1 h-3.5 w-3.5" /> Absen Pengajar
                    </Link>
                </div>
            </div>
        </div>

        <div v-if="academics.length === 0" class="card card-pad py-12 text-center">
            <CalendarCheck class="mx-auto h-10 w-10 text-slate-300" />
            <p class="mt-2 text-sm font-semibold text-slate-600">Belum ada data akademik.</p>
        </div>
    </AppShell>
</template>
