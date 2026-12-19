<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { GraduationCap, ShieldCheck } from 'lucide-vue-next';
import adminRoutes from '@/routes/admin';

defineProps<{ active: 'students' | 'teachers' }>();
</script>

<template>
    <div class="seg mb-4" role="tablist" aria-label="Data master">
        <Link
            :href="adminRoutes.students.index.url()"
            class="seg-btn inline-flex items-center gap-1.5"
            :class="{ 'seg-btn-active': active === 'students' }"
            role="tab"
            :aria-selected="active === 'students'"
        >
            <GraduationCap class="h-3.5 w-3.5" /> Data Santri
        </Link>
        <Link
            :href="adminRoutes.teachers.index.url()"
            class="seg-btn inline-flex items-center gap-1.5"
            :class="{ 'seg-btn-active': active === 'teachers' }"
            role="tab"
            :aria-selected="active === 'teachers'"
        >
            <ShieldCheck class="h-3.5 w-3.5" /> Data Pengajar & Akun
        </Link>
    </div>
</template>
