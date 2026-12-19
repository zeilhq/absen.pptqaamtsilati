import { onBeforeUnmount, ref } from 'vue';

/**
 * Pasangan tombol berurutan: tombol ke-0 dan ke-1 (dan pasangan berikutnya) mendapat
 * stagger 75ms lewat --pair-index. Gaya hover/dim/active diatur CSS `.btn-pair`.
 *
 * Contoh:
 *   <div class="btn-pair">
 *     <button class="btn btn-primary pair-item" :style="pairStyle(0)">Simpan</button>
 *     <button class="btn btn-outline pair-item" :style="pairStyle(1)">Batal</button>
 *   </div>
 */
export function useButtonPair() {
    const pairStyle = (index: number): Record<string, string> => ({
        '--pair-index': String(index % 2),
    });

    return { pairStyle };
}

/**
 * Status loading / selesai untuk aksi async dengan anti-double-click.
 * `run('simpan', async () => { ... })` mengabaikan klik kedua selama aksi berjalan.
 */
export function useActionState(doneDuration = 1400) {
    const busy = ref<string | null>(null);
    const done = ref<string | null>(null);
    const timers: number[] = [];

    async function run(key: string, action: () => Promise<unknown> | void) {
        if (busy.value !== null) {
            return;
        }

        busy.value = key;

        try {
            await action();
            done.value = key;
            const timer = window.setTimeout(() => {
                if (done.value === key) {
                    done.value = null;
                }
            }, doneDuration);
            timers.push(timer);
        } finally {
            busy.value = null;
        }
    }

    onBeforeUnmount(() => {
        timers.forEach((timer) => window.clearTimeout(timer));
    });

    return { busy, done, run };
}
