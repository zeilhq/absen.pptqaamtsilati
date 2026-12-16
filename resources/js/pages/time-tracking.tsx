import { Head } from '@inertiajs/react';
import {
    CalendarDays,
    CheckCheck,
    Clock3,
    Inbox,
    Pause,
    Play,
    Square,
    Users,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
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
    TEAMS,
    employeeByName,
    employees,
    projects,
    timesheets,
} from '@/data/horalo-mock';
import { useHoraloFilters } from '@/lib/horalo-filters';
import { formatClock, formatHours } from '@/lib/horalo-format';
import type { Timesheet } from '@/types';

const RUNNING_BASE = [
    2 * 3600 + 14 * 60 + 8,
    1 * 3600 + 42 * 60 + 31,
    3 * 3600 + 5 * 60 + 2,
    58 * 60 + 44,
    4 * 3600 + 21 * 60 + 9,
];

export default function TimeTracking() {
    const filters = useHoraloFilters();
    const [tab, setTab] = useTab('timesheets', [
        'timesheets',
        'timer',
        'approvals',
    ]);

    const [modalOpen, setModalOpen] = useState(false);
    const [draftProject, setDraftProject] = useState(
        projects[0]?.name ?? 'Atlas redesign',
    );
    const [draftTask, setDraftTask] = useState('');
    const [billable, setBillable] = useState(true);

    const [mainProject, setMainProject] = useState('Atlas redesign');
    const [mainTask, setMainTask] = useState('Component specs');
    const [startSignal, setStartSignal] = useState(0);

    const [allApproved, setAllApproved] = useState(false);
    const [approvedIds, setApprovedIds] = useState<number[]>([]);

    const needle = filters.query.trim().toLowerCase();
    const rows = timesheets.filter(
        (timesheet) =>
            (filters.team === 'all' || timesheet.team === filters.team) &&
            (!needle ||
                `${timesheet.employee} ${timesheet.team} ${timesheet.week}`
                    .toLowerCase()
                    .includes(needle)),
    );

    const submittedHours = rows.reduce(
        (sum, timesheet) => sum + timesheet.hours,
        0,
    );
    const averageHours = rows.length > 0 ? submittedHours / rows.length : 0;

    const pendingRows = rows.filter(
        (timesheet) => !approvedIds.includes(timesheet.id),
    );
    const waitingCount = allApproved ? 0 : pendingRows.length;
    const waitingHours = allApproved
        ? 0
        : pendingRows.reduce((sum, timesheet) => sum + timesheet.hours, 0);
    const oldestWeek = timesheets[timesheets.length - 1]?.week ?? '—';

    const teamCount = (team: string) =>
        team === 'all'
            ? timesheets.length
            : timesheets.filter((timesheet) => timesheet.team === team).length;

    const sheetColumns: Column<Timesheet>[] = [
        {
            key: 'employee',
            header: 'Employee',
            render: (timesheet) => {
                const person = employeeByName(timesheet.employee);

                return (
                    <span className="h-cell">
                        <Avatar
                            name={timesheet.employee}
                            tone={person?.tone ?? 'slate'}
                            size="sm"
                        />
                        <span className="h-cell__text">
                            <b>{timesheet.employee}</b>
                            <small>{timesheet.team}</small>
                        </span>
                    </span>
                );
            },
        },
        {
            key: 'week',
            header: 'Week',
            render: (timesheet) => timesheet.week,
        },
        {
            key: 'hours',
            header: 'Hours',
            align: 'right',
            render: (timesheet) => (
                <span className="h-mono">{formatHours(timesheet.hours)}</span>
            ),
        },
        {
            key: 'submitted',
            header: 'Submitted',
            render: (timesheet) => (
                <span className="h-muted">{timesheet.submitted}</span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            render: () => <span className="h-pill h-pill--warn">Pending</span>,
        },
        {
            key: 'view',
            header: '',
            align: 'right',
            render: (timesheet) => (
                <button
                    type="button"
                    className="h-btn h-btn--ghost h-btn--sm"
                    onClick={() =>
                        toast(`Opening ${timesheet.employee}'s timesheet`)
                    }
                >
                    View
                </button>
            ),
        },
    ];

    const approveOne = (timesheet: Timesheet) => {
        setApprovedIds((ids) => [...ids, timesheet.id]);
        undoToast(`${timesheet.employee}'s timesheet approved`, () => {
            setApprovedIds((ids) => ids.filter((id) => id !== timesheet.id));
        });
    };

    const approveAll = () => {
        const count = pendingRows.length;

        if (count === 0) {
            return;
        }

        const previous = approvedIds;
        setAllApproved(true);
        undoToast(`${count} timesheets approved`, () => {
            setAllApproved(false);
            setApprovedIds(previous);
        });
    };

    const approvalColumns: Column<Timesheet>[] = [
        ...sheetColumns.slice(0, 5),
        {
            key: 'approve',
            header: '',
            align: 'right',
            render: (timesheet) => (
                <button
                    type="button"
                    className="h-btn h-btn--sm"
                    onClick={() => approveOne(timesheet)}
                >
                    Approve
                </button>
            ),
        },
    ];

    const selectTeam = (team: string) => {
        setAllApproved(false);
        filters.setFilters({ team });
    };

    const startMainTimer = () => {
        setMainProject(draftProject);
        setMainTask(draftTask.trim() || 'Component specs');
        setStartSignal((value) => value + 1);
        setModalOpen(false);
        toast('Timer started');
    };

    return (
        <>
            <Head title="Time Tracking" />

            <PageTransition>
                <PageHeader
                    title="Time Tracking"
                    subtitle={`18 timers running · ${timesheets.length} timesheets to approve`}
                    actions={
                        <>
                            <button
                                type="button"
                                className="h-btn"
                                onClick={() => setModalOpen(true)}
                            >
                                <Play />
                                Start a timer
                            </button>
                            {tab === 'approvals' && (
                                <button
                                    type="button"
                                    className="h-btn h-btn--primary"
                                    onClick={approveAll}
                                    disabled={waitingCount === 0}
                                >
                                    <CheckCheck />
                                    Approve all
                                </button>
                            )}
                        </>
                    }
                />

                <Tabs
                    items={[
                        {
                            value: 'timesheets',
                            label: 'Timesheets',
                            count: rows.length,
                        },
                        { value: 'timer', label: 'Live timer' },
                        {
                            value: 'approvals',
                            label: 'Approvals',
                            count: waitingCount,
                        },
                    ]}
                    value={tab}
                    onChange={setTab}
                    ariaLabel="Time tracking views"
                />

                {tab === 'timesheets' && (
                    <>
                        <div className="h-grid h-grid-3">
                            <StatCard
                                label="Submitted this week"
                                value={formatHours(submittedHours)}
                                icon={Clock3}
                                hint={`${rows.length} timesheets`}
                            />
                            <StatCard
                                label="Pending review"
                                value={rows.length}
                                icon={Inbox}
                                hint="awaiting a manager"
                            />
                            <StatCard
                                label="Avg hours / person"
                                value={formatHours(averageHours)}
                                icon={Users}
                                hint="submitted this week"
                            />
                        </div>

                        <section className="h-card h-mt">
                            <header className="h-chead">
                                <div>
                                    <h2>Submitted timesheets</h2>
                                    <p>
                                        Review hours before approving the week
                                    </p>
                                </div>
                            </header>

                            <DataTable
                                columns={sheetColumns}
                                rows={rows}
                                rowKey={(timesheet) => timesheet.id}
                                empty={
                                    <EmptyState
                                        icon={Inbox}
                                        title="No timesheets"
                                        description="Nothing matched this team or search."
                                    />
                                }
                            />
                        </section>

                        <p
                            className="h-mono h-muted"
                            style={{ marginTop: 10, fontSize: 11 }}
                        >
                            Showing {rows.length} timesheets
                        </p>
                    </>
                )}

                {tab === 'timer' && (
                    <div className="h-split">
                        <ChartCard
                            title="Live timer"
                            subtitle="Track hours against a project task"
                        >
                            <LiveTimerPanel
                                startSignal={startSignal}
                                project={mainProject}
                                task={mainTask}
                            />
                        </ChartCard>

                        <section className="h-card">
                            <header className="h-chead">
                                <div>
                                    <h2>Running timers</h2>
                                    <p>
                                        {RUNNING_BASE.length} people tracking
                                        now
                                    </p>
                                </div>
                            </header>

                            <div>
                                {RUNNING_BASE.map((base, index) => {
                                    const person =
                                        employees[index + 1] ?? employees[0];

                                    return (
                                        <div
                                            key={person.id}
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
                                                name={person.name}
                                                tone={person.tone}
                                                size="sm"
                                            />
                                            <span
                                                className="h-cell__text"
                                                style={{ flex: 1 }}
                                            >
                                                <b>{person.name}</b>
                                                <small>{person.team}</small>
                                            </span>
                                            <span className="h-dot h-dot--good" />
                                            <LiveClock base={base} />
                                        </div>
                                    );
                                })}
                            </div>
                        </section>
                    </div>
                )}

                {tab === 'approvals' && (
                    <>
                        <div className="h-grid h-grid-3">
                            <StatCard
                                label="Timesheets waiting"
                                value={waitingCount}
                                icon={Inbox}
                                hint="ready for review"
                            />
                            <StatCard
                                label="Hours to approve"
                                value={formatHours(waitingHours)}
                                icon={Clock3}
                                hint="across pending weeks"
                            />
                            <StatCard
                                label="Oldest week"
                                value={
                                    <span
                                        style={{
                                            fontFamily: 'var(--h-mono)',
                                            fontSize: 18,
                                        }}
                                    >
                                        {oldestWeek}
                                    </span>
                                }
                                icon={CalendarDays}
                                hint="submitted longest ago"
                            />
                        </div>

                        <section className="h-card h-mt">
                            <header className="h-chead">
                                <div>
                                    <h2>Pending approvals</h2>
                                    <p>
                                        Approve a single week or clear them all
                                    </p>
                                </div>
                                <div className="h-chead__actions">
                                    <div
                                        className="h-seg"
                                        role="group"
                                        aria-label="Filter approvals by team"
                                    >
                                        {['all', ...TEAMS].map((team) => (
                                            <button
                                                key={team}
                                                type="button"
                                                aria-pressed={
                                                    filters.team === team
                                                }
                                                onClick={() => selectTeam(team)}
                                            >
                                                {team === 'all'
                                                    ? 'All teams'
                                                    : team}
                                                <span
                                                    style={{
                                                        marginLeft: 5,
                                                        fontFamily:
                                                            'var(--h-mono)',
                                                        fontSize: 10,
                                                        opacity: 0.7,
                                                    }}
                                                >
                                                    {teamCount(team)}
                                                </span>
                                            </button>
                                        ))}
                                    </div>
                                    <button
                                        type="button"
                                        className="h-btn h-btn--primary h-btn--sm"
                                        onClick={approveAll}
                                        disabled={waitingCount === 0}
                                    >
                                        <CheckCheck />
                                        Approve all
                                    </button>
                                </div>
                            </header>

                            {waitingCount === 0 ? (
                                <EmptyState
                                    icon={CheckCheck}
                                    title="All caught up"
                                    description="No timesheets waiting for approval."
                                    action={
                                        <button
                                            type="button"
                                            className="h-btn"
                                            onClick={() => {
                                                setAllApproved(false);
                                                setApprovedIds([]);
                                                filters.setFilters({
                                                    team: 'all',
                                                });
                                            }}
                                        >
                                            Show all teams
                                        </button>
                                    }
                                />
                            ) : (
                                <DataTable
                                    columns={approvalColumns}
                                    rows={pendingRows}
                                    rowKey={(timesheet) => timesheet.id}
                                />
                            )}
                        </section>
                    </>
                )}

                <Modal
                    open={modalOpen}
                    onClose={() => setModalOpen(false)}
                    title="Start a timer"
                    description="Track time against a project and task."
                    footer={
                        <>
                            <button
                                type="button"
                                className="h-btn h-btn--ghost"
                                onClick={() => setModalOpen(false)}
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                onClick={startMainTimer}
                            >
                                <Play />
                                Start timer
                            </button>
                        </>
                    }
                >
                    <label className="h-field">
                        <span className="h-label">Project</span>
                        <select
                            className="h-select"
                            value={draftProject}
                            onChange={(event) =>
                                setDraftProject(event.target.value)
                            }
                        >
                            {projects.map((project) => (
                                <option key={project.id} value={project.name}>
                                    {project.name}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="h-field">
                        <span className="h-label">Task</span>
                        <input
                            className="h-input"
                            value={draftTask}
                            placeholder="Component specs"
                            onChange={(event) =>
                                setDraftTask(event.target.value)
                            }
                        />
                    </label>

                    <label className="h-check">
                        <input
                            type="checkbox"
                            checked={billable}
                            onChange={(event) =>
                                setBillable(event.target.checked)
                            }
                        />
                        Billable time
                    </label>
                </Modal>
            </PageTransition>
        </>
    );
}

function LiveTimerPanel({
    startSignal,
    project,
    task,
}: {
    startSignal: number;
    project: string;
    task: string;
}) {
    const [seconds, setSeconds] = useState(6 * 3600 + 12 * 60);
    const [running, setRunning] = useState(true);
    const firstSignal = useRef(true);

    useEffect(() => {
        if (firstSignal.current) {
            firstSignal.current = false;

            return;
        }

        setSeconds(0);
        setRunning(true);
    }, [startSignal]);

    useEffect(() => {
        if (!running) {
            return;
        }

        const timer = window.setInterval(() => {
            setSeconds((value) => value + 1);
        }, 1000);

        return () => window.clearInterval(timer);
    }, [running]);

    const stop = () => {
        const logged = formatClock(seconds);
        const previous = seconds;

        setSeconds(0);
        setRunning(false);
        undoToast(`Timer stopped · ${logged} logged`, () => {
            setSeconds(previous);
        });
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
        <div className="h-timer">
            <div
                className="h-timer__row"
                style={{ justifyContent: 'space-between' }}
            >
                <span className="h-timer__clock">{formatClock(seconds)}</span>
                <div className="h-timer__row">
                    <button
                        type="button"
                        className="h-btn h-btn--primary"
                        onClick={() => setRunning(!running)}
                    >
                        {running ? <Pause /> : <Play />}
                        {running ? 'Pause' : 'Start'}
                    </button>
                    <button type="button" className="h-btn" onClick={stop}>
                        <Square />
                        Stop
                    </button>
                    <button
                        type="button"
                        className="h-btn h-btn--ghost"
                        onClick={switchTimer}
                    >
                        Switch
                    </button>
                </div>
            </div>

            <div className="h-timer__meta">
                <b>{project}</b>
                <small>{task}</small>
            </div>

            <div
                className="h-timer__progress"
                style={{ background: 'var(--h-track)' }}
                role="progressbar"
                aria-label="Timer progress against a 6 hour day"
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={Math.round(progress)}
            >
                <i
                    style={{
                        transform: `scaleX(${progress / 100})`,
                        background: 'var(--h-ink)',
                    }}
                />
            </div>

            <small className="h-muted">
                {hours}h {minutes}m today · 6h target
            </small>
        </div>
    );
}

function LiveClock({ base }: { base: number }) {
    const [tick, setTick] = useState(0);

    useEffect(() => {
        const timer = window.setInterval(() => {
            setTick((value) => value + 1);
        }, 1000);

        return () => window.clearInterval(timer);
    }, []);

    return (
        <span className="h-mono" style={{ fontSize: 11.5 }}>
            {formatClock(base + tick)}
        </span>
    );
}
