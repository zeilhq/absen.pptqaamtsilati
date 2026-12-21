<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Sparkles } from 'lucide-vue-next';

const props = defineProps<{
    roleLabel: string;
    subtitle: string;
    periodLabel: string;
    badgeText?: string;
}>();

const page = usePage();
const authUser = computed(
    () =>
        (page.props.auth as { user?: { name?: string; photo_url?: string | null } } | undefined)
            ?.user,
);

const userName = computed(() => authUser.value?.name ?? props.roleLabel);
const userPhotoUrl = computed(() => authUser.value?.photo_url ?? null);
const userInitials = computed(() =>
    userName.value
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join(''),
);

const greetingMeta = computed(() => {
    const h = new Date().getHours();
    if (h < 11) {
        return {
            time: 'Selamat Pagi',
            quote: 'Awali pagi dengan basmalah & niat tulus mencari ridha Allah.',
        };
    }
    if (h < 15) {
        return {
            time: 'Selamat Siang',
            quote: 'Istiqamah menjaga amanah ilmu dan keteladanan bagi para santri.',
        };
    }
    if (h < 18) {
        return {
            time: 'Selamat Sore',
            quote: 'Setiap ketekunan dalam membimbing santri adalah amal jariyah.',
        };
    }
    return {
        time: 'Selamat Malam',
        quote: 'Evaluasi hari ini dengan syukur, persiapkan esok yang lebih baik.',
    };
});
</script>

<template>
    <section
        class="card-enter relative overflow-hidden rounded-[var(--radius-lg)] p-5 shadow-md sm:p-6"
        style="background: var(--invert-bg); color: var(--invert-ink); --delay: 0ms"
    >
        <!-- Subtle decorative highlight glow -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-14 -right-14 h-44 w-44 rounded-full opacity-20 blur-2xl"
            style="background: var(--accent)"
        />

        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                <img
                    v-if="userPhotoUrl"
                    :src="userPhotoUrl"
                    :alt="userName"
                    class="h-16 w-16 shrink-0 rounded-2xl object-cover ring-2 ring-current/25 sm:h-[68px] sm:w-[68px]"
                />
                <div
                    v-else
                    class="mono flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl text-lg font-bold shadow-sm ring-2 ring-current/20 sm:h-[68px] sm:w-[68px]"
                    style="background: var(--surface); color: var(--ink)"
                >
                    {{ userInitials }}
                </div>

                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 text-xs font-semibold opacity-85">
                        <span>Assalamu'alaikum,</span>
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold"
                            style="background: var(--surface); color: var(--ink)"
                        >
                            <Sparkles class="h-2.5 w-2.5" />
                            {{ greetingMeta.time }}
                        </span>
                    </p>

                    <h2
                        class="font-display mt-0.5 truncate text-xl font-extrabold tracking-tight sm:text-[26px]"
                    >
                        {{ userName }}
                    </h2>

                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <span
                            class="rounded-full border border-current/25 px-2.5 py-0.5 text-[10.5px] font-bold tracking-wide uppercase opacity-95"
                        >
                            {{ roleLabel }}
                        </span>
                        <span class="text-[11px] opacity-75">· {{ periodLabel }}</span>
                    </div>

                    <p class="mt-1.5 text-xs leading-relaxed opacity-80">
                        {{ greetingMeta.quote }}
                        <span class="hidden sm:inline">· {{ subtitle }}</span>
                    </p>
                </div>
            </div>

            <!-- Quick action buttons moved inside the highlight greeting box -->
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 lg:shrink-0">
                <slot name="actions" />
            </div>
        </div>
    </section>
</template>
