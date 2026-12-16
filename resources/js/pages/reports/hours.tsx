import { Head, Link } from '@inertiajs/react';
import { Activity, Clock3, TimerOff, Users } from 'lucide-react';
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
import { Avatar } from '@/components/horalo/avatar';
import { ChartCard } from '@/components/horalo/chart-card';
import { ChartTooltip } from '@/components/horalo/chart-tooltip';
import { DataTable } from '@/components/horalo/data-table';
import type { Column } from '@/components/horalo/data-table';
import { EmptyState } from '@/components/horalo/empty-state';
import { PageHeader } from '@/components/horalo/page-header';
import { StatCard } from '@/components/horalo/stat-card';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    byEmployeeFor,
    byProjectFor,
    employees,
    scoreTone,
    seriesFor,
    totalsFor,
} from '@/data/horalo-mock';
import { filterByQuery, useHoraloFilters } from '@/lib/horalo-filters';
import { useChartAnimation } from '@/lib/motion-config';
import {
    formatDateShort,
    formatHours,
    formatRange,
    formatWeekday,
} from '@/lib/horalo-format';
import type { DayPoint, Employee, Project, Totals } from '@/types';

type Grouping = 'day' | 'project' | 'employee';

type DayRow = DayPoint & { total: number };

type ProjectRow = {
    project: Project;
    hours: number;
    share: number;
};

type EmployeeRow = {
    employee: Employee;
    totals: Totals;
};

const SCORE_CLASS = {
    good: 'h-pill h-pill--good',
    warn: 'h-pill h-pill--warn',
    bad: 'h-pill h-pill--bad',
} as const;

const GROUPINGS: { value: Grouping; label: string }[] = [
    { value: 'day', label: 'By day' },
    { value: 'project', label: 'By project' },
    { value: 'employee', label: 'By employee' },
];

export default function HoursReport() {
    const filters = useHoraloFilters();
    const { from, to, team, query } = filters;
    const [grouping, setGrouping] = useState<Grouping>('day');
    const chartAnimated = useChartAnimation();

    const totals = useMemo(() => totalsFor(from, to, team), [from, to, team]);
    const headcount = useMemo(
        () =>
            employees.filter(
                (employee) => team === 'all' || employee.team === team,
            ).length,
        [team],
    );
    const average = headcount > 0 ? totals.tracked / headcount : 0;

    const series = useMemo(() => seriesFor(from, to, team), [from, to, team]);

    const dayRows = useMemo<DayRow[]>(
        () =>
            series
                .slice(-10)
                .reverse()
                .map((day) => ({
                    ...day,
                    total: Math.round((day.productive + day.idle) * 10) / 10,
                })),
        [series],
    );

    const projectRows = useMemo<ProjectRow[]>(() => {
        const rows = filterByQuery(
            byProjectFor(from, to, team),
            query,
            (row) => `${row.project.name} ${row.project.client}`,
        );
        const total = rows.reduce((sum, row) => sum + row.hours, 0);

        return rows.map((row) => ({
            ...row,
            share: total > 0 ? (row.hours / total) * 100 : 0,
        }));
    }, [from, to, team, query]);

    const employeeRows = useMemo<EmployeeRow[]>(
        () =>
            filterByQuery(
                byEmployeeFor(from, to, team),
                query,
                (row) =>
                    `${row.employee.name} ${row.employee.team} ${row.employee.role}`,
            ).sort((a, b) => b.totals.score - a.totals.score),
        [from, to, team, query],
    );

    const dayColumns: Column<DayRow>[] = [
        {
            key: 'date',
            header: 'Date',
            render: (row) => (
                <span className="h-cell">
                    <span className="h-mono">{formatDateShort(row.date)}</span>
                    <span className="h-muted">{formatWeekday(row.date)}</span>
                </span>
            ),
        },
        {
            key: 'productive',
            header: 'Productive',
            align: 'right',
            render: (row) => (
                <span className="h-mono">{formatHours(row.productive)}</span>
            ),
        },
        {
            key: 'idle',
            header: 'Idle',
            align: 'right',
            render: (row) => (
                <span className="h-mono h-muted">{formatHours(row.idle)}</span>
            ),
        },
        {
            key: 'total',
            header: 'Total',
            align: 'right',
            render: (row) => (
                <span className="h-mono">{formatHours(row.total)}</span>
            ),
        },
        {
            key: 'score',
            header: 'Score',
            align: 'right',
            render: (row) => (
                <span className={`h-pill ${SCORE_CLASS[scoreTone(row.score)]}`}>
                    {row.score.toFixed(1)}%
                </span>
            ),
        },
    ];

    const projectColumns: Column<ProjectRow>[] = [
        {
            key: 'project',
            header: 'Project',
            render: (row) => (
                <span className="h-cell__text">
                    <b>{row.project.name}</b>
                    <small>
                        {row.project.budget.toLocaleString('en-US')} budget
                    </small>
                </span>
            ),
        },
        {
            key: 'client',
            header: 'Client',
            render: (row) => row.project.client,
        },
        {
            key: 'team',
            header: 'Team',
            render: (row) => (
                <span className="h-pill h-pill--muted">{row.project.team}</span>
            ),
        },
        {
            key: 'hours',
            header: 'Hours',
            align: 'right',
            render: (row) => (
                <span className="h-mono">{formatHours(row.hours)}</span>
            ),
        },
        {
            key: 'share',
            header: 'Share',
            render: (row) => (
                <span className="flex items-center gap-2">
                    <span
                        className="h-bar__track"
                        style={{ width: 90 }}
                        aria-hidden="true"
                    >
                        <span
                            className="h-bar__fill"
                            style={{
                                transform: `scaleX(${Math.min(
                                    row.share / 100,
                                    1,
                                )})`,
                            }}
                        />
                    </span>
                    <span className="h-mono">{row.share.toFixed(1)}%</span>
                </span>
            ),
        },
    ];

    const employeeColumns: Column<EmployeeRow>[] = [
        {
            key: 'employee',
            header: 'Employee',
            render: (row) => (
                <span className="h-cell">
                    <Avatar
                        name={row.employee.name}
                        tone={row.employee.tone}
                        size="sm"
                    />
                    <span className="h-cell__text">
                        <b>{row.employee.name}</b>
                        <small>{row.employee.role}</small>
                    </span>
                </span>
            ),
        },
        {
            key: 'team',
            header: 'Team',
            render: (row) => (
                <span className="h-pill h-pill--muted">
                    {row.employee.team}
                </span>
            ),
        },
        {
            key: 'productive',
            header: 'Productive',
            align: 'right',
            render: (row) => (
                <span className="h-mono">
                    {formatHours(row.totals.productive)}
                </span>
            ),
        },
        {
            key: 'idle',
            header: 'Idle',
            align: 'right',
            render: (row) => (
                <span className="h-mono h-muted">
                    {formatHours(row.totals.idle)}
                </span>
            ),
        },
        {
            key: 'tracked',
            header: 'Tracked',
            align: 'right',
            render: (row) => (
                <span className="h-mono">
                    {formatHours(row.totals.tracked)}
                </span>
            ),
        },
        {
            key: 'score',
            header: 'Score',
            align: 'right',
            render: (row) => (
                <span
                    className={`h-pill ${SCORE_CLASS[scoreTone(row.totals.score)]}`}
                >
                    {row.totals.score.toFixed(1)}%
                </span>
            ),
        },
    ];

    const empty = (
        <EmptyState
            icon={Activity}
            title="No rows in this range"
            description="Try a longer range, another team, or clear the search."
        />
    );

    return (
        <>
            <Head title="Hours report" />

            <PageTransition>
                <PageHeader
                    title="Reports"
                    subtitle={`Hours · ${
                        team === 'all' ? 'all teams' : team
                    } · ${formatRange(from, to)}`}
                />

                <nav className="h-tabs" aria-label="Report sections">
                    <Link
                        href="/reports/hours"
                        className="h-tab is-active"
                        aria-selected={true}
                        aria-current="page"
                    >
                        Hours
                    </Link>
                    <Link
                        href="/reports/productivity"
                        className="h-tab"
                        aria-selected={false}
                    >
                        Productivity
                    </Link>
                    <Link
                        href="/reports/export"
                        className="h-tab"
                        aria-selected={false}
                    >
                        Export
                    </Link>
                </nav>

                <div className="h-grid h-grid-4">
                    <StatCard
                        label="Total tracked hours"
                        value={formatHours(totals.tracked)}
                        icon={Clock3}
                        hint="Productive + idle"
                    />
                    <StatCard
                        label="Productive"
                        value={formatHours(totals.productive)}
                        icon={Activity}
                        hint={`${totals.score.toFixed(1)}% of tracked time`}
                    />
                    <StatCard
                        label="Idle"
                        value={formatHours(totals.idle)}
                        icon={TimerOff}
                        hint={`${totals.idlePct.toFixed(1)}% of tracked time`}
                    />
                    <StatCard
                        label="Avg hours / person"
                        value={formatHours(average)}
                        icon={Users}
                        hint={`${headcount} ${
                            headcount === 1 ? 'person' : 'people'
                        } in scope`}
                    />
                </div>

                <div style={{ marginTop: 16 }}>
                    <ChartCard
                        title="Hours by day"
                        subtitle={`Productive and idle · ${formatRange(
                            from,
                            to,
                        )}`}
                        actions={
                            <ul className="h-legend">
                                <li>
                                    <span className="h-dot h-dot--good" />
                                    Productive
                                </li>
                                <li>
                                    <span className="h-dot h-dot--warn" />
                                    Idle
                                </li>
                            </ul>
                        }
                    >
                        {series.length > 0 ? (
                            <>
                                <div style={{ height: 280 }}>
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <BarChart
                                            data={series}
                                            margin={{
                                                top: 8,
                                                right: 8,
                                                bottom: 0,
                                                left: -18,
                                            }}
                                        >
                                            <CartesianGrid
                                                stroke="var(--h-line)"
                                                vertical={false}
                                            />
                                            <XAxis
                                                dataKey="date"
                                                tickFormatter={(
                                                    value: string,
                                                ) => formatDateShort(value)}
                                                tick={{
                                                    fill: 'var(--h-muted)',
                                                    fontSize: 10,
                                                }}
                                                axisLine={false}
                                                tickLine={false}
                                                minTickGap={24}
                                            />
                                            <YAxis
                                                tickFormatter={(
                                                    value: number,
                                                ) => `${value}h`}
                                                tick={{
                                                    fill: 'var(--h-muted)',
                                                    fontSize: 10,
                                                }}
                                                axisLine={false}
                                                tickLine={false}
                                                width={44}
                                            />
                                            <Tooltip
                                                content={<ChartTooltip />}
                                                cursor={{
                                                    fill: 'var(--h-card-3)',
                                                }}
                                                labelFormatter={(label) =>
                                                    formatDateShort(
                                                        String(label),
                                                    )
                                                }
                                            />
                                            <Bar
                                                dataKey="productive"
                                                name="Productive"
                                                stackId="hours"
                                                fill="var(--h-good)"
                                                animationDuration={700}
                                                isAnimationActive={
                                                    chartAnimated
                                                }
                                            />
                                            <Bar
                                                dataKey="idle"
                                                name="Idle"
                                                stackId="hours"
                                                fill="var(--h-warn)"
                                                animationDuration={700}
                                                isAnimationActive={
                                                    chartAnimated
                                                }
                                            />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </div>

                                <footer className="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--h-muted)]">
                                    <span>
                                        {series.length} tracked{' '}
                                        {series.length === 1 ? 'day' : 'days'}
                                    </span>
                                    <span className="flex gap-4">
                                        <span>
                                            Productive{' '}
                                            <b className="h-mono text-[var(--h-ink)]">
                                                {formatHours(totals.productive)}
                                            </b>
                                        </span>
                                        <span>
                                            Idle{' '}
                                            <b className="h-mono text-[var(--h-ink)]">
                                                {formatHours(totals.idle)}
                                            </b>
                                        </span>
                                        <span>
                                            Total{' '}
                                            <b className="h-mono text-[var(--h-ink)]">
                                                {formatHours(totals.tracked)}
                                            </b>
                                        </span>
                                    </span>
                                </footer>
                            </>
                        ) : (
                            <EmptyState
                                icon={Activity}
                                title="No tracked hours"
                                description="Try a longer range or another team."
                            />
                        )}
                    </ChartCard>
                </div>

                <div style={{ marginTop: 16 }}>
                    <ChartCard
                        title={
                            grouping === 'day'
                                ? 'Daily breakdown'
                                : grouping === 'project'
                                  ? 'Hours by project'
                                  : 'Hours by employee'
                        }
                        subtitle={
                            grouping === 'day'
                                ? 'Most recent 10 tracked days'
                                : 'Filtered by the current range and team'
                        }
                        actions={
                            <div className="h-seg">
                                {GROUPINGS.map((item) => (
                                    <button
                                        key={item.value}
                                        type="button"
                                        aria-pressed={grouping === item.value}
                                        onClick={() => setGrouping(item.value)}
                                    >
                                        {item.label}
                                    </button>
                                ))}
                            </div>
                        }
                    >
                        {grouping === 'day' && (
                            <>
                                <DataTable
                                    columns={dayColumns}
                                    rows={dayRows}
                                    rowKey={(row) => row.date}
                                    compact
                                    empty={empty}
                                />
                                {dayRows.length > 0 && (
                                    <footer className="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--h-muted)]">
                                        <span>
                                            Showing {dayRows.length} of{' '}
                                            {series.length} days
                                        </span>
                                        <span className="h-mono">
                                            {formatHours(totals.tracked)}{' '}
                                            tracked
                                        </span>
                                    </footer>
                                )}
                            </>
                        )}

                        {grouping === 'project' && (
                            <DataTable
                                columns={projectColumns}
                                rows={projectRows}
                                rowKey={(row) => row.project.id}
                                compact
                                empty={empty}
                            />
                        )}

                        {grouping === 'employee' && (
                            <DataTable
                                columns={employeeColumns}
                                rows={employeeRows}
                                rowKey={(row) => row.employee.id}
                                compact
                                empty={empty}
                            />
                        )}
                    </ChartCard>
                </div>

                <footer className="mt-4 flex items-center justify-between text-[11px] text-[var(--h-muted)]">
                    <span>
                        {team === 'all' ? 'All teams' : team} ·{' '}
                        {formatRange(from, to)}
                    </span>
                    <span className="h-mono">
                        {totals.tracked.toFixed(1)}h tracked
                    </span>
                </footer>
            </PageTransition>
        </>
    );
}
