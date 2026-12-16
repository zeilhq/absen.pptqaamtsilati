import { Link, router, usePage } from '@inertiajs/react';
import {
    Building2,
    CalendarDays,
    ChartNoAxesColumn,
    ChevronDown,
    Clock3,
    FolderOpen,
    LayoutGrid,
    ListChecks,
    LogOut,
    MoreHorizontal,
    PanelLeftClose,
    PanelLeftOpen,
    Settings,
    Umbrella,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { currentUser } from '@/data/horalo-mock';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';

type NavLeaf = {
    title: string;
    href: string;
    badge?: number;
};

type NavGroup = {
    title: string;
    icon: LucideIcon;
    href?: string;
    items?: NavLeaf[];
    badge?: number;
};

const NAV: NavGroup[] = [
    { title: 'Dashboard', icon: LayoutGrid, href: '/dashboard' },
    {
        title: 'Time Tracking',
        icon: Clock3,
        badge: 10,
        items: [
            { title: 'Timesheets', href: '/time?tab=timesheets' },
            { title: 'Live timer', href: '/time?tab=timer' },
            { title: 'Approvals', href: '/time?tab=approvals', badge: 10 },
        ],
    },
    {
        title: 'Attendance',
        icon: CalendarDays,
        items: [
            { title: 'Today', href: '/attendance?tab=today' },
            { title: 'Month view', href: '/attendance?tab=month' },
            { title: 'Shifts', href: '/attendance?tab=shifts' },
        ],
    },
    {
        title: 'Employees',
        icon: Users,
        items: [
            { title: 'Directory', href: '/employees?tab=directory' },
            { title: 'Teams', href: '/employees?tab=teams' },
            { title: 'Org chart', href: '/employees?tab=org' },
        ],
    },
    {
        title: 'Projects',
        icon: FolderOpen,
        items: [
            { title: 'All projects', href: '/projects?tab=all' },
            { title: 'Budgets', href: '/projects?tab=budgets' },
            { title: 'Clients', href: '/projects?tab=clients' },
        ],
    },
    { title: 'Tasks', icon: ListChecks, href: '/tasks' },
    {
        title: 'Office Management',
        icon: Building2,
        items: [
            { title: 'Desks', href: '/office?tab=desks' },
            { title: 'Rooms', href: '/office?tab=rooms' },
            { title: 'Equipment', href: '/office?tab=equipment' },
        ],
    },
    {
        title: 'Leave & Holidays',
        icon: Umbrella,
        badge: 4,
        items: [
            { title: 'Requests', href: '/leave?tab=requests', badge: 4 },
            { title: 'Calendar', href: '/leave?tab=calendar' },
            { title: 'Holidays', href: '/leave?tab=holidays' },
        ],
    },
    {
        title: 'Reports',
        icon: ChartNoAxesColumn,
        items: [
            { title: 'Hours', href: '/reports/hours' },
            { title: 'Productivity', href: '/reports/productivity' },
            { title: 'Export', href: '/reports/export' },
        ],
    },
    {
        title: 'Settings',
        icon: Settings,
        items: [
            { title: 'Profile', href: '/settings/profile' },
            { title: 'Workspace', href: '/settings/workspace' },
            { title: 'Notifications', href: '/settings/notifications' },
            { title: 'Appearance', href: '/settings/appearance' },
            { title: 'Data', href: '/settings/data' },
        ],
    },
];

function parseUrl(value: string): URL {
    return new URL(value, 'https://horalo.local');
}

function leafIsActive(url: string, href: string): boolean {
    const current = parseUrl(url);
    const target = parseUrl(href);
    const currentTab = current.searchParams.get('tab') ?? '';

    return (
        current.pathname === target.pathname &&
        currentTab === (target.searchParams.get('tab') ?? '')
    );
}

function groupIsActive(url: string, group: NavGroup): boolean {
    if (group.href) {
        const path = parseUrl(url).pathname;

        if (group.href === '/dashboard') {
            return path === '/dashboard' || path === '/admin/dashboard';
        }

        return path === parseUrl(group.href).pathname;
    }

    return (group.items ?? []).some((item) => leafIsActive(url, item.href));
}

type SidebarProps = {
    open?: boolean;
    onClose?: () => void;
    mini?: boolean;
    onToggleMini?: () => void;
};

export function AppSidebar({
    open = false,
    onClose,
    mini = false,
    onToggleMini,
}: SidebarProps) {
    const { url } = usePage();
    const [expanded, setExpanded] = useState<Record<string, boolean>>({});

    useEffect(() => {
        const active = NAV.find(
            (group) => group.items && groupIsActive(url, group),
        );

        if (active) {
            setExpanded((previous) => ({ ...previous, [active.title]: true }));
        }
    }, [url]);

    const toggleGroup = (group: NavGroup) => {
        // Desktop mini: expand the rail instead of navigating on a parent click.
        if (mini && !open) {
            onToggleMini?.();
            setExpanded((previous) => ({ ...previous, [group.title]: true }));

            return;
        }

        setExpanded((previous) => ({
            ...previous,
            [group.title]: !previous[group.title],
        }));
    };

    return (
        <aside className={cn('h-side', mini && 'is-mini', open && 'is-open')}>
            <div className="h-side__body">
                <div className="h-side__brand">
                    <span className="h-side__logo">H</span>
                    <b>Horalo</b>
                    <button
                        type="button"
                        className="h-side__fold"
                        onClick={onToggleMini}
                        aria-label={
                            mini ? 'Expand sidebar' : 'Collapse sidebar'
                        }
                    >
                        {mini ? (
                            <PanelLeftOpen size={16} />
                        ) : (
                            <PanelLeftClose size={16} />
                        )}
                    </button>
                </div>

                <nav className="h-side__nav" aria-label="Main navigation">
                    {NAV.map((group) => {
                        const Icon = group.icon;
                        const active = groupIsActive(url, group);

                        if (!group.items) {
                            return (
                                <Link
                                    key={group.title}
                                    href={group.href ?? '/dashboard'}
                                    target="_self"
                                    prefetch
                                    cacheFor="30s"
                                    onClick={() => onClose?.()}
                                    aria-current={active ? 'page' : undefined}
                                    className="h-side__item"
                                >
                                    <Icon />
                                    <span className="h-side__label">
                                        {group.title}
                                    </span>
                                    {group.badge && (
                                        <span className="h-side__badge">
                                            {group.badge}
                                        </span>
                                    )}
                                </Link>
                            );
                        }

                        const isOpen = expanded[group.title] ?? false;

                        return (
                            <div className="h-side__group" key={group.title}>
                                <button
                                    type="button"
                                    className="h-side__item"
                                    onClick={() => toggleGroup(group)}
                                    aria-expanded={isOpen}
                                    title={group.title}
                                >
                                    <Icon />
                                    <span className="h-side__label">
                                        {group.title}
                                    </span>
                                    {group.badge && (
                                        <span className="h-side__badge">
                                            {group.badge}
                                        </span>
                                    )}
                                    <ChevronDown
                                        className={cn(
                                            'h-side__chev',
                                            isOpen && 'is-open',
                                        )}
                                    />
                                </button>

                                {isOpen && (
                                    <div className="h-side__sub">
                                        {group.items.map((item) => {
                                            const samePage =
                                                parseUrl(item.href).pathname ===
                                                parseUrl(url).pathname;

                                            return (
                                                <Link
                                                    key={item.title}
                                                    href={item.href}
                                                    target="_self"
                                                    prefetch
                                                    cacheFor="30s"
                                                    preserveScroll={samePage}
                                                    preserveState={samePage}
                                                    onClick={() => onClose?.()}
                                                    aria-current={
                                                        leafIsActive(
                                                            url,
                                                            item.href,
                                                        )
                                                            ? 'page'
                                                            : undefined
                                                    }
                                                    className="h-side__subitem"
                                                >
                                                    <span className="h-side__label">
                                                        {item.title}
                                                    </span>
                                                    {item.badge && (
                                                        <span className="h-side__badge">
                                                            {item.badge}
                                                        </span>
                                                    )}
                                                </Link>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </nav>

                <div className="h-side__foot">
                    <div className="h-me" style={{ position: 'relative' }}>
                        <span
                            className={`h-av h-av--sm h-av--${currentUser.tone}`}
                            aria-hidden="true"
                        >
                            {currentUser.initials}
                        </span>
                        <span className="h-me__text">
                            <b>{currentUser.name}</b>
                            <small>{currentUser.role}</small>
                        </span>
                        <ProfileMenu />
                    </div>
                </div>
            </div>
        </aside>
    );
}

function ProfileMenu() {
    const [open, setOpen] = useState(false);

    useEffect(() => {
        if (!open) {
            return;
        }

        const close = () => setOpen(false);
        window.addEventListener('click', close);

        return () => window.removeEventListener('click', close);
    }, [open]);

    return (
        <div style={{ position: 'relative' }}>
            <button
                type="button"
                className="h-icon-btn"
                aria-label="Open profile menu"
                aria-expanded={open}
                onClick={(event) => {
                    event.stopPropagation();
                    setOpen((previous) => !previous);
                }}
            >
                <MoreHorizontal />
            </button>

            {open && (
                <div
                    className="h-card"
                    style={{
                        position: 'absolute',
                        right: 0,
                        bottom: 42,
                        zIndex: 50,
                        width: 190,
                        padding: 6,
                        background: 'var(--h-card-2)',
                    }}
                    onClick={(event) => event.stopPropagation()}
                >
                    <Link
                        href="/settings/profile"
                        target="_self"
                        prefetch
                        cacheFor="30s"
                        className="h-side__subitem"
                        onClick={() => setOpen(false)}
                    >
                        Profile
                    </Link>
                    <Link
                        href="/settings/appearance"
                        target="_self"
                        prefetch
                        cacheFor="30s"
                        className="h-side__subitem"
                        onClick={() => setOpen(false)}
                    >
                        Appearance
                    </Link>
                    <button
                        type="button"
                        className="h-side__subitem"
                        style={{ width: '100%' }}
                        onClick={() => router.post(logout().url)}
                    >
                        <LogOut size={13} /> Sign out
                    </button>
                </div>
            )}
        </div>
    );
}
