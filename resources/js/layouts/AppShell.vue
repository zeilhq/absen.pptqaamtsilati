<script lang="ts">
let lastDockPill: { left: number; width: number } | null = null;
</script>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch, type Component } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Bell,
    Bot,
    CalendarCheck2,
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
    Repeat,
    Search,
    Send,
    Settings,
    Sun,
    TrendingUp,
    UserCheck,
    Users,
    X,
} from 'lucide-vue-next';
import Modal from '@/components/Modal.vue';
import PeriodToggle from '@/components/PeriodToggle.vue';
import SlidingTabs from '@/components/SlidingTabs.vue';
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

defineProps<{
    title: string;
    subtitle?: string;
    showPeriod?: boolean;
    hideSubTabs?: boolean;
    backHref?: string;
    inlineActions?: boolean;
}>();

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

interface NotificationModalPayload {
    title: string;
    author: string;
    date: string;
    content: string;
}

interface NotificationItem {
    key: string;
    title: string;
    description: string;
    count: number;
    href: string | null;
    tone: string;
    modal?: NotificationModalPayload | null;
}

const notifications = computed<NotificationItem[]>(
    () =>
        (
            page.props as {
                notifications?: NotificationItem[];
            }
        ).notifications ?? [],
);

const totalNotificationCount = computed(() =>
    notifications.value.reduce((sum, item) => sum + item.count, 0),
);
const pendingLeaveCount = computed(
    () => notifications.value.find((n) => n.key === 'pending_leaves')?.count ?? 0,
);
const notifOpen = ref(false);
const activeNotifModal = ref<{
    open: boolean;
    title: string;
    author: string;
    date: string;
    content: string;
    href: string | null;
}>({
    open: false,
    title: '',
    author: '',
    date: '',
    content: '',
    href: null,
});

function openNotificationModal(item: NotificationItem) {
    notifOpen.value = false;
    if (!item.modal) {
        return;
    }
    activeNotifModal.value = {
        open: true,
        title: item.modal.title,
        author: item.modal.author,
        date: item.modal.date,
        content: item.modal.content,
        href: item.href,
    };
}

const academicGroups = computed<Array<{ id: number; name: string; code: string | null }>>(
    () =>
        (
            page.props as {
                academicGroups?: Array<{ id: number; name: string; code: string | null }>;
            }
        ).academicGroups ?? [],
);

const hasActiveSubstitution = computed<boolean>(() =>
    Boolean((page.props as { hasActiveSubstitution?: boolean }).hasActiveSubstitution),
);

const hasTestInputAccess = computed<boolean>(() =>
    Boolean((page.props as { hasTestInputAccess?: boolean }).hasTestInputAccess),
);

const allowedMenuKeys = computed<string[]>(
    () =>
        (
            page.props as {
                allowedMenuKeys?: string[];
            }
        ).allowedMenuKeys ?? [],
);

function isMenuAllowed(item: NavItem): boolean {
    if (!['supervisor', 'akademik', 'pengajar'].includes(role.value)) {
        return true;
    }

    return item.key ? allowedMenuKeys.value.includes(item.key) : true;
}

const unhandledAlfaCount = computed<number>(
    () => (page.props as { unhandledAlfaCount?: number }).unhandledAlfaCount ?? 0,
);

function hasRedDot(item: NavItem): boolean {
    if (
        pendingLeaveCount.value > 0 &&
        (item.href === '/admin/leave-requests' ||
            item.href === supervisorRoutes.leaveRequests.index.url())
    ) {
        return true;
    }
    if (
        unhandledAlfaCount.value > 0 &&
        (item.href === '/admin/monitoring' ||
            item.href === supervisorRoutes.monitoring.index.url() ||
            item.href === '/akademik/monitoring')
    ) {
        return true;
    }
    return false;
}

function redDotTitle(item: NavItem): string {
    if (
        item.href === '/admin/leave-requests' ||
        item.href === supervisorRoutes.leaveRequests.index.url()
    ) {
        return `${pendingLeaveCount.value} izin pengajar menunggu ACC`;
    }
    return `${unhandledAlfaCount.value} santri alfa belum ditindak hari ini`;
}

function buildAcademicSubItems(baseHref: string, includeAll = false): NavSubItem[] {
    if (!academicGroups.value.length) {
        return [];
    }

    const items = academicGroups.value.map((group) => ({
        label: group.name,
        href: `${baseHref}?academic_group_id=${group.id}`,
    }));

    return includeAll ? [{ label: 'Semua Akademik', href: baseHref }, ...items] : items;
}

const navGroupsByRole = computed<Record<string, NavGroup[]>>(() => ({
    admin: [
        {
            label: 'Utama',
            items: [
                { label: 'Dashboard', href: adminRoutes.dashboard.url(), icon: LayoutDashboard },
                {
                    key: 'admin-students',
                    label: 'Data Anak',
                    href: adminRoutes.students.index.url(),
                    icon: GraduationCap,
                    children: buildAcademicSubItems(adminRoutes.students.index.url()),
                },
                {
                    key: 'admin-attendance',
                    label: 'Absensi',
                    href: adminRoutes.attendance.index.url(),
                    icon: ClipboardList,
                    children: [
                        ...buildAcademicSubItems(adminRoutes.attendance.index.url(), false),
                        {
                            label: 'Libur',
                            href: `${adminRoutes.attendance.index.url()}?tab=libur`,
                        },
                    ],
                },
                {
                    label: 'Pengganti Pengajar',
                    href: '/admin/substitutions',
                    icon: Repeat,
                },
                {
                    label: 'ACC Izin Pengajar',
                    href: '/admin/leave-requests',
                    icon: CalendarOff,
                },
                {
                    label: 'Pantauan & Koordinasi',
                    href: '/admin/monitoring',
                    icon: Eye,
                },
            ],
        },
        {
            label: 'Master Data',
            items: [
                {
                    key: 'admin-teachers',
                    label: 'Daftar Pengurus',
                    href: adminRoutes.teachers.index.url(),
                    icon: Users,
                    children: [
                        ...buildAcademicSubItems(adminRoutes.teachers.index.url(), false),
                        {
                            label: 'Supervisor',
                            href: `${adminRoutes.teachers.index.url()}?role=supervisor`,
                        },
                        {
                            label: 'Admin',
                            href: `${adminRoutes.teachers.index.url()}?role=admin`,
                        },
                    ],
                },
                {
                    key: 'admin-groups',
                    label: 'Kelompok',
                    href: adminRoutes.groups.index.url(),
                    icon: Layers,
                    children: buildAcademicSubItems(adminRoutes.groups.index.url(), false),
                },
            ],
        },
        {
            label: 'Akademik',
            items: [
                {
                    key: 'admin-academics',
                    label: 'Jam KBM',
                    href: adminRoutes.schedules.index.url(),
                    icon: CalendarClock,
                    extra: ['/admin/academics'],
                    children: buildAcademicSubItems(adminRoutes.schedules.index.url(), false),
                },
                {
                    key: 'admin-tests',
                    label: 'Hasil Tes',
                    href: adminRoutes.tests.index.url(),
                    icon: ClipboardCheck,
                    children: buildAcademicSubItems(adminRoutes.tests.index.url(), false),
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
                    children: [
                        ...buildAcademicSubItems(adminRoutes.reports.index.url(), false),
                        {
                            label: 'Supervisor',
                            href: `${adminRoutes.reports.index.url()}?scope=supervisor`,
                        },
                    ],
                },
                {
                    label: 'Notifikasi Telegram',
                    href: adminRoutes.telegram.index.url(),
                    icon: Send,
                },
                { label: 'AI Agent', href: adminRoutes.aiAgent.index.url(), icon: Bot },
                { label: 'Pengaturan', href: '/admin/settings', icon: Settings },
                { label: 'Pengaturan Akun', href: '/admin/account', icon: UserCheck },
            ],
        },
    ],
    supervisor: [
        {
            label: 'Utama',
            items: [
                {
                    key: 'supervisor-dashboard',
                    label: 'Dashboard',
                    href: supervisorRoutes.dashboard.url(),
                    icon: LayoutDashboard,
                },
                {
                    key: 'supervisor-students',
                    label: 'Data Anak',
                    href: '/supervisor/students',
                    icon: GraduationCap,
                    children: buildAcademicSubItems('/supervisor/students'),
                },
                {
                    key: 'supervisor-teacher-attendance',
                    label: 'Absensi Pengajar',
                    href: supervisorRoutes.teacherAttendance.index.url(),
                    icon: UserCheck,
                },
                ...(hasActiveSubstitution.value
                    ? [
                          {
                              key: 'supervisor-student-attendance',
                              label: 'Absensi Santri',
                              href: '/supervisor/student-attendance',
                              icon: CalendarCheck2,
                          },
                      ]
                    : []),
            ],
        },
        {
            label: 'Koordinasi',
            items: [
                {
                    key: 'supervisor-leave-requests',
                    label: 'ACC Izin Pengajar',
                    href: supervisorRoutes.leaveRequests.index.url(),
                    icon: CalendarOff,
                },
                {
                    key: 'supervisor-holidays',
                    label: 'Libur KBM',
                    href: '/supervisor/holidays',
                    icon: CalendarClock,
                },
                {
                    key: 'supervisor-substitutions',
                    label: 'Pengganti Pengajar',
                    href: '/supervisor/substitutions',
                    icon: Repeat,
                },
                {
                    key: 'supervisor-groups',
                    label: 'Kelompok',
                    href: '/supervisor/groups',
                    icon: Layers,
                    children: buildAcademicSubItems('/supervisor/groups', false),
                },
                {
                    key: 'supervisor-tests',
                    label: 'Hasil Tes',
                    href: '/supervisor/tests',
                    icon: ClipboardCheck,
                    children: buildAcademicSubItems('/supervisor/tests', false),
                },
                {
                    key: 'supervisor-monitoring',
                    label: 'Pantauan & Koordinasi',
                    href: supervisorRoutes.monitoring.index.url(),
                    icon: Eye,
                },
                {
                    key: 'supervisor-reports',
                    label: 'Export Laporan',
                    href: '/supervisor/reports',
                    icon: FileText,
                },
                {
                    key: 'supervisor-account',
                    label: 'Pengaturan Akun',
                    href: '/supervisor/account',
                    icon: Settings,
                },
            ],
        },
    ],
    akademik: [
        {
            label: 'Utama',
            items: [
                { key: 'akademik-dashboard', label: 'Dashboard', href: akademikRoutes.dashboard.url(), icon: LayoutDashboard },
                {
                    key: 'akademik-students',
                    label: 'Data Anak',
                    href: '/akademik/students',
                    icon: Users,
                    children: buildAcademicSubItems('/akademik/students'),
                },
                {
                    key: 'akademik-student-attendance',
                    label: 'Absensi Santri',
                    href: akademikRoutes.studentAttendance.index.url(),
                    icon: CalendarCheck2,
                },
            ],
        },
        {
            label: 'Akademik',
            items: [
                {
                    key: 'akademik-leave-requests',
                    label: 'Input Izin Pengajar',
                    href: akademikRoutes.leaveRequests.index.url(),
                    icon: CalendarOff,
                },
                {
                    key: 'akademik-teacher-monitoring',
                    label: 'Absen Pengajar',
                    href: '/akademik/teacher-monitoring',
                    icon: UserCheck,
                },
                {
                    key: 'akademik-student-monitoring',
                    label: 'Monitor Santri',
                    href: '/akademik/student-monitoring',
                    icon: Eye,
                },
                {
                    key: 'akademik-monitoring',
                    label: 'Pemantauan',
                    href: '/akademik/monitoring',
                    icon: AlertCircle,
                },
                {
                    key: 'akademik-tests',
                    label: 'Hasil Tes',
                    href: '/akademik/tests',
                    icon: ClipboardCheck,
                },
                {
                    key: 'akademik-promotions',
                    label: 'Kenaikan Tingkat',
                    href: akademikRoutes.promotions.index.url(),
                    icon: TrendingUp,
                },
                {
                    key: 'akademik-reports',
                    label: 'Laporan PDF Santri',
                    href: akademikRoutes.reports.index.url(),
                    icon: GraduationCap,
                },
                {
                    key: 'akademik-account',
                    label: 'Pengaturan Akun',
                    href: '/akademik/account',
                    icon: Settings,
                },
            ],
        },
    ],
    pengajar: [
        {
            label: 'Utama',
            items: [
                { key: 'pengajar-dashboard', label: 'Dashboard', href: pengajarRoutes.dashboard.url(), icon: LayoutDashboard },
                {
                    key: 'pengajar-students',
                    label: 'Data Anak',
                    href: '/pengajar/students',
                    icon: GraduationCap,
                    children: buildAcademicSubItems('/pengajar/students'),
                },
                {
                    key: 'pengajar-student-attendance',
                    label: 'Absensi Santri',
                    href: pengajarRoutes.studentAttendance.index.url(),
                    icon: CalendarCheck2,
                },
                ...(hasTestInputAccess.value
                    ? [
                          {
                              key: 'pengajar-tests',
                              label: 'Hasil Tes',
                              href: '/pengajar/tests',
                              icon: ClipboardCheck,
                          },
                      ]
                    : []),
            ],
        },
        {
            label: 'Laporan',
            items: [
                {
                    key: 'pengajar-reports',
                    label: 'Laporan PDF Santri',
                    href: pengajarRoutes.reports.index.url(),
                    icon: GraduationCap,
                },
                {
                    key: 'pengajar-account',
                    label: 'Pengaturan Akun',
                    href: '/pengajar/account',
                    icon: Settings,
                },
            ],
        },
    ],
}));

const navGroups = computed<NavGroup[]>(() =>
    (navGroupsByRole.value[role.value] ?? [])
        .map((group) => ({
            ...group,
            items: group.items.filter(isMenuAllowed),
        }))
        .filter((group) => group.items.length > 0),
);
const navItems = computed<NavItem[]>(() => navGroups.value.flatMap((g) => g.items));
const hasMobileDock = computed(
    () => role.value === 'supervisor' || role.value === 'akademik' || role.value === 'pengajar',
);
const dockCenterHref = computed(() => {
    if (role.value === 'supervisor') {
        return supervisorRoutes.teacherAttendance.index.url();
    }
    if (role.value === 'akademik') {
        return akademikRoutes.studentAttendance.index.url();
    }
    if (role.value === 'pengajar') {
        return pengajarRoutes.studentAttendance.index.url();
    }
    return '';
});
const mobileDockItems = computed<NavItem[]>(() => {
    const items = navItems.value
        .filter((i) => role.value === 'pengajar' || !i.key?.endsWith('-students'))
        .slice(0, 5);
    const centerHref = dockCenterHref.value;
    const centerItem = items.find((i) => i.href === centerHref);
    if (!centerItem) {
        return items;
    }
    const others = items.filter((i) => i.href !== centerHref);
    const splitAt = others.length <= 2 ? 1 : 2;
    return [...others.slice(0, splitAt), centerItem, ...others.slice(splitAt, splitAt + 2)];
});
const activeSubItems = computed<NavSubItem[]>(
    () => navItems.value.find((item) => isActive(item))?.children ?? [],
);

/* Sliding pill animation for Supervisor mobile dock */
const dockTrackRef = ref<HTMLElement | null>(null);
const dockItemEls = new Map<string, HTMLElement>();
const dockPill = ref<{ left: number; width: number; visible: boolean }>({
    left: lastDockPill?.left ?? 0,
    width: lastDockPill?.width ?? 44,
    visible: Boolean(lastDockPill),
});

function setDockItemRef(href: string, el: unknown) {
    const domEl = (el as { $el?: HTMLElement } | null)?.$el ?? (el as HTMLElement | null);
    if (domEl instanceof HTMLElement) {
        dockItemEls.set(href, domEl);
    } else {
        dockItemEls.delete(href);
    }
}

function updateDockPill() {
    const track = dockTrackRef.value;
    if (!track) {
        return;
    }
    const activeItem = mobileDockItems.value.find(
        (i) => i.href !== dockCenterHref.value && isActive(i),
    );
    if (!activeItem) {
        dockPill.value = { ...dockPill.value, visible: false };
        return;
    }
    const el = dockItemEls.get(activeItem.href);
    if (!el) {
        dockPill.value = { ...dockPill.value, visible: false };
        return;
    }
    const pillWidth = 44;
    const left = el.offsetLeft + (el.offsetWidth - pillWidth) / 2;
    lastDockPill = { left, width: pillWidth };
    dockPill.value = { left, width: pillWidth, visible: true };
}

onMounted(() => {
    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            updateDockPill();
        });
    });
    window.addEventListener('resize', updateDockPill);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', updateDockPill);
});

watch(
    () => [page.url, role.value],
    () => {
        nextTick(() => updateDockPill());
    },
);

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

interface TodayKbmSlot {
    academic: string;
    label: string;
    start: string;
    end: string;
    is_holiday: boolean;
    holiday_reason: string | null;
}

const todayKbmSchedules = computed<TodayKbmSlot[]>(
    () => (page.props as { todayKbmSchedules?: TodayKbmSlot[] }).todayKbmSchedules ?? [],
);
const kbmOpen = ref(false);

const currentKbmBanner = computed(() => {
    const hh = String(now.value.getHours()).padStart(2, '0');
    const mm = String(now.value.getMinutes()).padStart(2, '0');
    const current = `${hh}:${mm}`;
    const slots = todayKbmSchedules.value;

    const active = slots.filter((s) => s.start <= current && current < s.end);
    if (active.length > 0) {
        const allHoliday = active.every((s) => s.is_holiday);
        const summary = active.map((s) => `${s.label} ${s.academic}`).join(' · ');
        return {
            tone: allHoliday ? ('holiday' as const) : ('active' as const),
            mobileLabel: allHoliday ? 'Libur' : 'KBM Berlangsung',
            title: allHoliday ? 'KBM Libur' : 'Sedang KBM',
            detail: summary,
            sub: allHoliday
                ? active.find((s) => s.holiday_reason)?.holiday_reason || 'Libur terjadwal'
                : `${active[0].start}–${active[0].end} WIB`,
            items: active,
        };
    }

    const upcoming = slots.filter((s) => s.start > current);
    if (upcoming.length > 0) {
        const nextStart = upcoming[0].start;
        const nextBatch = upcoming.filter((s) => s.start === nextStart);
        return {
            tone: 'upcoming' as const,
            mobileLabel: 'KBM Berikutnya',
            title: 'KBM Berikutnya',
            detail: nextBatch.map((s) => `${s.label} ${s.academic}`).join(' · '),
            sub: `Mulai ${nextStart} WIB`,
            items: nextBatch,
        };
    }

    return {
        tone: 'idle' as const,
        mobileLabel: slots.length ? 'KBM Selesai' : 'Libur / Kosong',
        title: 'Status KBM',
        detail: slots.length ? 'KBM hari ini selesai' : 'Tidak ada jadwal KBM',
        sub: slots.length ? `${slots.length} sesi terjadwal` : 'Hari ini',
        items: slots,
    };
});

const gregorianText = computed(() =>
    new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(now.value),
);

const hijriOffset = ref<number>(0);

function readHijriOffset() {
    try {
        const saved = Number(localStorage.getItem('pptqa-hijri-offset') ?? 0);
        hijriOffset.value = Number.isFinite(saved) && saved >= -2 && saved <= 2 ? saved : 0;
    } catch {
        hijriOffset.value = 0;
    }
}

readHijriOffset();
const onHijriChanged = () => readHijriOffset();
window.addEventListener('pptqa-hijri-changed', onHijriChanged);

onBeforeUnmount(() => {
    window.removeEventListener('pptqa-hijri-changed', onHijriChanged);
});

const hijriText = computed(() => {
    const adjusted = new Date(now.value);
    adjusted.setDate(adjusted.getDate() + hijriOffset.value);
    try {
        return new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(adjusted);
    } catch {
        return new Intl.DateTimeFormat('id-ID-u-ca-islamic', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(adjusted);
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
                        <img
                            :src="'/images/logo-pptqa.jpg'"
                            alt="Logo PPTQA"
                            class="h-9 w-9 shrink-0 rounded-[10px] object-cover ring-1 ring-line"
                            :title="sidebarMini ? 'Absensi PPTQA' : undefined"
                        />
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
                                <span v-if="!sidebarMini" class="flex-1 truncate">{{
                                    item.label
                                }}</span>
                                <span
                                    v-if="hasRedDot(item)"
                                    class="h-2.5 w-2.5 shrink-0 rounded-full bg-alfa ring-2 ring-[color:var(--surface)]"
                                    :title="redDotTitle(item)"
                                />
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
                                <img
                                    :src="'/images/logo-pptqa.jpg'"
                                    alt="Logo PPTQA"
                                    class="h-9 w-9 rounded-xl object-cover ring-1 ring-line"
                                />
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
                        class="mx-auto flex min-h-[56px] max-w-[1280px] flex-wrap items-center gap-2 px-4 py-2.5 sm:px-5 lg:flex-nowrap"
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

                        <!-- Live KBM status badge next to clock & calendar -->
                        <div class="relative shrink-0">
                            <button
                                type="button"
                                class="flex h-[40px] shrink-0 cursor-pointer items-center gap-2 rounded-[10px] border px-3 text-xs font-bold transition-all sm:h-[42px]"
                                :class="
                                    currentKbmBanner.tone === 'active'
                                        ? 'border-hadir/45 bg-hadir-soft text-hadir-ink'
                                        : currentKbmBanner.tone === 'holiday'
                                          ? 'border-izin/45 bg-izin-soft text-izin-ink'
                                          : 'border-line bg-surface text-muted opacity-65 hover:opacity-100'
                                "
                                :title="`${currentKbmBanner.title}: ${currentKbmBanner.detail} (${currentKbmBanner.sub})`"
                                :aria-expanded="kbmOpen"
                                aria-label="Status KBM saat ini"
                                @click="kbmOpen = !kbmOpen"
                            >
                                <span
                                    class="h-2 w-2 shrink-0 rounded-full"
                                    :class="
                                        currentKbmBanner.tone === 'active'
                                            ? 'animate-pulse bg-hadir'
                                            : currentKbmBanner.tone === 'holiday'
                                              ? 'bg-izin'
                                              : 'bg-[color:var(--muted)]/50'
                                    "
                                />
                                <span>{{
                                    currentKbmBanner.tone === 'holiday' ? 'KBM Libur' : 'KBM'
                                }}</span>
                            </button>

                            <div
                                v-if="kbmOpen"
                                class="fixed inset-0 z-40"
                                @click="kbmOpen = false"
                            />
                            <div
                                v-if="kbmOpen"
                                class="anim-rise absolute left-0 z-50 mt-2 w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-line bg-[color:var(--surface)] shadow-xl"
                            >
                                <div
                                    class="flex items-center justify-between border-b border-line px-4 py-3"
                                >
                                    <p class="text-xs font-bold text-ink">
                                        {{ currentKbmBanner.title }}
                                    </p>
                                    <span class="chip chip-neutral mono !px-2 !py-0.5 !text-[10px]">
                                        {{ currentKbmBanner.items.length }} KBM
                                    </span>
                                </div>

                                <div
                                    v-if="currentKbmBanner.items.length === 0"
                                    class="px-4 py-6 text-center text-xs text-muted"
                                >
                                    Tidak ada jadwal KBM hari ini.
                                </div>
                                <ul
                                    v-else
                                    class="max-h-72 divide-y divide-[color:var(--line)] overflow-y-auto"
                                >
                                    <li
                                        v-for="(slot, idx) in currentKbmBanner.items"
                                        :key="`${slot.academic}-${slot.label}-${idx}`"
                                        class="flex items-start justify-between gap-3 px-4 py-2.5"
                                    >
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-ink">
                                                {{ slot.label }} · {{ slot.academic }}
                                            </p>
                                            <p class="mono mt-0.5 text-[11px] text-muted">
                                                {{ slot.start }}–{{ slot.end }} WIB
                                            </p>
                                            <p
                                                v-if="slot.is_holiday && slot.holiday_reason"
                                                class="mt-0.5 text-[11px] text-izin-ink"
                                            >
                                                Libur: {{ slot.holiday_reason }}
                                            </p>
                                        </div>
                                        <span
                                            class="chip shrink-0 !px-2 !py-0.5 !text-[10px] font-bold"
                                            :class="
                                                slot.is_holiday
                                                    ? 'chip-izin'
                                                    : currentKbmBanner.tone === 'active'
                                                      ? 'chip-hadir'
                                                      : 'chip-neutral'
                                            "
                                        >
                                            {{
                                                slot.is_holiday
                                                    ? 'Libur'
                                                    : currentKbmBanner.tone === 'active'
                                                      ? 'Berlangsung'
                                                      : 'Jadwal'
                                            }}
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="hidden flex-1 sm:block" />

                        <div class="ml-auto flex shrink-0 items-center gap-2">
                            <PeriodToggle v-if="showPeriod !== false" />
                            <div
                                v-if="
                                    role === 'admin' ||
                                    role === 'supervisor' ||
                                    role === 'akademik' ||
                                    role === 'pengajar'
                                "
                                class="relative"
                            >
                                <button
                                    type="button"
                                    class="btn btn-outline btn-icon btn-motion relative !h-[40px] !w-[40px] !rounded-[10px]"
                                    title="Notifikasi"
                                    aria-label="Notifikasi"
                                    @click="notifOpen = !notifOpen"
                                >
                                    <Bell class="h-4 w-4" />
                                    <span
                                        v-if="totalNotificationCount > 0"
                                        class="mono absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-alfa px-1 text-[9.5px] font-bold text-white"
                                    >
                                        {{
                                            totalNotificationCount > 99
                                                ? '99+'
                                                : totalNotificationCount
                                        }}
                                    </span>
                                </button>
                                <div
                                    v-if="notifOpen"
                                    class="fixed inset-0 z-40"
                                    @click="notifOpen = false"
                                />
                                <div
                                    v-if="notifOpen"
                                    class="anim-rise absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-line bg-[color:var(--surface)] shadow-xl"
                                >
                                    <div
                                        class="flex items-center justify-between border-b border-line px-4 py-3"
                                    >
                                        <p class="text-xs font-bold text-ink">Notifikasi</p>
                                        <span
                                            class="chip chip-neutral mono !px-2 !py-0.5 !text-[10px]"
                                        >
                                            {{ notifications.length }} hal
                                        </span>
                                    </div>
                                    <div
                                        v-if="notifications.length === 0"
                                        class="px-4 py-8 text-center text-xs text-muted"
                                    >
                                        Semua beres, tidak ada pemberitahuan baru.
                                    </div>
                                    <ul
                                        v-else
                                        class="max-h-96 divide-y divide-[color:var(--line)] overflow-y-auto"
                                    >
                                        <li v-for="item in notifications" :key="item.key">
                                            <button
                                                v-if="item.modal"
                                                type="button"
                                                class="flex w-full cursor-pointer items-start justify-between gap-3 px-4 py-3 text-left transition-colors hover:bg-[color:var(--surface-2)]"
                                                @click="openNotificationModal(item)"
                                            >
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-bold text-ink">
                                                        {{ item.title }}
                                                    </p>
                                                    <p class="mt-0.5 text-[11px] text-muted">
                                                        {{ item.description }}
                                                    </p>
                                                </div>
                                                <span
                                                    class="chip chip-neutral shrink-0 !px-2 !py-0.5 !text-[10px] font-bold"
                                                >
                                                    Pesan
                                                </span>
                                            </button>
                                            <Link
                                                v-else-if="item.href"
                                                :href="item.href"
                                                class="flex items-start justify-between gap-3 px-4 py-3 transition-colors hover:bg-[color:var(--surface-2)]"
                                                @click="notifOpen = false"
                                            >
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-bold text-ink">
                                                        {{ item.title }}
                                                    </p>
                                                    <p class="mt-0.5 text-[11px] text-muted">
                                                        {{ item.description }}
                                                    </p>
                                                </div>
                                                <span
                                                    class="chip mono shrink-0 !px-2 !py-0.5 !text-[10px] font-bold"
                                                    :class="
                                                        item.tone === 'alfa'
                                                            ? 'chip-alfa'
                                                            : 'chip-izin'
                                                    "
                                                >
                                                    {{ item.count }}
                                                </span>
                                            </Link>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="btn btn-outline btn-icon btn-motion !h-[40px] !w-[40px] !rounded-[10px]"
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

                <main
                    class="mx-auto w-full max-w-[1280px] px-4 pt-3 sm:px-5 sm:pt-4"
                    :class="hasMobileDock ? 'pb-24 lg:pb-6' : 'pb-6'"
                >
                    <div
                        class="no-print mb-[18px] flex justify-between gap-2.5 sm:flex-row sm:items-end sm:gap-4"
                        :class="inlineActions ? 'flex-row items-center' : 'flex-col items-start'"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2.5">
                                <Link
                                    v-if="backHref"
                                    :href="backHref"
                                    class="btn btn-outline btn-icon btn-motion !h-9 !w-9 shrink-0"
                                    title="Kembali"
                                    aria-label="Kembali"
                                >
                                    <ArrowLeft class="h-4 w-4" />
                                </Link>
                                <h1
                                    class="font-display text-[clamp(26px,2.6vw,32px)] leading-[1.08] font-bold tracking-[-0.03em] text-ink"
                                >
                                    {{ title }}
                                </h1>
                            </div>
                            <p v-if="subtitle" class="mt-1.5 text-[13px] text-muted">
                                {{ subtitle }}
                            </p>
                        </div>
                        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                            <slot name="actions" />
                        </div>
                    </div>

                    <!-- Animated sliding academic pill bar -->
                    <SlidingTabs
                        v-if="activeSubItems.length && !hideSubTabs"
                        class="mb-[18px]"
                        aria-label="Sub-menu akademik"
                        :items="
                            activeSubItems.map((sub) => ({
                                key: sub.href,
                                label: sub.label,
                                href: sub.href,
                                active: isSubActive(sub.href),
                            }))
                        "
                    />

                    <slot />
                </main>
            </div>
        </div>

        <!-- Mobile floating bottom navigation dock (Supervisor, Akademik, Pengajar) -->
        <nav
            v-if="hasMobileDock && mobileDockItems.length"
            class="mobile-dock no-print fixed inset-x-3 bottom-3 z-40 mx-auto h-[64px] max-w-md rounded-2xl lg:hidden"
            aria-label="Navigasi bawah seluler"
        >
            <div
                ref="dockTrackRef"
                class="relative z-10 flex h-full items-center justify-around px-2"
            >
                <!-- Animated sliding active box -->
                <span
                    aria-hidden="true"
                    class="pointer-events-none absolute top-1/2 h-10 -translate-y-1/2 rounded-xl shadow-sm transition-[left,width,opacity] duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
                    :style="{
                        left: `${dockPill.left}px`,
                        width: `${dockPill.width}px`,
                        opacity: dockPill.visible ? 1 : 0,
                        background: 'var(--accent)',
                    }"
                />
                <template v-for="item in mobileDockItems" :key="`dock-${item.href}`">
                    <div
                        v-if="item.href === dockCenterHref"
                        class="relative z-10 flex w-16 shrink-0 items-center justify-center"
                    >
                        <Link
                            :href="item.href"
                            class="flex h-[50px] w-[50px] items-center justify-center rounded-full shadow-md transition-all active:scale-95"
                            :class="
                                isActive(item)
                                    ? 'scale-[1.04] ring-4 ring-[color:var(--accent)]/35'
                                    : 'ring-4 ring-[color:var(--accent)]/15'
                            "
                            style="background: var(--accent); color: var(--accent-ink)"
                            :title="item.label"
                            :aria-label="item.label"
                        >
                            <component :is="item.icon" class="h-6 w-6" :stroke-width="2.2" />
                        </Link>
                    </div>
                    <Link
                        v-else
                        :ref="(el) => setDockItemRef(item.href, el)"
                        :href="item.href"
                        class="relative z-10 flex min-w-0 flex-1 flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-semibold transition-colors"
                        :class="isActive(item) ? '' : 'text-muted hover:text-ink'"
                        :style="isActive(item) ? { color: 'var(--accent-ink)' } : undefined"
                        :title="item.label"
                        :aria-label="item.label"
                    >
                        <span class="relative flex h-5 w-5 items-center justify-center">
                            <component :is="item.icon" class="h-4 w-4 shrink-0" />
                            <span
                                v-if="hasRedDot(item)"
                                class="absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full bg-alfa ring-1 ring-[color:var(--surface)]"
                            />
                        </span>
                        <span v-if="!isActive(item)" class="max-w-full truncate leading-tight">
                            {{ item.label }}
                        </span>
                    </Link>
                </template>
            </div>
        </nav>

        <!-- Modal detail pesan catatan koordinasi dari notifikasi -->
        <Modal
            :open="activeNotifModal.open"
            :title="activeNotifModal.title"
            max-width="max-w-md"
            @close="activeNotifModal.open = false"
        >
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    <span class="chip chip-neutral !px-2 !py-0.5 !text-[10px] font-semibold">
                        {{ activeNotifModal.author }}
                    </span>
                    <span v-if="activeNotifModal.date">{{ activeNotifModal.date }}</span>
                </div>
                <div
                    class="rounded-xl border border-line bg-[color:var(--surface-2)]/50 p-3.5 text-sm leading-relaxed whitespace-pre-line text-ink"
                >
                    {{ activeNotifModal.content }}
                </div>
            </div>
            <template #footer>
                <div class="flex items-center justify-end gap-2">
                    <Link
                        v-if="activeNotifModal.href"
                        :href="activeNotifModal.href"
                        class="btn btn-outline"
                        @click="activeNotifModal.open = false"
                    >
                        Buka Koordinasi
                    </Link>
                    <button
                        type="button"
                        class="btn btn-primary"
                        @click="activeNotifModal.open = false"
                    >
                        Tutup
                    </button>
                </div>
            </template>
        </Modal>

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
