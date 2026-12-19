<script setup lang="ts">
import { computed } from 'vue';
import type { TrendBucket } from '@/lib/types';

const props = withDefaults(defineProps<{ trend: TrendBucket[]; height?: number }>(), { height: 208 });

const maxTotal = computed(() => Math.max(1, ...props.trend.map((b) => b.hadir + b.alfa + b.izin)));
const allZero = computed(() => props.trend.every((b) => b.hadir + b.alfa + b.izin === 0));
const dense = computed(() => props.trend.length > 16);

function barHeight(b: TrendBucket): string {
    return `${((b.hadir + b.alfa + b.izin) / maxTotal.value) * 100}%`;
}

function segHeight(count: number, b: TrendBucket): string {
    const total = b.hadir + b.alfa + b.izin;

    return total > 0 ? `${(count / total) * 100}%` : '0%';
}

function tooltip(b: TrendBucket): string {
    return `${b.label} — Hadir ${b.hadir}, Alfa ${b.alfa}, Izin ${b.izin}`;
}

function showLabel(index: number): boolean {
    if (!dense.value) {
        return true;
    }

    return index === 0 || index === props.trend.length - 1 || (index + 1) % 5 === 0;
}
</script>

<template>
    <div>
        <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-medium text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-hadir" /> Hadir</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-alfa" /> Alfa</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-izin" /> Izin</span>
        </div>

        <div class="relative">
            <div class="flex items-end gap-[2px] sm:gap-1" :style="{ height: `${height}px` }">
                <div
                    v-for="(b, index) in trend"
                    :key="b.key"
                    class="flex h-full min-w-0 flex-1 items-end justify-center"
                    :title="tooltip(b)"
                >
                    <div
                        class="chart-bar flex w-full max-w-[28px] flex-col-reverse overflow-hidden rounded-t-[5px] transition-opacity hover:opacity-80"
                        :style="{ height: barHeight(b), '--i': index }"
                    >
                        <div v-if="b.hadir > 0" :style="{ height: segHeight(b.hadir, b), background: 'var(--hadir)' }" />
                        <div v-if="b.alfa > 0" :style="{ height: segHeight(b.alfa, b), background: 'var(--alfa)' }" />
                        <div v-if="b.izin > 0" :style="{ height: segHeight(b.izin, b), background: 'var(--izin)' }" />
                    </div>
                </div>
            </div>

            <div v-if="allZero" class="absolute inset-0 flex items-center justify-center">
                <span class="chip chip-neutral bg-white/90 shadow-sm">Belum ada data absensi pada periode ini</span>
            </div>
        </div>

        <div class="mt-1.5 flex gap-[2px] sm:gap-1">
            <div v-for="(b, index) in trend" :key="b.key" class="min-w-0 flex-1 text-center">
                <span class="text-[10px] text-slate-400" :class="{ invisible: !showLabel(index) }">{{ b.label }}</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.chart-bar {
    transform-origin: bottom;
    animation: bar-grow 0.5s cubic-bezier(0.2, 0.8, 0.2, 1) both;
    animation-delay: calc(var(--i, 0) * 28ms);
}
</style>
