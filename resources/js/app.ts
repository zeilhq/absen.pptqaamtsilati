import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h, type App as VueApp, type DefineComponent } from 'vue';
import '../css/app.css';

const appName = import.meta.env.VITE_APP_NAME || 'Absensi PPTQA';

const pages = import.meta.glob('./pages/**/*.vue', { eager: true }) as Record<
    string,
    { default: DefineComponent }
>;

/**
 * v-stagger: beri delay berurutan (maks 14 langkah) pada baris/anak daftar.
 * Contoh: <tbody v-stagger> atau <div v-stagger class="space-y-2">.
 */
const staggerDirective = {
    mounted(el: HTMLElement) {
        const selector = '[data-stagger], tbody > tr, .stagger-child';
        const items = el.matches('tbody, ul, ol, .stagger-root')
            ? Array.from(el.querySelectorAll<HTMLElement>(selector))
            : Array.from(el.children).filter((child): child is HTMLElement => child instanceof HTMLElement);

        items.forEach((item, index) => {
            item.classList.add('stagger-row');
            item.style.setProperty('--stagger', String(Math.min(index, 14)));
        });
    },
};

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: (name) => {
        const page = pages[`./pages/${name}.vue`];

        if (!page) {
            throw new Error(`Halaman Inertia tidak ditemukan: ${name}`);
        }

        return page;
    },
    setup({ el, App, props, plugin }) {
        const app: VueApp = createApp({ render: () => h(App, props) });
        app.use(plugin);
        app.directive('stagger', staggerDirective);
        app.mount(el);
    },
    progress: {
        color: 'var(--accent, #4f46e5)',
        showSpinner: false,
    },
});
