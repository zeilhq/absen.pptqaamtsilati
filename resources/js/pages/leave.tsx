import { Head } from '@inertiajs/react';
import {
    CalendarCheck,
    CalendarDays,
    Check,
    ChevronLeft,
    ChevronRight,
    Clock3,
    Palmtree,
    Plus,
    Sun,
    Users,
    X,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { Avatar } from '@/components/horalo/avatar';
import { ChartCard } from '@/components/horalo/chart-card';
import { DataTable } from '@/components/horalo/data-table';
import type { Column } from '@/components/horalo/data-table';
import { EmptyState } from '@/components/horalo/empty-state';
import { Modal } from '@/components/horalo/modal';
import { PageHeader } from '@/components/horalo/page-header';
import { StatCard } from '@/components/horalo/stat-card';
import { Tabs, useTab } from '@/components/horalo/tabs';
import { undoToast } from '@/components/horalo/toast';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    addDaysIso,
    eachDateIso,
    employeeByName,
    employees,
    holidayFor,
    holidays,
    iso,
    leaveRequests,
    monthDays,
    parseIso,
    TODAY,
    TODAY_ISO,
} from '@/data/horalo-mock';
import { filterByQuery, useHoraloFilters } from '@/lib/horalo-filters';
import {
    formatDateLong,
    formatDateShort,
    formatMonth,
    formatWeekday,
} from '@/lib/horalo-format';
import type { LeaveKind, LeaveRequest } from '@/types';

const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const KINDS: LeaveKind[] = ['Vacation', 'Sick', 'Remote', 'Personal'];

const KIND_CLASS: Record<LeaveKind, string> = {
    Vacation: 'h-pill--info',
    Sick: 'h-pill--bad',
    Remote: 'h-pill--info',
    Personal: 'h-pill--warn',
};

type LeaveDraft = {
    employee: string;
    kind: LeaveKind;
    from: string;
    to: string;
    note: string;
};

type StatusFilter = 'all' | 'pending' | 'approved';

function defaultDraft(): LeaveDraft {
    return {
        employee: employees[0]?.name ?? '',
        kind: 'Vacation',
        from: TODAY_ISO,
        to: addDaysIso(TODAY_ISO, 2),
        note: '',
    };
}

function countWorkingDays(from: string, to: string): number {
    if (!from || !to || to < from) {
        return 0;
    }

    return eachDateIso(from, to).filter((date) => {
        const day = parseIso(date).getDay();

        return day !== 0 && day !== 6 && !holidayFor(date);
    }).length;
}

function relativeLabel(date: string): string {
    if (date < TODAY_ISO) {
        return 'Passed';
    }

    if (date === TODAY_ISO) {
        return 'Today';
    }

    const days = eachDateIso(TODAY_ISO, date).length - 1;

    return `in ${days} day${days === 1 ? '' : 's'}`;
}

export default function Leave() {
    const filters = useHoraloFilters();
    const { team, query } = filters;

    const [tab, setTab] = useTab('requests', [
        'requests',
        'calendar',
        'holidays',
    ]);
    const [requests, setRequests] = useState<LeaveRequest[]>(
        () => leaveRequests,
    );
    const [statusFilter, setStatusFilter] = useState<StatusFilter>('all');
    const [requestOpen, setRequestOpen] = useState(false);
    const [draft, setDraft] = useState<LeaveDraft>(defaultDraft);
    const [selectedDay, setSelectedDay] = useState<string | null>(null);
    const [view, setView] = useState(() => ({
        year: TODAY.getFullYear(),
        month: TODAY.getMonth(),
    }));

    const monthFirst = iso(new Date(TODAY.getFullYear(), TODAY.getMonth(), 1));
    const monthLast =
        monthDays(TODAY.getFullYear(), TODAY.getMonth()).at(-1) ?? TODAY_ISO;

    const scopedRequests = useMemo(
        () =>
            filterByQuery(
                requests.filter((row) => team === 'all' || row.team === team),
                query,
                (row) => `${row.employee} ${row.team} ${row.kind}`,
            ),
        [requests, team, query],
    );

    const pendingCount = scopedRequests.filter(
        (row) => row.status === 'pending',
    ).length;
    const approvedThisMonth = scopedRequests.filter(
        (row) =>
            row.status === 'approved' &&
            row.from <= monthLast &&
            row.to >= monthFirst,
    );
    const approved = scopedRequests.filter((row) => row.status === 'approved');
    const daysBooked = approved.reduce((sum, row) => sum + row.days, 0);
    const awayToday = approved.filter(
        (row) => row.from <= TODAY_ISO && row.to >= TODAY_ISO,
    );
    const peopleAwayToday = new Set(awayToday.map((row) => row.employee)).size;
    const peopleAwayThisMonth = new Set(
        approvedThisMonth.map((row) => row.employee),
    ).size;

    const tableRequests = useMemo(() => {
        const rows =
            statusFilter === 'all'
                ? scopedRequests
                : scopedRequests.filter((row) => row.status === statusFilter);

        return [...rows].sort((a, b) =>
            a.status === b.status
                ? a.from.localeCompare(b.from)
                : a.status === 'pending'
                  ? -1
                  : 1,
        );
    }, [scopedRequests, statusFilter]);

    const leaveByDate = useMemo(() => {
        const map = new Map<string, LeaveRequest[]>();

        for (const leave of scopedRequests) {
            for (const date of eachDateIso(leave.from, leave.to)) {
                const list = map.get(date);

                if (list) {
                    list.push(leave);
                } else {
                    map.set(date, [leave]);
                }
            }
        }

        return map;
    }, [scopedRequests]);

    const monthGrid = useMemo(() => {
        const first = iso(new Date(view.year, view.month, 1));
        const days = monthDays(view.year, view.month);
        const leading = (parseIso(first).getDay() + 6) % 7;
        const total = Math.ceil((leading + days.length) / 7) * 7;

        return eachDateIso(
            addDaysIso(first, -leading),
            addDaysIso(first, total - leading - 1),
        );
    }, [view]);

    const sortedHolidays = useMemo(
        () => [...holidays].sort((a, b) => a.date.localeCompare(b.date)),
        [],
    );
    const holidaysThisYear = holidays.filter(
        (holiday) =>
            parseIso(holiday.date).getFullYear() === TODAY.getFullYear(),
    ).length;
    const nextHoliday = sortedHolidays.find(
        (holiday) => holiday.date >= TODAY_ISO,
    );
    const nextHolidayDays = nextHoliday
        ? eachDateIso(TODAY_ISO, nextHoliday.date).length - 1
        : 0;
    const longWeekends = holidays.filter((holiday) => {
        const day = parseIso(holiday.date).getDay();

        return day === 1 || day === 5;
    }).length;

    const draftDays = useMemo(
        () => countWorkingDays(draft.from, draft.to),
        [draft.from, draft.to],
    );
    const draftInvalid =
        !draft.employee || !draft.from || !draft.to || draft.to < draft.from;

    const toneFor = (leave: LeaveRequest) =>
        employeeByName(leave.employee)?.tone ?? leave.tone;

    const openRequest = () => {
        setDraft(defaultDraft());
        setRequestOpen(true);
    };

    const approve = (id: number) => {
        setRequests((previous) =>
            previous.map((row) =>
                row.id === id ? { ...row, status: 'approved' as const } : row,
            ),
        );
        toast('Leave approved');
    };

    const decline = (id: number) => {
        const target = requests.find((row) => row.id === id);

        setRequests((previous) => previous.filter((row) => row.id !== id));
        undoToast('Leave request declined', () => {
            if (target) {
                setRequests((previous) => [...previous, target]);
            }
        });
    };

    const submitRequest = () => {
        const employee = employeeByName(draft.employee);

        if (!employee || draftInvalid || draftDays === 0) {
            return;
        }

        const id = Math.max(0, ...requests.map((row) => row.id)) + 1;

        setRequests((previous) => [
            {
                id,
                employee: employee.name,
                team: employee.team,
                tone: employee.tone,
                kind: draft.kind,
                from: draft.from,
                to: draft.to,
                days: draftDays,
                status: 'pending',
                note: draft.note.trim(),
            },
            ...previous,
        ]);
        setRequestOpen(false);
        toast('Leave request sent for approval');
    };

    const shiftMonth = (delta: number) => {
        setView((current) => {
            const next = new Date(current.year, current.month + delta, 1);

            return { year: next.getFullYear(), month: next.getMonth() };
        });
    };

    const requestColumns: Column<LeaveRequest>[] = [
        {
            key: 'employee',
            header: 'Employee',
            render: (row) => (
                <span className="h-cell">
                    <Avatar name={row.employee} tone={toneFor(row)} size="sm" />
                    <span className="h-cell__text">
                        <b>{row.employee}</b>
                        <small>{formatDateLong(row.from)}</small>
                    </span>
                </span>
            ),
        },
        {
            key: 'team',
            header: 'Team',
            render: (row) => (
                <span className="h-pill h-pill--muted">{row.team}</span>
            ),
        },
        {
            key: 'kind',
            header: 'Kind',
            render: (row) => (
                <span className={`h-pill ${KIND_CLASS[row.kind]}`}>
                    {row.kind}
                </span>
            ),
        },
        {
            key: 'from',
            header: 'First day',
            render: (row) => (
                <span className="h-mono">{formatDateShort(row.from)}</span>
            ),
        },
        {
            key: 'to',
            header: 'Last day',
            render: (row) => (
                <span className="h-mono">{formatDateShort(row.to)}</span>
            ),
        },
        {
            key: 'days',
            header: 'Working days',
            align: 'right',
            render: (row) => <span className="h-mono">{row.days}</span>,
        },
        {
            key: 'status',
            header: 'Status',
            render: (row) => (
                <span
                    className={`h-pill ${
                        row.status === 'approved'
                            ? 'h-pill--good'
                            : 'h-pill--warn'
                    }`}
                >
                    {row.status === 'approved' ? 'Approved' : 'Pending'}
                </span>
            ),
        },
        {
            key: 'actions',
            header: 'Actions',
            align: 'right',
            render: (row) =>
                row.status === 'pending' ? (
                    <span className="flex items-center justify-end gap-1">
                        <button
                            type="button"
                            className="h-btn h-btn--ghost h-btn--sm"
                            onClick={() => approve(row.id)}
                        >
                            <Check /> Approve
                        </button>
                        <button
                            type="button"
                            className="h-btn h-btn--ghost h-btn--sm"
                            onClick={() => decline(row.id)}
                        >
                            <X /> Decline
                        </button>
                    </span>
                ) : (
                    <span className="h-pill h-pill--good">
                        <Check size={11} /> Approved
                    </span>
                ),
        },
    ];

    const dayColumns: Column<LeaveRequest>[] = [
        {
            key: 'employee',
            header: 'Employee',
            render: (row) => (
                <span className="h-cell">
                    <Avatar name={row.employee} tone={toneFor(row)} size="sm" />
                    <b>{row.employee}</b>
                </span>
            ),
        },
        {
            key: 'team',
            header: 'Team',
            render: (row) => (
                <span className="h-pill h-pill--muted">{row.team}</span>
            ),
        },
        {
            key: 'kind',
            header: 'Kind',
            render: (row) => (
                <span className={`h-pill ${KIND_CLASS[row.kind]}`}>
                    {row.kind}
                </span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            render: (row) => (
                <span
                    className={`h-pill ${
                        row.status === 'approved'
                            ? 'h-pill--good'
                            : 'h-pill--warn'
                    }`}
                >
                    {row.status === 'approved' ? 'Approved' : 'Pending'}
                </span>
            ),
        },
    ];

    const holidayColumns: Column<(typeof holidays)[number]>[] = [
        {
            key: 'date',
            header: 'Date',
            render: (row) => <b>{formatDateLong(row.date)}</b>,
        },
        {
            key: 'name',
            header: 'Holiday',
            render: (row) => row.name,
        },
        {
            key: 'weekday',
            header: 'Weekday',
            render: (row) => (
                <span className="h-mono h-muted">
                    {formatWeekday(row.date)}
                </span>
            ),
        },
        {
            key: 'when',
            header: 'When',
            align: 'right',
            render: (row) => (
                <span
                    className={`h-pill ${
                        row.date < TODAY_ISO ? 'h-pill--muted' : 'h-pill--info'
                    }`}
                >
                    {relativeLabel(row.date)}
                </span>
            ),
        },
    ];

    const selectedLeave = selectedDay
        ? (leaveByDate.get(selectedDay) ?? [])
        : [];
    const selectedHoliday = selectedDay ? holidayFor(selectedDay) : undefined;

    return (
        <>
            <Head title="Leave & holidays" />

            <PageTransition>
                <PageHeader
                    title="Leave & Holidays"
                    subtitle={`${pendingCount} request${
                        pendingCount === 1 ? '' : 's'
                    } waiting · ${peopleAwayThisMonth} ${
                        peopleAwayThisMonth === 1 ? 'person' : 'people'
                    } away this month`}
                    actions={
                        <>
                            <button
                                type="button"
                                className="h-btn"
                                onClick={() => setTab('calendar')}
                            >
                                <CalendarDays /> Team calendar
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                onClick={openRequest}
                            >
                                <Plus /> Request leave
                            </button>
                        </>
                    }
                />

                <Tabs
                    items={[
                        {
                            value: 'requests',
                            label: 'Requests',
                            count: pendingCount,
                        },
                        { value: 'calendar', label: 'Calendar' },
                        { value: 'holidays', label: 'Holidays' },
                    ]}
                    value={tab}
                    onChange={setTab}
                    ariaLabel="Leave sections"
                />

                {tab === 'requests' && (
                    <>
                        <div className="h-grid h-grid-4">
                            <StatCard
                                label="Pending requests"
                                value={pendingCount}
                                icon={Clock3}
                                hint="Waiting for approval"
                            />
                            <StatCard
                                label="Approved this month"
                                value={approvedThisMonth.length}
                                icon={CalendarCheck}
                                hint={`In ${formatMonth(
                                    TODAY.getFullYear(),
                                    TODAY.getMonth(),
                                )}`}
                            />
                            <StatCard
                                label="Days booked"
                                value={daysBooked}
                                suffix="days"
                                icon={Sun}
                                hint="Approved working days"
                            />
                            <StatCard
                                label="People away today"
                                value={peopleAwayToday}
                                icon={Users}
                                hint={formatDateLong(TODAY_ISO)}
                            />
                        </div>

                        <div
                            className="h-grid h-split"
                            style={{ marginTop: 16 }}
                        >
                            <ChartCard
                                title="Leave requests"
                                subtitle="Approve or decline pending time off"
                                actions={
                                    <div className="h-seg">
                                        {(
                                            [
                                                'all',
                                                'pending',
                                                'approved',
                                            ] as StatusFilter[]
                                        ).map((value) => (
                                            <button
                                                key={value}
                                                type="button"
                                                aria-pressed={
                                                    statusFilter === value
                                                }
                                                onClick={() =>
                                                    setStatusFilter(value)
                                                }
                                            >
                                                {value === 'all'
                                                    ? 'All'
                                                    : value === 'pending'
                                                      ? 'Pending'
                                                      : 'Approved'}
                                            </button>
                                        ))}
                                    </div>
                                }
                            >
                                <DataTable
                                    columns={requestColumns}
                                    rows={tableRequests}
                                    rowKey={(row) => row.id}
                                    compact
                                    empty={
                                        <EmptyState
                                            icon={Palmtree}
                                            title="No leave requests"
                                            description="Try another team, status, or search term."
                                        />
                                    }
                                />
                            </ChartCard>

                            <section className="h-card">
                                <header className="h-chead">
                                    <div>
                                        <h2>Away today</h2>
                                        <p>{formatDateLong(TODAY_ISO)}</p>
                                    </div>
                                    <span className="h-pill h-pill--muted">
                                        {awayToday.length}
                                    </span>
                                </header>

                                {awayToday.length === 0 ? (
                                    <EmptyState
                                        icon={Users}
                                        title="Everyone is in"
                                        description="No approved leave covers today."
                                    />
                                ) : (
                                    <ul className="flex flex-col gap-2">
                                        {awayToday.map((leave) => (
                                            <li
                                                key={leave.id}
                                                className="flex items-center justify-between gap-3 rounded-[10px] border border-[var(--h-line)] p-2"
                                            >
                                                <span className="h-cell">
                                                    <Avatar
                                                        name={leave.employee}
                                                        tone={toneFor(leave)}
                                                        size="sm"
                                                    />
                                                    <span className="h-cell__text">
                                                        <b>{leave.employee}</b>
                                                        <small>
                                                            {formatDateShort(
                                                                leave.from,
                                                            )}{' '}
                                                            –{' '}
                                                            {formatDateShort(
                                                                leave.to,
                                                            )}
                                                        </small>
                                                    </span>
                                                </span>
                                                <span
                                                    className={`h-pill ${KIND_CLASS[leave.kind]}`}
                                                >
                                                    {leave.kind}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </section>
                        </div>
                    </>
                )}

                {tab === 'calendar' && (
                    <ChartCard
                        title={formatMonth(view.year, view.month)}
                        subtitle="People away and public holidays"
                        actions={
                            <div className="flex items-center gap-1">
                                <button
                                    type="button"
                                    className="h-icon-btn"
                                    aria-label="Previous month"
                                    onClick={() => shiftMonth(-1)}
                                >
                                    <ChevronLeft />
                                </button>
                                <button
                                    type="button"
                                    className="h-btn h-btn--ghost h-btn--sm"
                                    onClick={() =>
                                        setView({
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
                                    onClick={() => shiftMonth(1)}
                                >
                                    <ChevronRight />
                                </button>
                            </div>
                        }
                    >
                        <div className="h-cal__grid">
                            {WEEKDAYS.map((label) => (
                                <div key={label} className="h-cal__head">
                                    {label}
                                </div>
                            ))}

                            {monthGrid.map((date) => {
                                const parsed = parseIso(date);
                                const outside =
                                    parsed.getMonth() !== view.month ||
                                    parsed.getFullYear() !== view.year;
                                const weekend =
                                    parsed.getDay() === 0 ||
                                    parsed.getDay() === 6;
                                const holiday = holidayFor(date);
                                const dayLeave = leaveByDate.get(date) ?? [];
                                const classes = [
                                    'h-cal__day',
                                    'cursor-pointer',
                                    weekend ? 'is-weekend' : '',
                                    outside ? 'is-outside' : '',
                                    date === TODAY_ISO ? 'is-today' : '',
                                    holiday ? 'is-holiday' : '',
                                ]
                                    .filter(Boolean)
                                    .join(' ');

                                return (
                                    <button
                                        key={date}
                                        type="button"
                                        className={classes}
                                        aria-label={`${formatDateLong(date)}${
                                            dayLeave.length > 0
                                                ? `, ${dayLeave.length} away`
                                                : ''
                                        }`}
                                        onClick={() => setSelectedDay(date)}
                                    >
                                        <span className="h-cal__num">
                                            {parsed.getDate()}
                                        </span>
                                        {holiday && (
                                            <span
                                                className="h-cal__label"
                                                title={holiday.name}
                                            >
                                                {holiday.name}
                                            </span>
                                        )}
                                        {dayLeave.length > 0 && (
                                            <span className="h-cal__badges">
                                                {dayLeave
                                                    .slice(0, 4)
                                                    .map((leave) => (
                                                        <Avatar
                                                            key={leave.id}
                                                            name={
                                                                leave.employee
                                                            }
                                                            tone={toneFor(
                                                                leave,
                                                            )}
                                                            size="sm"
                                                        />
                                                    ))}
                                                {dayLeave.length > 4 && (
                                                    <span className="h-mono text-[9px] text-[var(--h-muted)]">
                                                        +{dayLeave.length - 4}
                                                    </span>
                                                )}
                                            </span>
                                        )}
                                    </button>
                                );
                            })}
                        </div>

                        <ul className="h-legend mt-3">
                            <li>
                                <span className="h-dot h-dot--muted" />
                                Weekend
                            </li>
                            <li>
                                <span className="h-dot h-dot--info" />
                                Public holiday
                            </li>
                            <li>
                                <span className="h-dot" />
                                Today
                            </li>
                        </ul>
                    </ChartCard>
                )}

                {tab === 'holidays' && (
                    <>
                        <div className="h-grid h-grid-3">
                            <StatCard
                                label="Holidays this year"
                                value={holidaysThisYear}
                                icon={Sun}
                                hint={`Calendar year ${TODAY.getFullYear()}`}
                            />
                            <StatCard
                                label="Next holiday"
                                value={nextHolidayDays}
                                suffix="days away"
                                icon={CalendarCheck}
                                hint={
                                    nextHoliday?.name ?? 'No upcoming holiday'
                                }
                            />
                            <StatCard
                                label="Long weekends"
                                value={longWeekends}
                                icon={CalendarDays}
                                hint="Holidays on a Monday or Friday"
                            />
                        </div>

                        <div
                            className="h-grid h-split"
                            style={{ marginTop: 16 }}
                        >
                            <ChartCard
                                title="Public holidays"
                                subtitle="Sorted by date"
                                actions={
                                    <span className="h-pill h-pill--muted">
                                        {sortedHolidays.length} days
                                    </span>
                                }
                            >
                                <DataTable
                                    columns={holidayColumns}
                                    rows={sortedHolidays}
                                    rowKey={(row) => row.date}
                                    compact
                                    empty={
                                        <EmptyState
                                            icon={Sun}
                                            title="No holidays configured"
                                        />
                                    }
                                />
                            </ChartCard>

                            <section className="h-card">
                                <header className="h-chead">
                                    <div>
                                        <h2>Next holiday</h2>
                                        <p>Countdown from today</p>
                                    </div>
                                    <Sun size={16} />
                                </header>

                                {nextHoliday ? (
                                    <div className="flex flex-col gap-2">
                                        <span className="h-stat__value">
                                            {nextHolidayDays}
                                            <small> days</small>
                                        </span>
                                        <b
                                            style={{
                                                fontFamily:
                                                    'var(--h-font-heading)',
                                                fontSize: 18,
                                            }}
                                        >
                                            {nextHoliday.name}
                                        </b>
                                        <p className="text-xs text-[var(--h-muted)]">
                                            {formatDateLong(nextHoliday.date)} ·{' '}
                                            {formatWeekday(nextHoliday.date)}
                                        </p>
                                        <div className="h-divider" />
                                        <p className="text-xs text-[var(--h-muted)]">
                                            {relativeLabel(nextHoliday.date)}.
                                            Plan approvals before the break.
                                        </p>
                                    </div>
                                ) : (
                                    <EmptyState
                                        icon={Sun}
                                        title="No upcoming holidays"
                                        description="Add holidays for the next calendar year."
                                    />
                                )}
                            </section>
                        </div>
                    </>
                )}

                <Modal
                    open={requestOpen}
                    onClose={() => setRequestOpen(false)}
                    title="Request leave"
                    description="Send a time off request for approval."
                    maxWidth={560}
                    footer={
                        <>
                            <button
                                type="button"
                                className="h-btn h-btn--ghost"
                                onClick={() => setRequestOpen(false)}
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                disabled={draftInvalid || draftDays === 0}
                                onClick={submitRequest}
                            >
                                Send request
                            </button>
                        </>
                    }
                >
                    <div className="h-grid h-grid-2">
                        <label className="h-field">
                            <span className="h-label">Who</span>
                            <select
                                className="h-select"
                                value={draft.employee}
                                onChange={(event) =>
                                    setDraft((current) => ({
                                        ...current,
                                        employee: event.target.value,
                                    }))
                                }
                            >
                                {employees.map((employee) => (
                                    <option
                                        key={employee.id}
                                        value={employee.name}
                                    >
                                        {employee.name} · {employee.team}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="h-field">
                            <span className="h-label">Kind</span>
                            <select
                                className="h-select"
                                value={draft.kind}
                                onChange={(event) =>
                                    setDraft((current) => ({
                                        ...current,
                                        kind: event.target.value as LeaveKind,
                                    }))
                                }
                            >
                                {KINDS.map((kind) => (
                                    <option key={kind} value={kind}>
                                        {kind}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="h-field">
                            <span className="h-label">First day</span>
                            <input
                                type="date"
                                className="h-input"
                                value={draft.from}
                                onChange={(event) =>
                                    setDraft((current) => ({
                                        ...current,
                                        from: event.target.value,
                                    }))
                                }
                            />
                        </label>

                        <label className="h-field">
                            <span className="h-label">Last day</span>
                            <input
                                type="date"
                                className="h-input"
                                value={draft.to}
                                onChange={(event) =>
                                    setDraft((current) => ({
                                        ...current,
                                        to: event.target.value,
                                    }))
                                }
                            />
                        </label>
                    </div>

                    <label className="h-field h-mt">
                        <span className="h-label">Note</span>
                        <textarea
                            className="h-textarea"
                            placeholder="Optional context for the approver"
                            value={draft.note}
                            onChange={(event) =>
                                setDraft((current) => ({
                                    ...current,
                                    note: event.target.value,
                                }))
                            }
                        />
                    </label>

                    <div className="mt-3 flex items-center justify-between rounded-[10px] border border-[var(--h-line)] p-3">
                        <span className="h-stat__label">
                            <Clock3 size={14} /> Working days
                        </span>
                        <span
                            className="h-stat__value"
                            style={{ fontSize: 24 }}
                        >
                            {draftDays}
                            <small> days</small>
                        </span>
                    </div>

                    {draftInvalid ? (
                        <p className="h-help">
                            Pick a last day that is on or after the first day.
                        </p>
                    ) : draftDays === 0 ? (
                        <p className="h-help">
                            That range has no working days. Weekends and public
                            holidays are excluded.
                        </p>
                    ) : (
                        <p className="h-help">
                            Weekends and public holidays are excluded from the
                            count.
                        </p>
                    )}
                </Modal>

                <Modal
                    open={selectedDay !== null}
                    onClose={() => setSelectedDay(null)}
                    title={selectedDay ? formatDateLong(selectedDay) : 'Day'}
                    description={
                        selectedHoliday
                            ? `${selectedHoliday.name} · public holiday`
                            : `${selectedLeave.length} ${
                                  selectedLeave.length === 1
                                      ? 'person'
                                      : 'people'
                              } away`
                    }
                    footer={
                        <button
                            type="button"
                            className="h-btn"
                            onClick={() => setSelectedDay(null)}
                        >
                            Close
                        </button>
                    }
                >
                    {selectedHoliday && (
                        <p className="mb-3 flex items-center gap-2 text-xs text-[var(--h-info)]">
                            <Sun size={14} /> {selectedHoliday.name}
                        </p>
                    )}

                    {selectedLeave.length > 0 ? (
                        <DataTable
                            columns={dayColumns}
                            rows={selectedLeave}
                            rowKey={(row) => row.id}
                            compact
                        />
                    ) : (
                        <EmptyState
                            icon={Palmtree}
                            title="Nobody is away"
                            description="No leave overlaps this date."
                        />
                    )}
                </Modal>
            </PageTransition>
        </>
    );
}
