<script setup lang="ts">
import { computed } from 'vue';
import { statusMeta } from '@/lib/status';

const props = defineProps<{
    status?: string | null;
    label?: string | null;
    dot?: boolean;
}>();

const meta = computed(() => statusMeta(props.status));
</script>

<template>
    <span class="chip" :class="meta.chip">
        <span v-if="dot !== false" class="h-1.5 w-1.5 rounded-full" :style="{ background: 'currentColor' }" />
        {{ label || meta.label }}
    </span>
</template>
