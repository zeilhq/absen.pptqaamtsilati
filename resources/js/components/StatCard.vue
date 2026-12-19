<script setup lang="ts">
import { computed, type Component } from 'vue';
import { formatNumber } from '@/lib/format';

type Tone = 'neutral' | 'hadir' | 'alfa' | 'izin' | 'accent' | 'warn';

const props = withDefaults(
    defineProps<{
        label: string;
        value: number | string;
        hint?: string;
        icon?: Component;
        tone?: Tone;
        delay?: number;
        suffix?: string;
    }>(),
    { tone: 'neutral', delay: 0, hint: '', suffix: '' },
);

const toneStyle = computed<Record<string, string>>(() => {
    const map: Record<Tone, { bg: string; fg: string }> = {
        neutral: { bg: '#222226', fg: '#d4d4cf' },
        hadir: { bg: 'var(--hadir-soft)', fg: 'var(--hadir-ink)' },
        alfa: { bg: 'var(--alfa-soft)', fg: 'var(--alfa-ink)' },
        izin: { bg: 'var(--izin-soft)', fg: 'var(--izin-ink)' },
        accent: { bg: 'var(--accent-soft)', fg: 'var(--accent-ink)' },
        warn: { bg: '#3a2a22', fg: '#f6c394' },
    };
    const t = map[props.tone];
    return { background: t.bg, color: t.fg };
});

const display = computed(() => (typeof props.value === 'number' ? formatNumber(props.value) : props.value));
</script>

<template>
    <div class="card card-pad card-enter relative overflow-hidden transition-colors hover:border-white/15" :style="{ '--delay': `${delay}ms` }">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold tracking-wider text-[#8a8a8a] uppercase">{{ label }}</p>
                <p class="mono mt-2 text-2xl font-bold tracking-tight text-ink sm:text-[30px]">
                    {{ display }}<span v-if="suffix" class="ml-1 text-sm font-semibold text-[#8a8a8a]">{{ suffix }}</span>
                </p>
                <p v-if="hint" class="mt-1.5 text-xs leading-relaxed text-[#8a8a8a]">{{ hint }}</p>
            </div>
            <div v-if="icon" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] border border-white/6" :style="toneStyle">
                <component :is="icon" class="h-5 w-5" />
            </div>
        </div>
    </div>
</template>
