<script setup lang="ts">
import { computed } from 'vue';
import type { WaSummary } from '@/lib/types';

const props = defineProps<{ wa?: WaSummary | null }>();

const info = computed(() => {
    const status = props.wa?.status ?? null;
    if (status === 'sent') {
        return { chip: 'chip-ok', label: 'WA Terkirim', detail: `${props.wa?.sent ?? 0} terkirim` };
    }
    if (status === 'pending') {
        return { chip: 'chip-warn', label: 'WA Antrean', detail: `${props.wa?.pending ?? 0} antrean` };
    }
    if (status === 'failed') {
        return { chip: 'chip-danger', label: 'WA Gagal', detail: `${props.wa?.failed ?? 0} gagal` };
    }
    return { chip: 'chip-neutral', label: 'WA Tidak Dikirim', detail: 'Tidak ada penerima/log' };
});
</script>

<template>
    <span class="chip" :class="info.chip" :title="info.detail">
        <span class="h-1.5 w-1.5 rounded-full bg-current" />
        {{ info.label }}
    </span>
</template>
