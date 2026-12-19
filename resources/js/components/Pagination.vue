<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import type { PageLink } from '@/lib/types';

const props = defineProps<{
    links: PageLink[];
    from?: number | null;
    to?: number | null;
    total?: number | null;
}>();

const prev = computed(() => props.links[0]);
const next = computed(() => props.links[props.links.length - 1]);
const pages = computed(() => props.links.slice(1, -1));
</script>

<template>
    <div v-if="links.length > 3" class="flex flex-wrap items-center justify-between gap-3 pt-3">
        <p class="text-xs text-slate-500">
            Menampilkan <span class="font-semibold text-slate-700">{{ from ?? 0 }}–{{ to ?? 0 }}</span> dari
            <span class="font-semibold text-slate-700">{{ total ?? 0 }}</span> data
        </p>
        <div class="flex items-center gap-1">
            <Link
                v-if="prev?.url"
                :href="prev.url"
                preserve-scroll
                class="btn btn-outline btn-sm btn-motion"
                aria-label="Sebelumnya"
            >
                <ChevronLeft class="h-3.5 w-3.5" />
            </Link>
            <span v-else class="btn btn-outline btn-sm pointer-events-none opacity-40"><ChevronLeft class="h-3.5 w-3.5" /></span>

            <template v-for="(link, i) in pages" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="btn btn-sm btn-motion min-w-8"
                    :class="link.active ? 'btn-primary' : 'btn-outline'"
                >
                    {{ link.label }}
                </Link>
                <span v-else class="px-1.5 text-xs text-slate-400">…</span>
            </template>

            <Link
                v-if="next?.url"
                :href="next.url"
                preserve-scroll
                class="btn btn-outline btn-sm btn-motion"
                aria-label="Berikutnya"
            >
                <ChevronRight class="h-3.5 w-3.5" />
            </Link>
            <span v-else class="btn btn-outline btn-sm pointer-events-none opacity-40"><ChevronRight class="h-3.5 w-3.5" /></span>
        </div>
    </div>
</template>
