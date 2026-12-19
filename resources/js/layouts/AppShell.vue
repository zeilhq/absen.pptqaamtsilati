<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch, type Component } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Bot,
    CalendarClock,
    CalendarOff,
    CheckCircle2,
    ChevronDown,
    ClipboardCheck,
    ClipboardList,
    Eye,
    FileText,
    GraduationCap,
    Layers,
    LayoutDashboard,
    LogOut,
    Menu,
    MessageCircle,
    Moon,
    PanelLeftClose,
    PanelLeftOpen,
    Search,
    Send,
    Sun,
    TrendingUp,
    Users,
    X,
} from 'lucide-vue-next';
import PeriodToggle from '@/components/PeriodToggle.vue';
import { useActiveIndicator } from '@/composables/useActiveIndicator';
import { logout } from '@/routes';
import adminRoutes from '@/routes/admin';
import supervisorRoutes from '@/routes/supervisor';
import akademikRoutes from '@/routes/akademik';
import pengajarRoutes from '@/routes/pengajar';

interface NavSubItem {
    label: string;
    href: string;
}

interface NavItem {
    label: string;
    href: string;
    icon: Component;
    extra?: string[];
    key?: string;
    children?: NavSubItem[];
}

interface NavGroup {
    label?: string;
    items: NavItem[];
}

defineProps<{ title: string; subtitle?: string; showPeriod?: boolean }>();

const page = usePage();

const user = computed(
    () =>
        (
            page.props.auth as {
                user: {
                    id: number;
                    name: string;
                    role: string;
                    role_label: string;
                    username: string;
                };
            }
        ).user,
);
const role = computed(() => user.value.role);
const roleClass = computed(() => `role-${role.value}`);

const academicGroups = computed<Array<{ id: number; name: string; code: string | null }>>(
    () =>
        (
            page.props as {
                academicGroups?: Array<{ id: number; name: string; code: string | null }>;
            }
        ).academicGroups ?? [],
);

function buildAcademicSubItems(baseHref: string): NavSubItem[] {
    if (!academicGroups.value.length) {
        return [];
    }

    return [
        { label: 'Semua Akademik', href: baseHref },
        ...academicGroups.value.map((group) => ({
            label: group.name,
            href: `${baseHref}?academic_group_id=${group.id}`,
        })),
    ];
}

const navGroupsByRole = computed<Record<string, NavGroup[]>>(() => ({
    admin: [
        {
            label: 'Utama',
            items: [
                { label: 'Dashboard', href: adminRoutes.dashboard.url(), icon: LayoutDashboard },
                {
                    key: 'admin-attendance',
                    label: 'Absensi',
                    href: adminRoutes.attendance.index.url(),
                    icon: ClipboardList,
                    children: buildAcademicSubItems(adminRoutes.attendance.index.url()),
                },
            ],
        },
        {
            label: 'Master Data',
            items: [
                {
                    key: 'admin-students',
                    label: 'Data Anak',
                    href: adminRoutes.students.index.url(),
                    icon: GraduationCap,
                    children: buildAcademicSubItems(adminRoutes.students.index.url()),
                },
                { label: 'Daftar Pengajar', href: adminRoutes.teachers.index.url(), icon: Users },
                {
                    key: 'admin-groups',
                    label: 'Kelompok',
                    href: adminRoutes.groups.index.url(),
                    icon: Layers,
                    children: buildAcademicSubItems(adminRoutes.groups.index.url()),
                },
            ],
        },
        {
            label: 'Akademik',
            items: [
                {
                    key: 'admin-academics',
                    label: 'Akademik & Jam KBM',
                    href: adminRoutes.academics.index.url(),
                    icon: CalendarClock,
                    extra: ['/admin/schedules'],
                    children: buildAcademicSubItems(adminRoutes.academics.index.url()),
                },
                {
                    key: 'admin-tests',
                    label: 'Hasil Tes',
                    href: adminRoutes.tests.index.url(),
                    icon: ClipboardCheck,
                    children: buildAcademicSubItems(adminRoutes.tests.index.url()),
                },
                {
                    key: 'admin-promotions',
                    label: 'Kenaikan Tingkat',
                    href: adminRoutes.promotions.index.url(),
                    icon: TrendingUp,
                    children: buildAcademicSubItems(adminRoutes.promotions.index.url()),
                },
            ],
        },
        {
            label: 'Laporan & Otomasi',
            items: [
                {
                    key: 'admin-reports',
                    label: 'Laporan Rekap',
                    href: adminRoutes.reports.index.url(),
                    icon: FileText,
                    children: buildAcademicSubItems(adminRoutes.reports.index.url()),
                },
                {
                    label: 'Notifikasi Telegram',
                    href: adminRoutes.telegram.index.url(),
                    icon: Send,
                },
                { label: 'AI Agent', href: adminRoutes.aiAgent.index.url(), icon: Bot },
            ],
        },
    ],
    supervisor: [
        {
            label: 'Utama',
            items: [
                {
                    label: 'Dashboard',
                    href: supervisorRoutes.dashboard.url(),
                    icon: LayoutDashboard,
                },
                {
                    label: 'Absensi Pengajar',
                    href: supervisorRoutes.teacherAttendance.index.url(),
                    icon: ClipboardCheck,
                },
            ],
        },
        {
            label: 'Koordinasi',
            items: [
                {
                    label: 'ACC Izin Pengajar',
                    href: supervisorRoutes.leaveRequests.index.url(),
                    icon: CalendarOff,
                },
                {
                    label: 'Pantauan & Koordinasi',
                    href: supervisorRoutes.monitoring.index.url(),
                    icon: Eye,
                },
                {
                    label: 'Log WhatsApp',
                    href: supervisorRoutes.waLogs.index.url(),
                    icon: MessageCircle,
                },
            ],
        },
    ],
    akademik: [
        {
            label: 'Utama',
            items: [
                { label: 'Dashboard', href: akademikRoutes.dashboard.url(), icon: LayoutDashboard },
                {
                    label: 'Absensi Santri',
                    href: akademikRoutes.studentAttendance.index.url(),
                    icon: ClipboardList,
                },
            ],
        },
        {
            label: 'Akademik',
            items: [
                {
                    label: 'Input Izin Pengajar',
                    href: akademikRoutes.leaveRequests.index.url(),
                    icon: CalendarOff,
                },
                {
                    label: 'Kenaikan Tingkat',
                    href: akademikRoutes.promotions.index.url(),
                    icon: TrendingUp,
                },
                {
                    label: 'Laporan PDF Santri',
                    href: akademikRoutes.reports.index.url(),
                    icon: GraduationCap,
                },
            ],
        },
    ],
    pengajar: [
        {
            label: 'Utama',
            items: [
                { label: 'Dashboard', href: pengajarRoutes.dashboard.url(), icon: LayoutDashboard },
                {
                    label: 'Absensi Santri',
                    href: pengajarRoutes.studentAttendance.index.url(),
                    icon: ClipboardList,
                },
            ],
        },
        {
            label: 'Laporan',
            items: [
                {
                    label: 'Laporan PDF Santri',
                    href: pengajarRoutes.reports.index.url(),
                    icon: GraduationCap,
                },
            ],
        },
    ],
}));

const navGroups = computed<NavGroup[]>(() => navGroupsByRole.value[role.value] ?? []);
const navItems = computed<NavItem[]>(() => navGroups.value.flatMap((g) => g.items));

const openMenuKey = ref<string | null>(null);

function toggleMenu(key: string) {
    openMenuKey.value = openMenuKey.value === key ? null : key;
}

function isMenuOpen(item: NavItem): boolean {
    if (!item.key || !item.children?.length) {
        return false;
    }
    if (openMenuKey.value !== null) {
        return openMenuKey.value === item.key;
    }

    return isActive(item);
}

function isSubActive(subHref: string): boolean {
    const current = page.url;
    if (subHref.includes('?')) {
        return current === subHref;
    }

    return (
        currentPath.value === subHref.replace(/\/+$/, '') && !current.includes('academic_group_id=')
    );
}

const currentPath = computed(() => {
    const url = page.url;

    return (url.split('?')[0] || '/').replace(/\/+$/, '') || '/';
});

function isActive(item: NavItem): boolean {
    const href = item.href.replace(/\/+$/, '');
    if (currentPath.value === href || currentPath.value.startsWith(`${href}/`)) {
        return true;
    }
    return (item.extra ?? []).some(
        (prefix) => currentPath.value === prefix || currentPath.value.startsWith(`${prefix}/`),
    );
}

const activeIndex = computed(() => navItems.value.findIndex((item) => isActive(item)));
const { indicatorStyle } = useActiveIndicator(activeIndex, 40, 4);

const mobileOpen = ref(false);
watch(currentPath, () => {
    mobileOpen.value = false;
});

/* Flash toast */
const toast = ref<{ type: 'success' | 'error'; text: string } | null>(null);
let toastTimer: number | undefined;

function dismissToast() {
    toast.value = null;
    if (toastTimer) {
        window.clearTimeout(toastTimer);
    }
}

watch(
    () => (page.props as { flash?: { success?: string | null; error?: string | null } }).flash,
    (flash) => {
        if (!flash) {
            return;
        }
        if (flash.success) {
            toast.value = { type: 'success', text: flash.success };
        } else if (flash.error) {
            toast.value = { type: 'error', text: flash.error };
        } else {
            return;
        }
        if (toastTimer) {
            window.clearTimeout(toastTimer);
        }
        toastTimer = window.setTimeout(() => {
            toast.value = null;
        }, 4500);
    },
    { immediate: true, deep: true },
);

onBeforeUnmount(() => {
    if (toastTimer) {
        window.clearTimeout(toastTimer);
    }
    if (clockTimer) {
        window.clearInterval(clockTimer);
    }
});

const now = ref(new Date());
const clockTimer = window.setInterval(() => {
    now.value = new Date();
}, 1000);

const timeText = computed(() =>
    new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    })
        .format(now.value)
        .replaceAll('.', ':'),
);

const gregorianText = computed(() =>
    new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(now.value),
);

const hijriText = computed(() => {
    try {
        return new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(now.value);
    } catch {
        return new Intl.DateTimeFormat('id-ID-u-ca-islamic', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(now.value);
    }
});

function doLogout() {
    router.post(logout.url());
}

const sidebarMini = ref(false);

function toggleSidebar() {
    sidebarMini.value = !sidebarMini.value;
    try {
        localStorage.setItem('pptqa-sidebar-mini', sidebarMini.value ? '1' : '0');
    } catch {
        // ignore storage errors
    }
}

try {
    if (localStorage.getItem('pptqa-sidebar-mini') === '1') {
        sidebarMini.value = true;
    }
} catch {
    // ignore storage errors
}

const isDark = ref(true);

function applyTheme(dark: boolean) {
    isDark.value = dark;
    document.documentElement.classList.toggle('theme-light', !dark);
    try {
        localStorage.setItem('pptqa-theme', dark ? 'dark' : 'light');
    } catch {
        // ignore storage errors
    }
}

function toggleTheme() {
    applyTheme(!isDark.value);
}

try {
    const saved = localStorage.getItem('pptqa-theme');
    if (saved === 'light') {
        applyTheme(false);
    }
} catch {
    // ignore storage errors
}
</script>

<template>
    <div :class="roleClass" class="min-h-dvh bg-canvas text-ink">
        <div
            class="grid min-h-dvh w-full grid-cols-1 transition-[grid-template-columns] duration-200"
            :class="
                sidebarMini
                    ? 'lg:grid-cols-[76px_minmax(0,1fr)]'
                    : 'lg:grid-cols-[264px_minmax(0,1fr)]'
            "
        >
            <!-- Desktop sidebar (solid full-height) -->
            <aside
                class="sticky top-0 hidden h-dvh min-h-[540px] flex-col overflow-hidden border-r border-line bg-surface lg:flex"
            >
                <div
                    class="flex h-16 shrink-0 items-center px-4"
                    :class="sidebarMini ? 'justify-center gap-0' : 'justify-between gap-2'"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] text-base font-extrabold"
                            style="background: var(--ink); color: var(--surface)"
                            :title="sidebarMini ? 'Absensi PPTQA' : undefined"
                        >
                            A
                        </div>
                        <div v-if="!sidebarMini" class="min-w-0 leading-tight">
                            <p
                                class="truncate font-display text-[16px] font-bold tracking-tight text-ink"
                            >
                                Absensi PPTQA
                            </p>
                            <p class="truncate text-[11px] font-medium text-muted">
                                Sistem Kehadiran Terpadu
                            </p>
                        </div>
                    </div>
                    <button
                        v-if="!sidebarMini"
                        type="button"
                        class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-[9px] border border-line text-muted transition-colors hover:bg-[color:var(--surface-2)] hover:text-ink"
                        title="Kecilkan sidebar"
                        aria-label="Kecilkan sidebar"
                        @click="toggleSidebar"
                    >
                        <PanelLeftClose class="h-4 w-4" />
                    </button>
                </div>
                <div v-if="sidebarMini" class="mb-2 flex justify-center">
                    <button
                        type="button"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-[9px] border border-line text-muted transition-colors hover:bg-[color:var(--surface-2)] hover:text-ink"
                        title="Perluas sidebar"
                        aria-label="Perluas sidebar"
                        @click="toggleSidebar"
                    >
                        <PanelLeftOpen class="h-4 w-4" />
                    </button>
                </div>

                <nav
                    class="relative flex-1 space-y-0.5 overflow-y-auto px-3 py-2"
                    aria-label="Navigasi utama"
                >
                    <ul
                        v-for="group in navGroups"
                        :key="group.label ?? 'group'"
                        class="space-y-0.5"
                    >
                        <li v-for="item in group.items" :key="item.href">
                            <div v-if="item.children?.length && !sidebarMini" class="space-y-0.5">
                                <button
                                    type="button"
                                    class="nav-item relative z-10 flex h-10 w-full cursor-pointer items-center gap-3 rounded-[10px] px-3 text-left text-[13.5px] font-semibold transition-colors"
                                    :class="
                                        isActive(item)
                                            ? 'bg-[color:var(--surface-2)] text-ink'
                                            : 'text-muted hover:bg-[color:var(--surface-2)] hover:text-ink'
                                    "
                                    :aria-expanded="isMenuOpen(item)"
                                    @click="toggleMenu(item.key!)"
                                >
                                    <component :is="item.icon" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                                    <ChevronDown
                                        class="h-3.5 w-3.5 shrink-0 opacity-70 transition-transform duration-200"
                                        :class="{ 'rotate-180': isMenuOpen(item) }"
                                    />
                                </button>
                                <Transition
                                    enter-active-class="transition-all duration-200 ease-out"
                                    enter-from-class="max-h-0 -translate-y-1 opacity-0"
                                    enter-to-class="max-h-96 translate-y-0 opacity-100"
                                    leave-active-class="transition-all duration-150 ease-in"
                                    leave-from-class="max-h-96 translate-y-0 opacity-100"
                                    leave-to-class="max-h-0 -translate-y-1 opacity-0"
                                >
                                    <div
                                        v-if="isMenuOpen(item)"
                                        class="mt-0.5 ml-[22px] flex flex-col gap-0.5 overflow-hidden border-l border-line pl-2.5"
                                    >
                                        <Link
                                            v-for="sub in item.children"
                                            :key="sub.href"
                                            :href="sub.href"
                                            class="relative flex min-h-[32px] items-center rounded-[8px] px-2 text-[12.5px] transition-all duration-200"
                                            :class="
                                                isSubActive(sub.href)
                                                    ? 'bg-[color:var(--surface-2)] font-semibold text-ink before:absolute before:top-1.5 before:bottom-1.5 before:-left-[11px] before:w-[2px] before:rounded-full before:bg-[color:var(--ink)]'
                                                    : 'font-medium text-muted hover:translate-x-0.5 hover:bg-[color:var(--surface-2)] hover:text-ink'
                                            "
                                            :aria-current="
                                                isSubActive(sub.href) ? 'page' : undefined
                                            "
                                        >
                                            <span class="truncate">{{ sub.label }}</span>
                                        </Link>
                                    </div>
                                </Transition>
                            </div>
                            <Link
                                v-else
                                :href="item.href"
                                class="nav-item relative z-10 flex items-center rounded-[10px] text-[13.5px] font-semibold transition-colors"
                                :class="[
                                    sidebarMini
                                        ? 'mx-auto h-10 w-10 justify-center px-0'
                                        : 'h-10 gap-3 px-3',
                                    !isActive(item) &&
                                        'text-muted hover:bg-[color:var(--surface-2)] hover:text-ink',
                                ]"
                                :style="
                                    isActive(item)
                                        ? {
                                              background: 'var(--accent)',
                                              color: 'var(--accent-ink)',
                                          }
                                        : undefined
                                "
                                :title="sidebarMini ? item.label : undefined"
                                :aria-current="isActive(item) ? 'page' : undefined"
                            >
                                <component :is="item.icon" class="h-[18px] w-[18px] shrink-0" />
                                <span v-if="!sidebarMini" class="truncate">{{ item.label }}</span>
                            </Link>
                        </li>
                    </ul>
                </nav>

                <div class="border-t border-line p-3">
                    <div
                        class="flex items-center rounded-xl border border-line bg-[color:var(--surface-2)]"
                        :class="sidebarMini ? 'justify-center p-2' : 'gap-3 px-3 py-2.5'"
                    >
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                            style="background: var(--ink); color: var(--surface)"
                            :title="sidebarMini ? `${user.name} (${user.role_label})` : undefined"
                        >
                            {{ user.name.slice(0, 2).toUpperCase() }}
                        </div>
                        <div v-if="!sidebarMini" class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ user.name }}</p>
                            <p class="truncate text-[11px] text-muted">{{ user.role_label }}</p>
                        </div>
                        <button
                            v-if="!sidebarMini"
                            type="button"
                            class="btn btn-ghost btn-icon btn-motion"
                            title="Keluar"
                            aria-label="Keluar"
                            @click="doLogout"
                        >
                            <LogOut class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </aside>

            <!-- Mobile drawer -->
            <Teleport to="body">
                <div v-if="mobileOpen" :class="roleClass" class="fixed inset-0 z-50 lg:hidden">
                    <div
                        class="anim-fade absolute inset-0 bg-black/70 backdrop-blur-xs"
                        @click="mobileOpen = false"
                    />
                    <aside
                        class="anim-drawer relative flex h-full w-72 max-w-[85vw] flex-col border-r border-line bg-surface shadow-2xl"
                    >
                        <div
                            class="flex h-16 items-center justify-between border-b border-line px-4"
                        >
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="flex h-9 w-9 items-center justify-center rounded-xl text-sm font-extrabold text-[#0a0a0a]"
                                    style="background: var(--accent)"
                                >
                                    A
                                </div>
                                <p class="font-display text-[15px] font-extrabold text-ink">
                                    Absensi PPTQA
                                </p>
                            </div>
                            <button
                                type="button"
                                class="btn btn-ghost btn-icon"
                                aria-label="Tutup menu"
                                @click="mobileOpen = false"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                        <nav
                            class="relative flex-1 space-y-0.5 overflow-y-auto px-3 py-2"
                            aria-label="Navigasi seluler"
                        >
                            <ul
                                v-for="group in navGroups"
                                :key="group.label ?? 'group'"
                                class="space-y-0.5"
                            >
                                <li v-for="item in group.items" :key="item.href">
                                    <div v-if="item.children?.length" class="space-y-0.5">
                                        <button
                                            type="button"
                                            class="nav-item relative z-10 flex h-10 w-full cursor-pointer items-center gap-3 rounded-[10px] px-3 text-left text-[13.5px] font-semibold transition-colors"
                                            :class="
                                                isActive(item)
                                                    ? 'bg-[color:var(--surface-2)] text-ink'
                                                    : 'text-muted hover:bg-[color:var(--surface-2)] hover:text-ink'
                                            "
                                            :aria-expanded="isMenuOpen(item)"
                                            @click="toggleMenu(item.key!)"
                                        >
                                            <component
                                                :is="item.icon"
                                                class="h-[18px] w-[18px] shrink-0"
                                            />
                                            <span class="min-w-0 flex-1 truncate">{{
                                                item.label
                                            }}</span>
                                            <ChevronDown
                                                class="h-3.5 w-3.5 shrink-0 opacity-70 transition-transform duration-200"
                                                :class="{ 'rotate-180': isMenuOpen(item) }"
                                            />
                                        </button>
                                        <div
                                            v-if="isMenuOpen(item)"
                                            class="mt-0.5 ml-[22px] flex flex-col gap-0.5 border-l border-line pl-2.5"
                                        >
                                            <Link
                                                v-for="sub in item.children"
                                                :key="sub.href"
                                                :href="sub.href"
                                                class="flex min-h-[32px] items-center rounded-[8px] px-2 text-[12.5px] transition-colors"
                                                :class="
                                                    isSubActive(sub.href)
                                                        ? 'bg-[color:var(--surface-2)] font-semibold text-ink'
                                                        : 'font-medium text-muted hover:bg-[color:var(--surface-2)] hover:text-ink'
                                                "
                                            >
                                                <span class="truncate">{{ sub.label }}</span>
                                            </Link>
                                        </div>
                                    </div>
                                    <Link
                                        v-else
                                        :href="item.href"
                                        class="nav-item relative z-10 flex h-10 items-center gap-3 rounded-[10px] px-3 text-[13.5px] font-semibold transition-colors"
                                        :class="
                                            !isActive(item) &&
                                            'text-muted hover:bg-[color:var(--surface-2)] hover:text-ink'
                                        "
                                        :style="
                                            isActive(item)
                                                ? {
                                                      background: 'var(--accent)',
                                                      color: 'var(--accent-ink)',
                                                  }
                                                : undefined
                                        "
                                    >
                                        <component
                                            :is="item.icon"
                                            class="h-[18px] w-[18px] shrink-0"
                                        />
                                        <span class="truncate">{{ item.label }}</span>
                                    </Link>
                                </li>
                            </ul>
                        </nav>
                        <div class="border-t border-line p-3">
                            <div
                                class="flex items-center gap-3 rounded-xl border border-line bg-[color:var(--surface-2)] px-3 py-2.5"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">
                                        {{ user.name }}
                                    </p>
                                    <p class="truncate text-[11px] text-muted">
                                        {{ user.role_label }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm btn-motion"
                                    @click="doLogout"
                                >
                                    <LogOut class="h-3.5 w-3.5" /> Keluar
                                </button>
                            </div>
                        </div>
                    </aside>
                </div>
            </Teleport>

            <div class="min-w-0">
                <!-- Horalo topbar -->
                <header
                    class="no-print sticky top-0 z-20 backdrop-blur"
                    style="background: color-mix(in srgb, var(--frame) 90%, transparent)"
                >
                    <div
                        class="flex min-h-[56px] flex-wrap items-center gap-2 px-4 py-2.5 sm:px-5 lg:flex-nowrap"
                    >
                        <button
                            type="button"
                            class="btn btn-outline btn-icon btn-motion lg:hidden"
                            aria-label="Buka menu"
                            @click="mobileOpen = true"
                        >
                            <Menu class="h-5 w-5" />
                        </button>

                        <slot name="topbar">
                            <div
                                class="hidden h-[42px] w-full max-w-[420px] min-w-0 flex-1 items-center gap-2.5 rounded-[10px] border border-line bg-surface px-3 text-muted transition-colors hover:border-[color:var(--ink)]/20 focus-within:border-[color:var(--ink)]/30 sm:flex"
                            >
                                <Search class="h-4 w-4 shrink-0" />
                                <input
                                    type="text"
                                    :placeholder="`Cari di ${title}...`"
                                    class="min-w-0 flex-1 border-0 bg-transparent text-sm text-ink placeholder:text-muted outline-none"
                                    aria-label="Pencarian cepat"
                                />
                                <kbd
                                    class="mono shrink-0 rounded-[5px] border border-line bg-[color:var(--surface-2)] px-1.5 py-0.5 text-[10px] text-muted"
                                >
                                    Ctrl K
                                </kbd>
                            </div>
                        </slot>

                        <div
                            class="flex h-[40px] shrink-0 items-center gap-2 rounded-[10px] border border-line bg-surface px-2.5 sm:h-[42px] sm:gap-3 sm:px-3"
                            aria-label="Waktu dan tanggal"
                        >
                            <span class="mono text-xs font-bold text-ink sm:text-sm">{{
                                timeText
                            }}</span>
                            <span class="h-5 w-px bg-[color:var(--line)]" />
                            <div class="leading-tight">
                                <p class="text-[10px] font-semibold text-ink sm:text-[11px]">
                                    {{ gregorianText }}
                                </p>
                                <p class="text-[9.5px] font-medium text-muted sm:text-[10px]">
                                    {{ hijriText }}
                                </p>
                            </div>
                        </div>

                        <div class="hidden flex-1 sm:block" />

                        <div class="ml-auto flex items-center gap-2">
                            <PeriodToggle v-if="showPeriod !== false" />
                            <button
                                type="button"
                                class="btn btn-outline btn-icon btn-motion"
                                :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
                                :aria-label="
                                    isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'
                                "
                                @click="toggleTheme"
                            >
                                <Sun v-if="isDark" class="h-4 w-4" />
                                <Moon v-else class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </header>

                <main class="w-full px-4 pt-3 pb-6 sm:px-5 sm:pt-4">
                    <div
                        class="no-print mb-[18px] flex flex-col items-start justify-between gap-2.5 sm:flex-row sm:items-end sm:gap-4"
                    >
                        <div class="min-w-0">
                            <h1
                                class="font-display text-[clamp(26px,2.6vw,32px)] leading-[1.08] font-bold tracking-[-0.03em] text-ink"
                            >
                                {{ title }}
                            </h1>
                            <p v-if="subtitle" class="mt-1.5 text-[13px] text-[#8a8a8a]">
                                {{ subtitle }}
                            </p>
                        </div>
                        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                            <slot name="actions" />
                        </div>
                    </div>

                    <slot />
                </main>
            </div>
        </div>

        <!-- Flash toast -->
        <Teleport to="body">
            <div
                v-if="toast"
                :class="roleClass"
                class="pointer-events-none fixed inset-x-4 top-4 z-[70] flex justify-center sm:justify-end"
            >
                <div
                    class="anim-rise card pointer-events-auto flex max-w-md items-start gap-3 px-4 py-3 shadow-lg"
                    :class="
                        toast.type === 'success' ? 'border-[#5fd08a]/40' : 'border-[#f0645c]/40'
                    "
                    role="status"
                >
                    <CheckCircle2
                        v-if="toast.type === 'success'"
                        class="mt-0.5 h-5 w-5 shrink-0 text-hadir"
                    />
                    <AlertCircle v-else class="mt-0.5 h-5 w-5 shrink-0 text-alfa" />
                    <p class="text-sm font-medium text-ink">{{ toast.text }}</p>
                    <button
                        type="button"
                        class="btn btn-ghost btn-icon !h-7 !w-7 shrink-0"
                        aria-label="Tutup notifikasi"
                        @click="dismissToast"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </Teleport>
    </div>
</template>
