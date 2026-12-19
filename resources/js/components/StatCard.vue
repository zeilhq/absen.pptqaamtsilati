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

const display = computed(() =>
    typeof props.value === 'number' ? formatNumber(props.value) : props.value,
);
</script>

<template>
    <article
        class="card card-enter flex flex-col gap-1.5 px-[18px] py-4 transition-colors hover:border-[color:var(--ink)]/20"
        :style="{ '--delay': `${delay}ms` }"
    >
        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted">
            <component :is="icon" v-if="icon" class="h-[15px] w-[15px] shrink-0" />
            <span>{{ label }}</span>
        </span>
        <p
            class="font-display text-[clamp(24px,2.4vw,30px)] leading-[1.1] font-bold tracking-[-0.03em] text-ink"
        >
            {{ display
            }}<span
                v-if="suffix"
                class="ml-1 text-[13px] font-semibold tracking-normal text-muted"
                >{{ suffix }}</span
            >
        </p>
        <div v-if="hint" class="mono flex items-center gap-2 text-[10.5px] text-muted">
            <span class="inline-flex h-2 w-2 rounded-full" :style="{ background: toneStyle.fg }" />
            <span>{{ hint }}</span>
        </div>
    </article>
</template>
