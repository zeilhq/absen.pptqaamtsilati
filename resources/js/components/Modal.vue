<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{ open: boolean; title?: string; maxWidth?: string; subtitle?: string }>(),
    { maxWidth: 'max-w-lg', title: '', subtitle: '' },
);
const emit = defineEmits<{ close: [] }>();

const page = usePage();
const roleClass = computed(() => `role-${(page.props.auth as { user?: { role?: string } } | undefined)?.user?.role ?? 'admin'}`);

function onKey(event: KeyboardEvent) {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

watch(
    () => props.open,
    (isOpen) => {
        document.body.style.overflow = isOpen ? 'hidden' : '';
    },
);

onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            :class="roleClass"
            class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
        >
            <div class="anim-fade absolute inset-0 bg-slate-900/45" @click="emit('close')" />

            <div
                class="anim-modal card relative z-10 flex max-h-[92dvh] w-full flex-col rounded-b-none sm:rounded-2xl"
                :class="maxWidth"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
            >
                <div class="flex items-start justify-between gap-4 border-b border-line px-4 py-3.5 sm:px-5">
                    <div>
                        <h2 class="font-display text-base font-bold text-ink">{{ title }}</h2>
                        <p v-if="subtitle" class="mt-0.5 text-xs text-slate-500">{{ subtitle }}</p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-icon btn-motion -mr-1" aria-label="Tutup" @click="emit('close')">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="overflow-y-auto px-4 py-4 sm:px-5">
                    <slot />
                </div>

                <div v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 border-t border-line px-4 py-3 sm:px-5">
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
