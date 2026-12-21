<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

const lastPillByGroup = new Map<string, { left: number; width: number }>();

export interface SlidingTabItem {
    key: string | number;
    label: string;
    prefix?: string;
    href?: string;
    active: boolean;
}

const props = withDefaults(
    defineProps<{
        items: SlidingTabItem[];
        ariaLabel?: string;
        variant?: 'pill' | 'underline';
    }>(),
    { variant: 'pill' },
);

const emit = defineEmits<{
    (e: 'select', key: string | number): void;
}>();

const containerRef = ref<HTMLElement | null>(null);
const itemRefs = ref<HTMLElement[]>([]);
const pillStyle = ref<{ transform: string; width: string; opacity: string }>({
    transform: 'translateX(0px)',
    width: '0px',
    opacity: '0',
});

function setItemRef(el: unknown, index: number) {
    if (el instanceof HTMLElement) {
        itemRefs.value[index] = el;
    } else if (el && typeof el === 'object' && '$el' in el) {
        const node = (el as { $el: unknown }).$el;
        if (node instanceof HTMLElement) {
            itemRefs.value[index] = node;
        }
    }
}

function updatePill(animate = true) {
    const activeIndex = props.items.findIndex((item) => item.active);
    const activeEl = itemRefs.value[activeIndex];
    if (!activeEl) {
        pillStyle.value = { transform: 'translateX(0px)', width: '0px', opacity: '0' };
        return;
    }

    const next = { left: activeEl.offsetLeft, width: activeEl.offsetWidth };
    const groupKey = `${props.variant}:${props.ariaLabel ?? 'default'}`;

    if (!animate) {
        const prev = lastPillByGroup.get(groupKey);
        if (prev && (prev.left !== next.left || prev.width !== next.width)) {
            pillStyle.value = {
                transform: `translateX(${prev.left}px)`,
                width: `${prev.width}px`,
                opacity: '1',
            };
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    pillStyle.value = {
                        transform: `translateX(${next.left}px)`,
                        width: `${next.width}px`,
                        opacity: '1',
                    };
                });
            });
            lastPillByGroup.set(groupKey, next);
            return;
        }
    }

    pillStyle.value = {
        transform: `translateX(${next.left}px)`,
        width: `${next.width}px`,
        opacity: '1',
    };
    lastPillByGroup.set(groupKey, next);
}

let resizeObserver: ResizeObserver | null = null;

onMounted(() => {
    void nextTick(() => {
        updatePill(false);
        if (containerRef.value && typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(() => updatePill(true));
            resizeObserver.observe(containerRef.value);
        }
    });
});

onBeforeUnmount(() => {
    resizeObserver?.disconnect();
});

watch(
    () => props.items.map((i) => `${i.key}:${i.active}`).join('|'),
    () => {
        void nextTick(() => updatePill(true));
    },
);
</script>

<template>
    <div
        class="no-print overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        :aria-label="ariaLabel"
    >
        <div
            v-if="variant === 'underline'"
            ref="containerRef"
            class="relative inline-flex min-w-full items-center gap-1 border-b border-line"
            role="tablist"
        >
            <!-- Sliding animated underline bar -->
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -bottom-px left-0 h-[2px] rounded-t-sm transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-[transform,width]"
                :style="{ ...pillStyle, background: 'var(--accent)' }"
            />

            <template v-for="(item, index) in items" :key="item.key">
                <Link
                    v-if="item.href"
                    :ref="(el) => setItemRef(el, index)"
                    :href="item.href"
                    preserve-state
                    preserve-scroll
                    role="tab"
                    :aria-selected="item.active"
                    class="relative z-10 inline-flex h-[40px] shrink-0 items-center gap-1.5 px-3.5 text-[13px] font-semibold whitespace-nowrap transition-colors duration-200"
                    :class="item.active ? 'text-ink' : 'text-muted hover:text-ink'"
                >
                    <span v-if="item.prefix" class="mono text-[11px] opacity-75">{{
                        item.prefix
                    }}</span>
                    <span>{{ item.label }}</span>
                </Link>
                <button
                    v-else
                    :ref="(el) => setItemRef(el, index)"
                    type="button"
                    role="tab"
                    :aria-selected="item.active"
                    class="relative z-10 inline-flex h-[40px] shrink-0 cursor-pointer items-center gap-1.5 px-3.5 text-[13px] font-semibold whitespace-nowrap transition-colors duration-200"
                    :class="item.active ? 'text-ink' : 'text-muted hover:text-ink'"
                    @click="emit('select', item.key)"
                >
                    <span v-if="item.prefix" class="mono text-[11px] opacity-75">{{
                        item.prefix
                    }}</span>
                    <span>{{ item.label }}</span>
                </button>
            </template>
        </div>

        <div
            v-else
            ref="containerRef"
            class="relative inline-flex min-w-max items-center rounded-[11px] border border-line bg-[color:var(--surface-2)] p-1"
            role="tablist"
        >
            <!-- Sliding animated pill bar -->
            <div
                aria-hidden="true"
                class="pointer-events-none absolute top-1 bottom-1 left-0 rounded-[8px] shadow-xs transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-[transform,width]"
                :style="{ ...pillStyle, background: 'var(--accent)' }"
            />

            <template v-for="(item, index) in items" :key="item.key">
                <Link
                    v-if="item.href"
                    :ref="(el) => setItemRef(el, index)"
                    :href="item.href"
                    preserve-state
                    preserve-scroll
                    role="tab"
                    :aria-selected="item.active"
                    class="relative z-10 inline-flex h-[34px] shrink-0 items-center gap-1.5 rounded-[8px] px-3.5 text-[13px] font-semibold whitespace-nowrap transition-colors duration-200"
                    :style="item.active ? { color: 'var(--accent-ink)' } : undefined"
                    :class="!item.active && 'text-muted hover:text-ink'"
                >
                    <span v-if="item.prefix" class="mono text-[11px] opacity-75">{{
                        item.prefix
                    }}</span>
                    <span>{{ item.label }}</span>
                </Link>
                <button
                    v-else
                    :ref="(el) => setItemRef(el, index)"
                    type="button"
                    role="tab"
                    :aria-selected="item.active"
                    class="relative z-10 inline-flex h-[34px] shrink-0 cursor-pointer items-center gap-1.5 rounded-[8px] px-3.5 text-[13px] font-semibold whitespace-nowrap transition-colors duration-200"
                    :style="item.active ? { color: 'var(--accent-ink)' } : undefined"
                    :class="!item.active && 'text-muted hover:text-ink'"
                    @click="emit('select', item.key)"
                >
                    <span v-if="item.prefix" class="mono text-[11px] opacity-75">{{
                        item.prefix
                    }}</span>
                    <span>{{ item.label }}</span>
                </button>
            </template>
        </div>
    </div>
</template>
