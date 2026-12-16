import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    CalendarDays,
    ChevronDown,
    Menu,
    Moon,
    Plus,
    Search,
    Settings,
    SlidersHorizontal,
    Sun,
} from 'lucide-react';
import { useEffect, useRef } from 'react';
import { notifications, RANGE_PRESETS, TEAMS } from '@/data/horalo-mock';
import { formatRange } from '@/lib/horalo-format';
import { useHoraloAppearance } from '@/lib/horalo-appearance';
import { useHoraloFilters } from '@/lib/horalo-filters';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type TopbarProps = {
    onMenu?: () => void;
};

export function AppSidebarHeader({ onMenu }: TopbarProps) {
    const { url } = usePage();
    const filters = useHoraloFilters();
    const { settings, updateAppearance } = useHoraloAppearance();
    const searchRef = useRef<HTMLInputElement>(null);
    const unread = notifications.some((notification) => notification.unread);
    const samePage = (href: string) => href.split('?')[0] === url.split('?')[0];

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            const command = event.metaKey || event.ctrlKey;

            if (command && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                searchRef.current?.focus();
            }

            if (event.key === 'Escape') {
                searchRef.current?.blur();
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const toggleTheme = () => {
        updateAppearance({
            background: settings.background === 'mist' ? 'paper' : 'mist',
        });
    };

    return (
        <header className="h-topbar">
            <button
                type="button"
                className="h-tbtn h-only-mobile"
                onClick={onMenu}
                aria-label="Open navigation"
            >
                <Menu />
            </button>

            <label className="h-search h-tsearch">
                <Search />
                <span className="h-sr">Search</span>
                <input
                    ref={searchRef}
                    type="search"
                    value={filters.query}
                    onChange={(event) =>
                        filters.setFilters({ query: event.target.value })
                    }
                    placeholder="Search employees, projects, tasks…"
                    aria-label="Search employees, projects and tasks"
                />
                <span className="h-kbd">⌘K</span>
            </label>

            <span className="h-topbar__gap" />

            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button type="button" className="h-tchip">
                        <CalendarDays />
                        <span className="h-tchip__mono">
                            {formatRange(filters.from, filters.to)}
                        </span>
                        <ChevronDown />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-56">
                    <DropdownMenuLabel>Date range</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    {RANGE_PRESETS.map((preset) => (
                        <DropdownMenuItem
                            key={preset.key}
                            onSelect={() =>
                                filters.setFilters({ range: preset.key })
                            }
                        >
                            {preset.label}
                        </DropdownMenuItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button type="button" className="h-tchip">
                        <SlidersHorizontal />
                        <span>
                            {filters.team === 'all'
                                ? 'All teams'
                                : filters.team}
                        </span>
                        <ChevronDown />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-48">
                    <DropdownMenuLabel>Filter by team</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        onSelect={() => filters.setFilters({ team: 'all' })}
                    >
                        All teams
                    </DropdownMenuItem>
                    {TEAMS.map((team) => (
                        <DropdownMenuItem
                            key={team}
                            onSelect={() => filters.setFilters({ team })}
                        >
                            {team}
                        </DropdownMenuItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        className="h-tbtn"
                        aria-label="Notifications"
                    >
                        <Bell />
                        {unread && <span className="h-tbtn__dot" />}
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-80">
                    <DropdownMenuLabel>Notifications</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    {notifications.map((notification) => (
                        <div
                            key={notification.id}
                            className="flex gap-3 px-2 py-2.5"
                        >
                            <span
                                className={`h-dot h-dot--${notification.tone === 'warn' ? 'warn' : notification.tone === 'good' ? 'good' : 'info'}`}
                                style={{ marginTop: 5 }}
                            />
                            <div className="min-w-0">
                                <b className="block text-xs font-semibold">
                                    {notification.title}
                                </b>
                                <span className="block text-[11px] text-[var(--h-muted)]">
                                    {notification.body}
                                </span>
                                <span className="h-mono text-[10px] text-[var(--h-muted)]">
                                    {notification.time}
                                </span>
                            </div>
                        </div>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>

            <button
                type="button"
                className="h-tbtn"
                onClick={toggleTheme}
                aria-label="Toggle theme"
                title="Toggle theme"
            >
                {settings.background === 'mist' ? <Sun /> : <Moon />}
            </button>

            <Link
                href="/settings/appearance"
                target="_self"
                prefetch
                cacheFor="30s"
                className="h-tbtn"
                aria-label="Appearance settings"
            >
                <Settings />
            </Link>

            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button type="button" className="h-addnew">
                        <Plus />
                        Add New
                        <ChevronDown />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-52">
                    <DropdownMenuItem asChild>
                        <Link
                            href="/time?tab=timer"
                            prefetch
                            cacheFor="30s"
                            preserveScroll={samePage('/time?tab=timer')}
                            preserveState={samePage('/time?tab=timer')}
                        >
                            Start a timer
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link
                            href="/time?tab=timesheets"
                            prefetch
                            cacheFor="30s"
                            preserveScroll={samePage('/time?tab=timesheets')}
                            preserveState={samePage('/time?tab=timesheets')}
                        >
                            Log time
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link
                            href="/leave?tab=requests"
                            prefetch
                            cacheFor="30s"
                            preserveScroll={samePage('/leave?tab=requests')}
                            preserveState={samePage('/leave?tab=requests')}
                        >
                            Request leave
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link
                            href="/projects?tab=all"
                            prefetch
                            cacheFor="30s"
                            preserveScroll={samePage('/projects?tab=all')}
                            preserveState={samePage('/projects?tab=all')}
                        >
                            New project
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </header>
    );
}
