<script setup lang="ts">
import { computed, type Component } from 'vue';
import TrendChart from '@/components/TrendChart.vue';
import { formatNumber, formatPercent } from '@/lib/format';
import type { AttendanceStats } from '@/lib/types';

const props = withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        stats: AttendanceStats;
        icon?: Component;
        delay?: number;
        chartHeight?: number;
    }>(),
    { subtitle: '', delay: 0, chartHeight: 190 },
);

const totalText = computed(() => `${props.stats.label} • ${formatNumber(props.stats.summary.total)} catatan`);
</script>

<template>
    <section class="card card-pad card-enter" :style="{ '--delay': `${delay}ms` }">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="section-title flex items-center gap-2">
                    <component :is="icon" v-if="icon" class="h-4 w-4" :style="{ color: 'var(--accent)' }" />
                    {{ title }}
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ subtitle || totalText }}</p>
            </div>
            <div class="text-right">
                <p class="mono text-2xl font-extrabold text-hadir">{{ formatPercent(stats.summary.hadir_percentage) }}</p>
                <p class="text-[11px] font-medium text-slate-500">tingkat kehadiran</p>
            </div>
        </div>

        <div class="mb-2 flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full" :style="{ width: `${stats.summary.hadir_percentage}%`, background: 'var(--hadir)' }" />
            <div class="h-full" :style="{ width: `${stats.summary.alfa_percentage}%`, background: 'var(--alfa)' }" />
            <div class="h-full" :style="{ width: `${stats.summary.izin_percentage}%`, background: 'var(--izin)' }" />
        </div>
        <div class="mb-4 flex flex-wrap gap-2 text-xs">
            <span class="chip chip-hadir">Hadir {{ formatNumber(stats.summary.hadir) }} ({{ formatPercent(stats.summary.hadir_percentage) }})</span>
            <span class="chip chip-alfa">Alfa {{ formatNumber(stats.summary.alfa) }} ({{ formatPercent(stats.summary.alfa_percentage) }})</span>
            <span class="chip chip-izin">Izin {{ formatNumber(stats.summary.izin) }} ({{ formatPercent(stats.summary.izin_percentage) }})</span>
        </div>

        <TrendChart :trend="stats.trend" :height="chartHeight" />
    </section>
</template>
