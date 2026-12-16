import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, Download, MapPin, Plus, UsersRound } from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { toast } from 'sonner';
import { Avatar } from '@/components/horalo/avatar';
import { ChartTooltip } from '@/components/horalo/chart-tooltip';
import { EmptyState } from '@/components/horalo/empty-state';
import { PageHeader } from '@/components/horalo/page-header';
import { SlideOver } from '@/components/horalo/slide-over';
import { Tabs, useTab } from '@/components/horalo/tabs';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    TEAMS,
    byEmployeeFor,
    byTeamFor,
    currentUser,
    employeeByName,
    employees,
    scoreTone,
    statusLabel,
    teamTone,
} from '@/data/horalo-mock';
import { filterByQuery, useHoraloFilters } from '@/lib/horalo-filters';
import { formatDateLong, formatHours } from '@/lib/horalo-format';
import { useChartAnimation } from '@/lib/motion-config';
import type { AttendanceStatus, Employee } from '@/types';

const TAB_VALUES = ['directory', 'teams', 'org'];
const WEEK_LABELS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const attendanceLabel: Record<AttendanceStatus, string> = {
    'on-time': 'On time',
    late: 'Late',
    leave: 'On leave',
    remote: 'Remote',
    absent: 'Absent',
};

const attendanceColor: Record<AttendanceStatus, string> = {
    'on-time': 'var(--h-ink)',
    late: 'var(--h-warn)',
    leave: 'var(--h-info)',
    remote: 'var(--h-info)',
    absent: 'var(--h-bad)',
};

function teamPillStyle(team: Employee['team']) {
    return { background: `var(--h-${teamTone[team]})` };
}

function EmployeeStatus({ status }: { status: Employee['status'] }) {
    return (
        <span className={`h-status h-status--${status}`}>
            <span className="h-status__dot" />
            {statusLabel[status]}
        </span>
    );
}

export default function Employees() {
    const filters = useHoraloFilters();
    const [tab, setTab] = useTab('directory', TAB_VALUES);
    const [selected, setSelected] = useState<Employee | null>(null);
    const chartAnimated = useChartAnimation();

    const directory = useMemo(
        () =>
            filterByQuery(
                employees.filter(
                    (employee) =>
                        filters.team === 'all' ||
                        employee.team === filters.team,
                ),
                filters.query,
                (employee) =>
                    `${employee.name} ${employee.role} ${employee.team} ${employee.location}`,
            ),
        [filters.team, filters.query],
    );

    const rangeById = useMemo(() => {
        const map = new Map<number, number>();

        for (const row of byEmployeeFor(
            filters.from,
            filters.to,
            filters.team,
        )) {
            map.set(row.employee.id, row.totals.tracked);
        }

        return map;
    }, [filters.from, filters.to, filters.team]);

    const teamTotals = useMemo(
        () =>
            new Map(
                byTeamFor(filters.from, filters.to).map(
                    (row) => [row.team, row.totals] as const,
                ),
            ),
        [filters.from, filters.to],
    );

    const admin = employeeByName(currentUser.name);

    return (
        <PageTransition>
            <Head title="Employees" />

            <PageHeader
                title="Employees"
                subtitle={`${employees.length} people · ${TEAMS.length} teams`}
                actions={
                    <>
                        <button
                            type="button"
                            className="h-btn"
                            onClick={() =>
                                toast('Employee directory export queued')
                            }
                        >
                            <Download />
                            Export directory
                        </button>
                        <button
                            type="button"
                            className="h-btn h-btn--primary"
                            onClick={() =>
                                toast('Add employee form is coming soon')
                            }
                        >
                            <Plus />
                            Add employee
                        </button>
                    </>
                }
            />

            <Tabs
                items={[
                    { value: 'directory', label: 'Directory' },
                    { value: 'teams', label: 'Teams' },
                    { value: 'org', label: 'Org chart' },
                ]}
                value={tab}
                onChange={setTab}
                ariaLabel="Employee views"
            />

            {tab === 'directory' && (
                <div className="h-stack">
                    {directory.length === 0 ? (
                        <div className="h-card">
                            <EmptyState
                                icon={UsersRound}
                                title="No employees match these filters"
                                description="Try another team or clear the search query."
                                action={
                                    <button
                                        type="button"
                                        className="h-btn h-btn--sm"
                                        onClick={() =>
                                            filters.setFilters({
                                                team: 'all',
                                                query: '',
                                            })
                                        }
                                    >
                                        Clear filters
                                    </button>
                                }
                            />
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {directory.map((employee) => (
                                <button
                                    key={employee.id}
                                    type="button"
                                    className="h-card flex w-full flex-col gap-3 text-left"
                                    onClick={() => setSelected(employee)}
                                >
                                    <div className="flex items-start gap-3">
                                        <Avatar
                                            name={employee.name}
                                            tone={employee.tone}
                                            size="lg"
                                        />
                                        <div className="min-w-0 flex-1">
                                            <b
                                                className="block truncate"
                                                style={{
                                                    fontFamily:
                                                        'var(--h-font-heading)',
                                                    fontSize: 15,
                                                    fontWeight: 700,
                                                }}
                                            >
                                                {employee.name}
                                            </b>
                                            <small className="h-muted block truncate">
                                                {employee.role}
                                            </small>
                                            <span
                                                className="h-pill"
                                                style={teamPillStyle(
                                                    employee.team,
                                                )}
                                            >
                                                {employee.team}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <EmployeeStatus
                                            status={employee.status}
                                        />
                                        <span className="h-muted flex items-center gap-1 text-xs">
                                            <MapPin size={12} />
                                            {employee.location}
                                        </span>
                                    </div>

                                    <div
                                        className="h-divider"
                                        style={{ margin: 0 }}
                                    />

                                    <div className="flex items-center justify-between text-xs">
                                        <span className="h-muted">
                                            Today{' '}
                                            <b className="h-ink">
                                                {formatHours(
                                                    employee.todayHours,
                                                )}
                                            </b>
                                        </span>
                                        <span className="h-muted">
                                            Range{' '}
                                            <b className="h-ink">
                                                {formatHours(
                                                    rangeById.get(
                                                        employee.id,
                                                    ) ?? 0,
                                                )}
                                            </b>
                                        </span>
                                    </div>
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            )}

            {tab === 'teams' && (
                <div className="h-grid h-grid-3">
                    {TEAMS.map((team) => {
                        const members = employees.filter(
                            (employee) => employee.team === team,
                        );
                        const totals = teamTotals.get(team);
                        const score = totals?.score ?? 0;
                        const locations = new Set(
                            members.map((member) => member.location),
                        ).size;

                        return (
                            <article
                                key={team}
                                className="h-card flex flex-col gap-3"
                            >
                                <header
                                    className="h-chead"
                                    style={{ marginBottom: 0 }}
                                >
                                    <div>
                                        <h2>{team}</h2>
                                        <p>
                                            {members.length} people ·{' '}
                                            {locations} locations
                                        </p>
                                    </div>
                                </header>

                                <div className="flex items-center gap-2">
                                    <div className="flex items-center gap-1">
                                        {members.slice(0, 5).map((member) => (
                                            <Avatar
                                                key={member.id}
                                                name={member.name}
                                                tone={member.tone}
                                                size="sm"
                                            />
                                        ))}
                                        {members.length > 5 && (
                                            <span className="h-muted text-xs">
                                                +{members.length - 5}
                                            </span>
                                        )}
                                    </div>
                                </div>

                                <div className="h-bar">
                                    <span className="h-bar__label">
                                        Productivity
                                        <small>
                                            {formatHours(totals?.tracked ?? 0)}{' '}
                                            tracked
                                        </small>
                                    </span>
                                    <span className="h-bar__track">
                                        <span
                                            className={`h-bar__fill h-bar__fill--${scoreTone(score)}`}
                                            style={{
                                                transform: `scaleX(${
                                                    Math.min(score, 100) / 100
                                                })`,
                                            }}
                                        />
                                    </span>
                                    <span className="h-bar__value">
                                        {score}%
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    className="h-btn h-btn--sm"
                                    onClick={() => {
                                        filters.setFilters({ team });
                                        setTab('directory');
                                    }}
                                >
                                    View team
                                    <ArrowUpRight />
                                </button>
                            </article>
                        );
                    })}
                </div>
            )}

            {tab === 'org' && (
                <div className="flex flex-col gap-4">
                    <div className="flex justify-center">
                        <button
                            type="button"
                            className="h-card flex w-full max-w-sm items-center gap-3 text-left"
                            onClick={() => admin && setSelected(admin)}
                        >
                            <Avatar
                                name={currentUser.name}
                                tone={currentUser.tone}
                                size="lg"
                            />
                            <div className="min-w-0">
                                <b
                                    className="block truncate"
                                    style={{
                                        fontFamily: 'var(--h-font-heading)',
                                        fontSize: 15,
                                        fontWeight: 700,
                                    }}
                                >
                                    {currentUser.name}
                                </b>
                                <small className="h-muted block truncate">
                                    {currentUser.role}
                                </small>
                            </div>
                        </button>
                    </div>

                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                        {TEAMS.map((team) => {
                            const members = employees.filter(
                                (employee) => employee.team === team,
                            );
                            const [lead, ...rest] = members;

                            return (
                                <div
                                    key={team}
                                    className="h-card flex flex-col gap-3"
                                    style={{
                                        borderLeft: '2px solid var(--h-line-2)',
                                    }}
                                >
                                    <span
                                        style={teamPillStyle(team)}
                                        className="h-pill"
                                    >
                                        {team}
                                    </span>

                                    {lead && (
                                        <button
                                            type="button"
                                            className="flex items-center gap-2 text-left"
                                            onClick={() => setSelected(lead)}
                                        >
                                            <Avatar
                                                name={lead.name}
                                                tone={lead.tone}
                                                size="sm"
                                            />
                                            <div className="min-w-0">
                                                <b className="block truncate text-xs">
                                                    {lead.name}
                                                </b>
                                                <small className="h-muted block truncate text-[10px]">
                                                    {lead.role}
                                                </small>
                                            </div>
                                        </button>
                                    )}

                                    <div className="flex flex-wrap gap-1.5">
                                        {rest.map((member) => (
                                            <button
                                                key={member.id}
                                                type="button"
                                                className="h-pill"
                                                onClick={() =>
                                                    setSelected(member)
                                                }
                                            >
                                                {member.name}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            <SlideOver
                open={selected !== null}
                onClose={() => setSelected(null)}
                title={selected?.name ?? 'Employee'}
                subtitle={selected?.role}
                footer={
                    selected ? (
                        <>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                onClick={() =>
                                    toast(`Message sent to ${selected.name}`)
                                }
                            >
                                Message
                            </button>
                            <Link
                                href="/time?tab=timesheets"
                                prefetch
                                cacheFor="30s"
                                className="h-btn"
                            >
                                View timesheet
                            </Link>
                        </>
                    ) : undefined
                }
            >
                {selected && (
                    <>
                        <div className="flex items-center gap-3">
                            <Avatar
                                name={selected.name}
                                tone={selected.tone}
                                size="xl"
                            />
                            <div className="min-w-0">
                                <b
                                    className="block truncate"
                                    style={{
                                        fontFamily: 'var(--h-font-heading)',
                                        fontSize: 20,
                                        fontWeight: 700,
                                        letterSpacing: '-0.02em',
                                    }}
                                >
                                    {selected.name}
                                </b>
                                <small className="h-muted block">
                                    {selected.role}
                                </small>
                                <div className="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span
                                        className="h-pill"
                                        style={teamPillStyle(selected.team)}
                                    >
                                        {selected.team}
                                    </span>
                                    <span className="h-pill">
                                        <MapPin size={11} />
                                        {selected.location}
                                    </span>
                                    <EmployeeStatus status={selected.status} />
                                </div>
                            </div>
                        </div>

                        <section className="h-slideover__section">
                            <h3>Contact</h3>
                            <div className="h-kv">
                                <span>Email</span>
                                <b>{selected.email}</b>
                            </div>
                            <div className="h-kv">
                                <span>Phone</span>
                                <b className="h-mono">{selected.phone}</b>
                            </div>
                        </section>

                        <section className="h-slideover__section">
                            <h3>Work</h3>
                            <div className="h-kv">
                                <span>Manager</span>
                                <b>{selected.manager}</b>
                            </div>
                            <div className="h-kv">
                                <span>Start date</span>
                                <b>{formatDateLong(selected.startDate)}</b>
                            </div>
                            <div className="h-kv">
                                <span>Weekly hours</span>
                                <b className="h-mono">
                                    {selected.weeklyHours}h
                                </b>
                            </div>
                            <div className="h-kv">
                                <span>Shift</span>
                                <b className="h-mono">09:00 – 17:30</b>
                            </div>
                        </section>

                        <section className="h-slideover__section">
                            <h3>This week</h3>
                            <div className="h-chart">
                                <ResponsiveContainer width="100%" height={180}>
                                    <BarChart
                                        data={selected.weekly.map(
                                            (hours, index) => ({
                                                day: WEEK_LABELS[index],
                                                hours,
                                            }),
                                        )}
                                    >
                                        <CartesianGrid
                                            stroke="var(--h-line)"
                                            vertical={false}
                                        />
                                        <XAxis
                                            dataKey="day"
                                            tick={{
                                                fill: 'var(--h-muted)',
                                                fontSize: 10,
                                            }}
                                            stroke="var(--h-line)"
                                        />
                                        <YAxis
                                            width={28}
                                            tick={{
                                                fill: 'var(--h-muted)',
                                                fontSize: 10,
                                            }}
                                            stroke="var(--h-line)"
                                        />
                                        <Tooltip
                                            content={<ChartTooltip />}
                                            cursor={{ fill: 'var(--h-card-2)' }}
                                        />
                                        <Bar
                                            dataKey="hours"
                                            fill="var(--h-ink)"
                                            radius={[4, 4, 0, 0]}
                                            animationDuration={700}
                                            isAnimationActive={chartAnimated}
                                        />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        </section>

                        <section className="h-slideover__section">
                            <h3>Last 30 days</h3>
                            <div
                                className="flex flex-wrap gap-1.5"
                                role="list"
                                aria-label="Last 30 days attendance"
                            >
                                {selected.attendance30.map((status, index) => (
                                    <span
                                        key={index}
                                        role="listitem"
                                        title={`Day ${index + 1} · ${attendanceLabel[status]}`}
                                        style={{
                                            width: 6,
                                            height: 6,
                                            borderRadius: 999,
                                            background: attendanceColor[status],
                                        }}
                                    />
                                ))}
                            </div>
                        </section>
                    </>
                )}
            </SlideOver>
        </PageTransition>
    );
}
