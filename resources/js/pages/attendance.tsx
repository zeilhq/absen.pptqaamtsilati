import { Head } from '@inertiajs/react';
import {
    CalendarDays,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock3,
    Download,
    Gauge,
    Laptop,
    LogIn,
    Moon,
    Sunrise,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { Avatar } from '@/components/horalo/avatar';
import { ChartCard } from '@/components/horalo/chart-card';
import { DataTable } from '@/components/horalo/data-table';
import type { Column } from '@/components/horalo/data-table';
import { EmptyState } from '@/components/horalo/empty-state';
import { PageHeader } from '@/components/horalo/page-header';
import { StatCard } from '@/components/horalo/stat-card';
import { Tabs, useTab } from '@/components/horalo/tabs';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    TEAMS,
    TODAY,
    TODAY_ISO,
    attendanceFor,
    employees,
    monthDays,
    onTimeRate,
    parseIso,
    scoreTone,
} from '@/data/horalo-mock';
import { filterByQuery, useHoraloFilters } from '@/lib/horalo-filters';
import { formatDateLong, formatHours, formatMonth } from '@/lib/horalo-format';
import type { AttendanceStatus, Employee } from '@/types';

type AttendanceRow = { employee: Employee; status: AttendanceStatus };

const TAB_VALUES = ['today', 'month', 'shifts'];
const WEEKEND_DAYS = [0, 6];

const statusLabelFor: Record<AttendanceStatus, string> = {
    'on-time': 'On time',
    late: 'Late',
    leave: 'On leave',
    remote: 'Remote',
    absent: 'Absent',
};

const statusTone: Record<AttendanceStatus, string> = {
    'on-time': 'h-pill--good',
    late: 'h-pill--warn',
    leave: 'h-pill--info',
    remote: 'h-pill--info',
    absent: 'h-pill--bad',
};

const cellClass: Record<AttendanceStatus, string> = {
    'on-time': 'h-mgrid__cell--on-time',
    late: 'h-mgrid__cell--late',
    leave: 'h-mgrid__cell--leave',
    remote: 'h-mgrid__cell--remote',
    absent: 'h-mgrid__cell--absent',
};

const cellGlyph: Record<AttendanceStatus, string> = {
    'on-time': 'P',
    late: 'L',
    leave: 'V',
    remote: 'R',
    absent: 'A',
};

function isWeekend(date: string): boolean {
    return WEEKEND_DAYS.includes(parseIso(date).getDay());
}

function clockInFor(employee: Employee, status: AttendanceStatus): string {
    if (status === 'leave' || status === 'absent') {
        return '—';
    }

    const minutes =
        status === 'late' ? 20 + (employee.id % 20) : employee.id % 12;

    return `09:${String(minutes).padStart(2, '0')}`;
}

function shiftFor(employee: Employee): string {
    return employee.id % 3 === 0 ? '11:00 – 19:30' : '09:00 – 17:30';
}

function rateClass(value: number): string {
    const tone = scoreTone(value);

    return tone === 'good' ? 'h-good' : tone === 'warn' ? 'h-warn' : 'h-bad';
}

const todayColumns: Column<AttendanceRow>[] = [
    {
        key: 'employee',
        header: 'Employee',
        render: (row) => (
            <div className="h-cell">
                <Avatar name={row.employee.name} tone={row.employee.tone} />
                <div className="h-cell__text">
                    <b>{row.employee.name}</b>
                    <small>{row.employee.role}</small>
                </div>
            </div>
        ),
    },
    {
        key: 'team',
        header: 'Team',
        render: (row) => <span className="h-pill">{row.employee.team}</span>,
    },
    {
        key: 'location',
        header: 'Location',
        render: (row) => (
            <span className="h-muted">{row.employee.location}</span>
        ),
    },
    {
        key: 'status',
        header: 'Status',
        render: (row) => (
            <span className={`h-pill ${statusTone[row.status]}`}>
                {statusLabelFor[row.status]}
            </span>
        ),
    },
    {
        key: 'clock',
        header: 'Clock in',
        render: (row) => (
            <span className="h-mono">
                {clockInFor(row.employee, row.status)}
            </span>
        ),
    },
    {
        key: 'hours',
        header: 'Hours',
        align: 'right',
        render: (row) => (
            <span className="h-mono">
                {formatHours(row.employee.todayHours)}
            </span>
        ),
    },
    {
        key: 'actions',
        header: '',
        align: 'right',
        render: (row) => (
            <button
                type="button"
                className="h-btn h-btn--ghost h-btn--sm"
                onClick={() =>
                    toast(`Opening ${row.employee.name}'s attendance`)
                }
            >
                Details
            </button>
        ),
    },
];

const shiftColumns: Column<AttendanceRow>[] = [
    {
        key: 'employee',
        header: 'Employee',
        render: (row) => (
            <div className="h-cell">
                <Avatar
                    name={row.employee.name}
                    tone={row.employee.tone}
                    size="sm"
                />
                <div className="h-cell__text">
                    <b>{row.employee.name}</b>
                    <small>{row.employee.role}</small>
                </div>
            </div>
        ),
    },
    {
        key: 'shift',
        header: 'Shift',
        render: (row) => (
            <span className="h-mono">{shiftFor(row.employee)}</span>
        ),
    },
    {
        key: 'location',
        header: 'Location',
        render: (row) => (
            <span className="h-muted">{row.employee.location}</span>
        ),
    },
    {
        key: 'status',
        header: 'Status',
        align: 'right',
        render: (row) => (
            <span className={`h-pill ${statusTone[row.status]}`}>
                {statusLabelFor[row.status]}
            </span>
        ),
    },
];

export default function Attendance() {
    const filters = useHoraloFilters();
    const [tab, setTab] = useTab('today', TAB_VALUES);
    const [monthCursor, setMonthCursor] = useState(() => ({
        year: TODAY.getFullYear(),
        month: TODAY.getMonth(),
    }));

    const todayAll = useMemo(() => attendanceFor(TODAY_ISO), []);
    const teamToday = useMemo(
        () => attendanceFor(TODAY_ISO, filters.team),
        [filters.team],
    );
    const teamPeople = useMemo(
        () =>
            employees.filter(
                (employee) =>
                    filters.team === 'all' || employee.team === filters.team,
            ),
        [filters.team],
    );

    const todayRows = useMemo(
        () =>
            filterByQuery(
                teamToday,
                filters.query,
                (row) => `${row.employee.name} ${row.employee.role}`,
            ),
        [teamToday, filters.query],
    );

    const onTimeToday = todayAll.filter(
        (row) => row.status === 'on-time',
    ).length;
    const lateToday = todayAll.filter((row) => row.status === 'late').length;
    const remoteToday = todayAll.filter(
        (row) => row.status === 'remote',
    ).length;

    const teamOnTime = teamToday.filter(
        (row) => row.status === 'on-time',
    ).length;
    const teamLate = teamToday.filter((row) => row.status === 'late').length;
    const teamAway = teamToday.filter(
        (row) => row.status === 'leave' || row.status === 'remote',
    ).length;

    const avgOnTime = Math.round(
        teamPeople.reduce((sum, employee) => sum + onTimeRate(employee), 0) /
            Math.max(teamPeople.length, 1),
    );

    const teamSplit = useMemo(
        () =>
            TEAMS.map((team) => {
                const rows = attendanceFor(TODAY_ISO, team);
                const present = rows.filter(
                    (row) => row.status !== 'leave' && row.status !== 'absent',
                ).length;

                return { team, present, total: rows.length };
            }),
        [],
    );

    const days = useMemo(
        () => monthDays(monthCursor.year, monthCursor.month),
        [monthCursor],
    );

    const monthLookup = useMemo(() => {
        const lookup = new Map<string, AttendanceStatus>();

        for (const date of days) {
            for (const { employee, status } of attendanceFor(
                date,
                filters.team,
            )) {
                lookup.set(`${employee.id}:${date}`, status);
            }
        }

        return lookup;
    }, [days, filters.team]);

    const monthPeople = useMemo(
        () =>
            filterByQuery(
                teamPeople,
                filters.query,
                (employee) =>
                    `${employee.name} ${employee.role} ${employee.team}`,
            ),
        [teamPeople, filters.query],
    );

    const shiftGroups = useMemo(
        () =>
            TEAMS.filter(
                (team) => filters.team === 'all' || filters.team === team,
            )
                .map((team) => ({
                    team,
                    rows: filterByQuery(
                        teamToday.filter((row) => row.employee.team === team),
                        filters.query,
                        (row) =>
                            `${row.employee.name} ${row.employee.role} ${row.employee.location}`,
                    ),
                }))
                .filter((group) => group.rows.length > 0),
        [teamToday, filters.team, filters.query],
    );

    const moveMonth = (delta: number) => {
        setMonthCursor((cursor) => {
            const next = new Date(cursor.year, cursor.month + delta, 1);

            return { year: next.getFullYear(), month: next.getMonth() };
        });
    };

    return (
        <PageTransition>
            <Head title="Attendance" />

            <PageHeader
                title="Attendance"
                subtitle={`Today · ${onTimeToday} on time · ${lateToday} late · ${remoteToday} remote`}
                actions={
                    <>
                        <button
                            type="button"
                            className="h-btn"
                            onClick={() => toast('Attendance export queued')}
                        >
                            <Download />
                            Export
                        </button>
                        <button
                            type="button"
                            className="h-btn h-btn--primary"
                            onClick={() => toast('Clocked in at 09:12')}
                        >
                            <LogIn />
                            Clock in
                        </button>
                    </>
                }
            />

            <Tabs
                items={[
                    { value: 'today', label: 'Today' },
                    { value: 'month', label: 'Month view' },
                    { value: 'shifts', label: 'Shifts' },
                ]}
                value={tab}
                onChange={setTab}
                ariaLabel="Attendance views"
            />

            {tab === 'today' && (
                <div className="h-stack">
                    <div className="h-grid h-grid-4">
                        <StatCard
                            label="On time today"
                            value={teamOnTime}
                            icon={CheckCircle2}
                            hint="Live snapshot"
                        />
                        <StatCard
                            label="Late"
                            value={teamLate}
                            icon={Clock3}
                            hint="Live snapshot"
                        />
                        <StatCard
                            label="On leave / remote"
                            value={teamAway}
                            icon={CalendarDays}
                            hint="Live snapshot"
                        />
                        <StatCard
                            label="Avg on-time rate"
                            value={avgOnTime}
                            suffix="%"
                            icon={Gauge}
                            hint="Last 30 days"
                        />
                    </div>

                    <div className="h-split">
                        <ChartCard
                            title="Today's attendance"
                            subtitle={`${todayRows.length} people in view`}
                        >
                            <DataTable
                                columns={todayColumns}
                                rows={todayRows}
                                rowKey={(row) => row.employee.id}
                                empty={
                                    <EmptyState
                                        title="Nobody matches these filters"
                                        description="Try another team or clear the search query."
                                    />
                                }
                            />
                        </ChartCard>

                        <ChartCard
                            title="Team split"
                            subtitle="Present right now"
                        >
                            <div className="h-bars">
                                {teamSplit.map(({ team, present, total }) => (
                                    <div className="h-bar" key={team}>
                                        <span className="h-bar__label">
                                            {team}
                                            <small>
                                                {present} of {total} present
                                            </small>
                                        </span>
                                        <span className="h-bar__track">
                                            <span
                                                className="h-bar__fill"
                                                style={{
                                                    transform: `scaleX(${
                                                        total > 0
                                                            ? present / total
                                                            : 0
                                                    })`,
                                                }}
                                            />
                                        </span>
                                        <span className="h-bar__value">
                                            {present}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </ChartCard>
                    </div>
                </div>
            )}

            {tab === 'month' && (
                <ChartCard
                    title={formatMonth(monthCursor.year, monthCursor.month)}
                    subtitle="Daily attendance by person"
                    actions={
                        <div
                            style={{
                                display: 'flex',
                                alignItems: 'center',
                                gap: 6,
                            }}
                        >
                            <button
                                type="button"
                                className="h-icon-btn"
                                aria-label="Previous month"
                                onClick={() => moveMonth(-1)}
                            >
                                <ChevronLeft />
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--sm"
                                onClick={() =>
                                    setMonthCursor({
                                        year: TODAY.getFullYear(),
                                        month: TODAY.getMonth(),
                                    })
                                }
                            >
                                Today
                            </button>
                            <button
                                type="button"
                                className="h-icon-btn"
                                aria-label="Next month"
                                onClick={() => moveMonth(1)}
                            >
                                <ChevronRight />
                            </button>
                        </div>
                    }
                >
                    {monthPeople.length === 0 ? (
                        <EmptyState
                            icon={CalendarDays}
                            title="No employees in view"
                            description="Try another team or clear the search query."
                        />
                    ) : (
                        <div className="h-scroll-x">
                            <table className="h-mgrid">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        {days.map((date) => (
                                            <th
                                                key={date}
                                                title={formatDateLong(date)}
                                            >
                                                {parseIso(date).getDate()}
                                            </th>
                                        ))}
                                        <th>On time %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {monthPeople.map((employee) => (
                                        <tr key={employee.id}>
                                            <td>
                                                <div className="h-mgrid__person">
                                                    <Avatar
                                                        name={employee.name}
                                                        tone={employee.tone}
                                                        size="sm"
                                                    />
                                                    <b>{employee.name}</b>
                                                </div>
                                            </td>
                                            {days.map((date) => {
                                                const weekend = isWeekend(date);
                                                const status = monthLookup.get(
                                                    `${employee.id}:${date}`,
                                                );

                                                if (!status || weekend) {
                                                    return (
                                                        <td key={date}>
                                                            <span
                                                                className={`h-mgrid__cell${
                                                                    weekend
                                                                        ? ' h-mgrid__cell--weekend'
                                                                        : ''
                                                                }`}
                                                                title={`${formatDateLong(date)}${
                                                                    weekend
                                                                        ? ' · Weekend'
                                                                        : ''
                                                                }`}
                                                            />
                                                        </td>
                                                    );
                                                }

                                                return (
                                                    <td key={date}>
                                                        <span
                                                            className={`h-mgrid__cell ${cellClass[status]}`}
                                                            title={`${formatDateLong(date)} · ${statusLabelFor[status]}`}
                                                        >
                                                            {cellGlyph[status]}
                                                        </span>
                                                    </td>
                                                );
                                            })}
                                            <td>
                                                <span
                                                    className={`h-mono ${rateClass(
                                                        onTimeRate(employee),
                                                    )}`}
                                                >
                                                    {onTimeRate(employee)}%
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>

                            <ul className="h-legend" style={{ marginTop: 14 }}>
                                <li>
                                    <i className="h-dot h-dot--a" />
                                    On time
                                </li>
                                <li>
                                    <i className="h-dot h-dot--warn" />
                                    Late
                                </li>
                                <li>
                                    <i className="h-dot h-dot--info" />
                                    Leave / remote
                                </li>
                                <li>
                                    <i className="h-dot h-dot--bad" />
                                    Absent
                                </li>
                            </ul>
                        </div>
                    )}
                </ChartCard>
            )}

            {tab === 'shifts' && (
                <div className="h-stack">
                    <div className="h-grid h-grid-3">
                        <StatCard
                            label="Morning shift"
                            value={
                                teamPeople.filter(
                                    (employee) => employee.id % 3 !== 0,
                                ).length
                            }
                            icon={Sunrise}
                            hint="09:00 – 17:30"
                        />
                        <StatCard
                            label="Evening shift"
                            value={
                                teamPeople.filter(
                                    (employee) => employee.id % 3 === 0,
                                ).length
                            }
                            icon={Moon}
                            hint="11:00 – 19:30"
                        />
                        <StatCard
                            label="Remote today"
                            value={
                                teamToday.filter(
                                    (row) => row.status === 'remote',
                                ).length
                            }
                            icon={Laptop}
                            hint="Live snapshot"
                        />
                    </div>

                    {shiftGroups.length === 0 ? (
                        <div className="h-card">
                            <EmptyState
                                icon={CalendarDays}
                                title="No shifts match these filters"
                                description="Try another team or clear the search query."
                            />
                        </div>
                    ) : (
                        shiftGroups.map((group) => (
                            <ChartCard
                                key={group.team}
                                title={`${group.team} shift`}
                                subtitle={`${group.rows.length} people today`}
                            >
                                <DataTable
                                    columns={shiftColumns}
                                    rows={group.rows}
                                    rowKey={(row) => row.employee.id}
                                    compact
                                />
                            </ChartCard>
                        ))
                    )}
                </div>
            )}
        </PageTransition>
    );
}
