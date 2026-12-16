import { Head, Link } from '@inertiajs/react';
import {
    CalendarCheck,
    CheckCircle2,
    ChevronRight,
    Clock3,
    Users,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { toast } from 'sonner';
import { Avatar } from '@/components/horalo/avatar';
import { ChartCard } from '@/components/horalo/chart-card';
import { ChartTooltip } from '@/components/horalo/chart-tooltip';
import { DataTable } from '@/components/horalo/data-table';
import type { Column } from '@/components/horalo/data-table';
import { EmptyState } from '@/components/horalo/empty-state';
import { PageTransition } from '@/components/horalo/page-transition';
import { StatCard } from '@/components/horalo/stat-card';
import {
    TODAY_ISO,
    attendanceFor,
    byEmployeeFor,
    byProjectFor,
    byTeamFor,
    currentUser,
    employeeByName,
    employees,
    onTimeRate,
    recentEntries,
    seriesFor,
    tasks,
    teamMembersNow,
    totalsFor,
} from '@/data/horalo-mock';
import { useHoraloFilters } from '@/lib/horalo-filters';
import { useChartAnimation } from '@/lib/motion-config';
import {
    formatClock,
    formatDateLong,
    formatDateShort,
    formatHours,
} from '@/lib/horalo-format';
import type { AttendanceStatus, TimeEntry } from '@/types';

type ChartMode = 'hours' | 'projects' | 'employees';

const CHART_MODES: { value: ChartMode; label: string }[] = [
    { value: 'hours', label: 'Hours' },
    { value: 'projects', label: 'Projects' },
    { value: 'employees', label: 'Employees' },
];

const ATTENDANCE_PILL: Record<
    AttendanceStatus,
    { label: string; tone: 'good' | 'warn' | 'info' | 'bad' }
> = {
    'on-time': { label: 'On time', tone: 'good' },
    late: { label: 'Late', tone: 'warn' },
    leave: { label: 'On leave', tone: 'info' },
    remote: { label: 'Remote', tone: 'info' },
    absent: { label: 'Absent', tone: 'bad' },
};

const LIGHT_PRIMARY = {
    background: '#0b0b0b',
    borderColor: '#0b0b0b',
    color: '#f4f4f1',
} as const;

const LIGHT_OUTLINE = {
    background: 'transparent',
    borderColor: '#00000026',
    color: '#0b0b0b',
} as const;

export default function Dashboard() {
    const filters = useHoraloFilters();
    const { from, to, team } = filters;
    const [mode, setMode] = useState<ChartMode>('hours');
    const chartAnimated = useChartAnimation();

    const totals = useMemo(() => totalsFor(from, to, team), [from, to, team]);
    const series = useMemo(
        () => seriesFor(from, to, team).slice(-14),
        [from, to, team],
    );
    const projectRows = useMemo(
        () => byProjectFor(from, to, team).slice(0, 6),
        [from, to, team],
    );
    const employeeRows = useMemo(
        () =>
            [...byEmployeeFor(from, to, team)]
                .sort((a, b) => b.totals.tracked - a.totals.tracked)
                .slice(0, 6),
        [from, to, team],
    );
    const teamRows = useMemo(() => byTeamFor(from, to), [from, to]);
    const attendance = useMemo(
        () => attendanceFor(TODAY_ISO, team).slice(0, 6),
        [team],
    );
    const maxProjectHours = Math.max(...projectRows.map((row) => row.hours), 1);
    const maxEmployeeTracked = Math.max(
        ...employeeRows.map((row) => row.totals.tracked),
        1,
    );

    const activeEmployees = employees.filter(
        (employee) => employee.status === 'working',
    ).length;
    const doneTasks = tasks.filter((task) => task.status === 'done').length;
    const onTimeAverage = Math.round(
        employees.reduce((sum, employee) => sum + onTimeRate(employee), 0) /
            employees.length,
    );

    const seriesTotals = series.reduce(
        (acc, day) => ({
            productive: acc.productive + day.productive,
            idle: acc.idle + day.idle,
        }),
        { productive: 0, idle: 0 },
    );

    const donutSlices = [
        {
            label: 'Productive',
            value: totals.productive,
            color: 'var(--h-ink)',
        },
        { label: 'Idle', value: totals.idle, color: '#5c5c5c' },
        { label: 'Offline', value: totals.offline, color: '#2a2a2a' },
    ];
    const donutTotal = donutSlices.reduce((sum, slice) => sum + slice.value, 0);

    const needle = filters.query.trim().toLowerCase();
    const entryRows = recentEntries
        .filter(
            (entry) => filters.team === 'all' || entry.team === filters.team,
        )
        .filter(
            (entry) =>
                !needle ||
                `${entry.employee} ${entry.project} ${entry.task}`
                    .toLowerCase()
                    .includes(needle),
        )
        .slice(0, 8);

    const entryColumns: Column<TimeEntry>[] = [
        {
            key: 'employee',
            header: 'Employee',
            render: (entry) => {
                const person = employeeByName(entry.employee);

                return (
                    <span className="h-cell">
                        <Avatar
                            name={entry.employee}
                            tone={person?.tone ?? 'slate'}
                            size="sm"
                        />
                        <span className="h-cell__text">
                            <b>{entry.employee}</b>
                            <small>{entry.team}</small>
                        </span>
                    </span>
                );
            },
        },
        {
            key: 'project',
            header: 'Project',
            render: (entry) => (
                <span className="h-cell__text">
                    <b>{entry.project}</b>
                    <small>{entry.task}</small>
                </span>
            ),
        },
        {
            key: 'date',
            header: 'Date',
            render: (entry) => (
                <span className="h-mono h-muted">
                    {formatDateShort(entry.date)}
                </span>
            ),
        },
        {
            key: 'productive',
            header: 'Productive',
            align: 'right',
            render: (entry) => (
                <span className="h-mono">{formatHours(entry.productive)}</span>
            ),
        },
        {
            key: 'idle',
            header: 'Idle',
            align: 'right',
            render: (entry) => (
                <span className="h-mono h-muted">
                    {formatHours(entry.idle)}
                </span>
            ),
        },
        {
            key: 'total',
            header: 'Total',
            align: 'right',
            render: (entry) => (
                <b className="h-mono">{formatHours(entry.hours)}</b>
            ),
        },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <PageTransition>
                <div className="h-phead">
                    <div>
                        <h1>
                            Good afternoon, {currentUser.name.split(' ')[0]}
                        </h1>
                        <p>
                            {formatDateLong(TODAY_ISO)} · {teamMembersNow}{' '}
                            people tracking right now
                        </p>
                    </div>
                    <div className="h-phead__actions">
                        <Link
                            href="/leave?tab=requests"
                            prefetch
                            cacheFor="30s"
                            className="h-btn"
                        >
                            Request leave
                        </Link>
                        <Link
                            href="/time?tab=timer"
                            prefetch
                            cacheFor="30s"
                            className="h-btn h-btn--primary"
                        >
                            Log time
                        </Link>
                    </div>
                </div>

                <div className="h-grid h-grid-4 h-grid--duo">
                    <StatCard
                        label="Total tracked hours"
                        value={totals.tracked}
                        suffix="h"
                        icon={Clock3}
                        delta={12}
                    />
                    <StatCard
                        label="Active employees"
                        value={activeEmployees}
                        suffix={`of ${employees.length}`}
                        icon={Users}
                        delta={4}
                    />
                    <StatCard
                        label="Completed tasks"
                        value={doneTasks}
                        icon={CheckCircle2}
                        delta={8}
                    />
                    <StatCard
                        label="On-time attendance"
                        value={onTimeAverage}
                        suffix="%"
                        icon={CalendarCheck}
                        delta={2}
                    />
                </div>

                <div className="h-split h-mt">
                    <ChartCard
                        title="Tracked hours overview"
                        subtitle="Productive and idle time across the selected range"
                        actions={
                            <div
                                className="h-seg"
                                role="group"
                                aria-label="Overview dimension"
                            >
                                {CHART_MODES.map((item) => (
                                    <button
                                        key={item.value}
                                        type="button"
                                        aria-pressed={mode === item.value}
                                        onClick={() => setMode(item.value)}
                                    >
                                        {item.label}
                                    </button>
                                ))}
                            </div>
                        }
                    >
                        {mode === 'hours' && (
                            <>
                                <div style={{ height: 260 }}>
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <BarChart
                                            data={series}
                                            margin={{
                                                top: 8,
                                                right: 4,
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
                                                    fontSize: 11,
                                                }}
                                                axisLine={false}
                                                tickLine={false}
                                                minTickGap={16}
                                            />
                                            <YAxis
                                                tickFormatter={(
                                                    value: number,
                                                ) => `${value}h`}
                                                tick={{
                                                    fill: 'var(--h-muted)',
                                                    fontSize: 11,
                                                }}
                                                axisLine={false}
                                                tickLine={false}
                                            />
                                            <Tooltip
                                                content={<ChartTooltip />}
                                            />
                                            <Bar
                                                dataKey="productive"
                                                name="Productive"
                                                stackId="hours"
                                                fill="var(--h-ink)"
                                                animationDuration={700}
                                                isAnimationActive={
                                                    chartAnimated
                                                }
                                            />
                                            <Bar
                                                dataKey="idle"
                                                name="Idle"
                                                stackId="hours"
                                                fill="var(--h-accent-2-line)"
                                                radius={[3, 3, 0, 0]}
                                                animationDuration={700}
                                                isAnimationActive={
                                                    chartAnimated
                                                }
                                            />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </div>
                                <div
                                    style={{
                                        display: 'flex',
                                        flexWrap: 'wrap',
                                        alignItems: 'center',
                                        justifyContent: 'space-between',
                                        gap: 10,
                                        marginTop: 14,
                                    }}
                                >
                                    <ul className="h-legend">
                                        <li>
                                            <span
                                                className="h-dot"
                                                style={{
                                                    background: 'var(--h-ink)',
                                                }}
                                            />
                                            <span>
                                                <b>
                                                    {formatHours(
                                                        seriesTotals.productive,
                                                    )}
                                                </b>{' '}
                                                Productive
                                            </span>
                                        </li>
                                        <li>
                                            <span
                                                className="h-dot"
                                                style={{
                                                    background:
                                                        'var(--h-accent-2-line)',
                                                }}
                                            />
                                            <span>
                                                <b>
                                                    {formatHours(
                                                        seriesTotals.idle,
                                                    )}
                                                </b>{' '}
                                                Idle
                                            </span>
                                        </li>
                                    </ul>
                                    <span className="h-mono h-muted">
                                        Total {formatHours(totals.tracked)}{' '}
                                        tracked
                                    </span>
                                </div>
                            </>
                        )}

                        {mode === 'projects' && (
                            <div className="h-bars">
                                {projectRows.map(({ project, hours }) => {
                                    return (
                                        <div className="h-bar" key={project.id}>
                                            <span className="h-bar__label">
                                                {project.name}
                                                <small>{project.client}</small>
                                            </span>
                                            <span className="h-bar__track">
                                                <i
                                                    className="h-bar__fill"
                                                    style={{
                                                        transform: `scaleX(${hours / maxProjectHours})`,
                                                    }}
                                                />
                                            </span>
                                            <span className="h-bar__value">
                                                {formatHours(hours)}
                                            </span>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        {mode === 'employees' && (
                            <div className="h-bars">
                                {employeeRows.map(
                                    ({ employee, totals: row }) => {
                                        return (
                                            <div
                                                className="h-bar"
                                                key={employee.id}
                                            >
                                                <span
                                                    className="h-bar__label"
                                                    style={{
                                                        display: 'flex',
                                                        alignItems: 'center',
                                                        gap: 8,
                                                    }}
                                                >
                                                    <Avatar
                                                        name={employee.name}
                                                        tone={employee.tone}
                                                        size="sm"
                                                    />
                                                    <span className="h-cell__text">
                                                        <b>{employee.name}</b>
                                                        <small>
                                                            {employee.team}
                                                        </small>
                                                    </span>
                                                </span>
                                                <span className="h-bar__track">
                                                    <i
                                                        className="h-bar__fill"
                                                        style={{
                                                            transform: `scaleX(${row.tracked / maxEmployeeTracked})`,
                                                        }}
                                                    />
                                                </span>
                                                <span className="h-bar__value">
                                                    {formatHours(row.tracked)}
                                                </span>
                                            </div>
                                        );
                                    },
                                )}
                            </div>
                        )}

                        {mode !== 'hours' && (
                            <div
                                style={{
                                    display: 'flex',
                                    justifyContent: 'space-between',
                                    marginTop: 16,
                                }}
                            >
                                <span className="h-mono h-muted">
                                    Total {formatHours(totals.tracked)} tracked
                                </span>
                            </div>
                        )}
                    </ChartCard>

                    <div className="h-stack">
                        <LiveTimerCard />

                        <section className="h-card">
                            <header className="h-chead">
                                <div>
                                    <h2>Productivity</h2>
                                    <p>How tracked time splits up</p>
                                </div>
                            </header>

                            {donutTotal > 0 ? (
                                <div className="h-donut">
                                    <div className="h-donut__box">
                                        <ResponsiveContainer
                                            width="100%"
                                            height="100%"
                                        >
                                            <PieChart>
                                                <Pie
                                                    data={donutSlices}
                                                    dataKey="value"
                                                    nameKey="label"
                                                    innerRadius={46}
                                                    outerRadius={62}
                                                    stroke="none"
                                                    startAngle={90}
                                                    endAngle={-270}
                                                    animationDuration={700}
                                                    isAnimationActive={
                                                        chartAnimated
                                                    }
                                                >
                                                    {donutSlices.map(
                                                        (slice) => (
                                                            <Cell
                                                                key={
                                                                    slice.label
                                                                }
                                                                fill={
                                                                    slice.color
                                                                }
                                                            />
                                                        ),
                                                    )}
                                                </Pie>
                                                <Tooltip
                                                    content={<ChartTooltip />}
                                                />
                                            </PieChart>
                                        </ResponsiveContainer>
                                        <div className="h-donut__center">
                                            <b>{Math.round(totals.score)}%</b>
                                            <small>Productive</small>
                                        </div>
                                    </div>

                                    <ul className="h-legend h-legend--stack">
                                        {donutSlices.map((slice) => (
                                            <li key={slice.label}>
                                                <span
                                                    className="h-dot"
                                                    style={{
                                                        background: slice.color,
                                                    }}
                                                />
                                                <span>
                                                    <b>{slice.label}</b>
                                                    <small>
                                                        {Math.round(
                                                            (slice.value /
                                                                donutTotal) *
                                                                100,
                                                        )}
                                                        % of total
                                                    </small>
                                                </span>
                                                <em>
                                                    {formatHours(slice.value)}
                                                </em>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ) : (
                                <EmptyState
                                    icon={Clock3}
                                    title="No tracked time in this range"
                                    description="Pick another date range or team to see the split."
                                />
                            )}
                        </section>
                    </div>
                </div>

                <div className="h-grid h-grid-2 h-mt">
                    <section className="h-card">
                        <header className="h-chead">
                            <div>
                                <h2>Team activity</h2>
                                <p>Productivity score by team</p>
                            </div>
                        </header>

                        <div className="h-bars">
                            {teamRows.map(({ team, totals: row }) => {
                                const people = employees.filter(
                                    (employee) => employee.team === team,
                                ).length;

                                return (
                                    <div className="h-bar" key={team}>
                                        <span className="h-bar__label">
                                            {team}
                                            <small>{people} people</small>
                                        </span>
                                        <span className="h-bar__track">
                                            <i
                                                className={`h-bar__fill h-bar__fill--${
                                                    row.score >= 85
                                                        ? 'good'
                                                        : row.score >= 70
                                                          ? 'warn'
                                                          : 'bad'
                                                }`}
                                                style={{
                                                    transform: `scaleX(${Math.min(row.score, 100) / 100})`,
                                                }}
                                            />
                                        </span>
                                        <span className="h-bar__value">
                                            {row.score}%
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                    </section>

                    <section className="h-card">
                        <header className="h-chead">
                            <div>
                                <h2>Attendance today</h2>
                                <p>
                                    Clocking status for{' '}
                                    {formatDateShort(TODAY_ISO)}
                                </p>
                            </div>
                            <div className="h-chead__actions">
                                <Link
                                    href="/attendance?tab=month"
                                    prefetch
                                    cacheFor="30s"
                                    className="h-btn h-btn--ghost h-btn--sm"
                                >
                                    View month
                                    <ChevronRight />
                                </Link>
                            </div>
                        </header>

                        <div>
                            {attendance.map(({ employee, status }) => {
                                const pill = ATTENDANCE_PILL[status];

                                return (
                                    <div
                                        key={employee.id}
                                        style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            gap: 10,
                                            padding: '9px 0',
                                            borderBottom:
                                                '1px solid var(--h-line)',
                                        }}
                                    >
                                        <Avatar
                                            name={employee.name}
                                            tone={employee.tone}
                                            size="sm"
                                        />
                                        <span
                                            className="h-cell__text"
                                            style={{ flex: 1 }}
                                        >
                                            <b>{employee.name}</b>
                                            <small>{employee.role}</small>
                                        </span>
                                        <span
                                            className={`h-pill h-pill--${pill.tone}`}
                                        >
                                            {pill.label}
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                </div>

                <section className="h-card h-mt">
                    <header className="h-chead">
                        <div>
                            <h2>Recent time entries</h2>
                            <p>Latest logged hours across the workspace</p>
                        </div>
                    </header>

                    <DataTable
                        columns={entryColumns}
                        rows={entryRows}
                        rowKey={(entry) => entry.id}
                        empty={
                            <EmptyState
                                icon={Clock3}
                                title="No recent entries"
                                description="Entries matching this filter will show up here."
                            />
                        }
                    />
                </section>
            </PageTransition>
        </>
    );
}

/**
 * The live clock owns its own state so the dashboard tree (and its charts)
 * does not re-render once per second.
 */
function LiveTimerCard() {
    const [seconds, setSeconds] = useState(6 * 3600 + 12 * 60);
    const [running, setRunning] = useState(true);

    useEffect(() => {
        if (!running) {
            return;
        }

        const timer = window.setInterval(() => {
            setSeconds((value) => value + 1);
        }, 1000);

        return () => window.clearInterval(timer);
    }, [running]);

    const toggleTimer = () => {
        if (running) {
            toast('Timer stopped · 6h 12m logged');
        }

        setRunning(!running);
    };

    const switchTimer = () => {
        setSeconds(0);
        setRunning(false);
        toast('Timer switched · Atlas redesign');
    };

    const progress = Math.min(100, (seconds / (6 * 3600)) * 100);
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);

    return (
        <section className="h-card h-card--light h-timer">
            <header className="h-chead" style={{ marginBottom: 2 }}>
                <div>
                    <h2>Tracking now</h2>
                    <p className="h-muted">
                        {running ? 'Recording in real time' : 'Timer paused'}
                    </p>
                </div>
            </header>

            <div
                className="h-timer__row"
                style={{ justifyContent: 'space-between', marginTop: 8 }}
            >
                <span className="h-timer__clock">{formatClock(seconds)}</span>
                <div className="h-timer__row">
                    <button
                        type="button"
                        className="h-btn h-btn--primary"
                        style={LIGHT_PRIMARY}
                        onClick={toggleTimer}
                    >
                        {running ? 'Stop' : 'Resume'}
                    </button>
                    <button
                        type="button"
                        className="h-btn"
                        style={LIGHT_OUTLINE}
                        onClick={switchTimer}
                    >
                        Switch
                    </button>
                </div>
            </div>

            <div className="h-timer__meta">
                <b>Atlas redesign</b>
                <small>Component specs</small>
            </div>

            <div
                className="h-timer__progress"
                role="progressbar"
                aria-label="Daily tracked time"
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={Math.round(progress)}
            >
                <i style={{ transform: `scaleX(${progress / 100})` }} />
            </div>

            <small className="h-muted">
                {hours}h {minutes}m today
            </small>
        </section>
    );
}
