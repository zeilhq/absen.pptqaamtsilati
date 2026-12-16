import { Head } from '@inertiajs/react';
import {
    AlertTriangle,
    Clock,
    Eye,
    Filter,
    ListChecks,
    Plus,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { Avatar } from '@/components/horalo/avatar';
import { EmptyState } from '@/components/horalo/empty-state';
import { Modal } from '@/components/horalo/modal';
import { PageHeader } from '@/components/horalo/page-header';
import { StatCard } from '@/components/horalo/stat-card';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    addDaysIso,
    employeeByName,
    employees,
    projects,
    tasks as seedTasks,
    TODAY_ISO,
} from '@/data/horalo-mock';
import { filterByQuery, useHoraloFilters } from '@/lib/horalo-filters';
import { formatDateShort, formatHours } from '@/lib/horalo-format';
import type { Task, TeamName } from '@/types';

type TaskStatus = Task['status'];
type TaskPriority = Task['priority'];

const COLUMNS: { key: TaskStatus; label: string; tone: string }[] = [
    { key: 'todo', label: 'Todo', tone: 'var(--h-muted)' },
    { key: 'in-progress', label: 'In progress', tone: 'var(--h-info)' },
    { key: 'review', label: 'Review', tone: 'var(--h-warn)' },
    { key: 'done', label: 'Done', tone: 'var(--h-good)' },
];

const STATUS_LABEL: Record<TaskStatus, string> = {
    todo: 'Todo',
    'in-progress': 'In progress',
    review: 'Review',
    done: 'Done',
};

const PRIORITY_LABEL: Record<TaskPriority, string> = {
    low: 'Low',
    medium: 'Medium',
    high: 'High',
};

const PRIORITY_TONE: Record<TaskPriority, string> = {
    low: 'muted',
    medium: 'warn',
    high: 'bad',
};

type TaskForm = {
    title: string;
    project: string;
    assignee: string;
    priority: TaskPriority;
    due: string;
};

const blankForm = (): TaskForm => ({
    title: '',
    project: projects[0]?.name ?? 'Internal',
    assignee: employees[0]?.name ?? 'Tomás Vidal',
    priority: 'medium',
    due: addDaysIso(TODAY_ISO, 7),
});

export default function Tasks() {
    const filters = useHoraloFilters();
    const [items, setItems] = useState<Task[]>(seedTasks);
    const [creating, setCreating] = useState(false);
    const [form, setForm] = useState<TaskForm>(blankForm);
    const [selected, setSelected] = useState<number | null>(null);

    const visible = useMemo(
        () =>
            filterByQuery(
                items.filter(
                    (task) =>
                        filters.team === 'all' || task.team === filters.team,
                ),
                filters.query,
                (task) => `${task.title} ${task.project} ${task.assignee}`,
            ),
        [items, filters.team, filters.query],
    );

    const open = visible.filter((task) => task.status !== 'done');
    const done = visible.length - open.length;
    const inReview = visible.filter((task) => task.status === 'review').length;
    const highPriority = open.filter((task) => task.priority === 'high').length;
    const plannedHours = open.reduce((sum, task) => sum + task.hours, 0);

    const selectedTask = items.find((task) => task.id === selected) ?? null;

    const moveTask = (task: Task, status: TaskStatus): void => {
        setItems((previous) =>
            previous.map((item) =>
                item.id === task.id ? { ...item, status } : item,
            ),
        );
        toast(`${task.title} moved to ${STATUS_LABEL[status]}`);
    };

    const createTask = (): void => {
        const assignee = form.assignee;
        const task: Task = {
            id: Math.max(0, ...items.map((item) => item.id)) + 1,
            title: form.title.trim(),
            project: form.project,
            assignee,
            team: employeeByName(assignee)?.team ?? ('Operations' as TeamName),
            status: 'todo',
            priority: form.priority,
            due: form.due,
            hours: 2,
        };

        setItems((previous) => [...previous, task]);
        toast(`${task.title} added to Todo`);
        setCreating(false);
        setForm(blankForm());
    };

    return (
        <>
            <Head title="Tasks" />

            <PageTransition>
                <PageHeader
                    title="Tasks"
                    subtitle={`${open.length} open · ${done} done`}
                    actions={
                        <>
                            <button
                                type="button"
                                className="h-btn"
                                onClick={() =>
                                    toast(
                                        'Use the workspace filters to narrow tasks',
                                    )
                                }
                            >
                                <Filter />
                                Filter
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                onClick={() => setCreating(true)}
                            >
                                <Plus />
                                New task
                            </button>
                        </>
                    }
                />

                <div className="h-grid h-grid-4">
                    <StatCard
                        label="Open tasks"
                        value={open.length}
                        icon={ListChecks}
                        hint={`${visible.length} in this view`}
                    />
                    <StatCard
                        label="In review"
                        value={inReview}
                        icon={Eye}
                        hint="Waiting for sign-off"
                    />
                    <StatCard
                        label="High priority"
                        value={highPriority}
                        icon={AlertTriangle}
                        hint="Open and urgent"
                    />
                    <StatCard
                        label="Hours planned"
                        value={formatHours(plannedHours)}
                        icon={Clock}
                        hint="Across open tasks"
                    />
                </div>

                <div className="h-scroll-x" style={{ marginTop: 16 }}>
                    <div
                        style={{
                            display: 'grid',
                            gridTemplateColumns:
                                'repeat(4, minmax(230px, 1fr))',
                            gap: 12,
                            minWidth: 960,
                        }}
                    >
                        {COLUMNS.map((column) => {
                            const columnTasks = visible.filter(
                                (task) => task.status === column.key,
                            );

                            return (
                                <section
                                    key={column.key}
                                    style={{
                                        display: 'flex',
                                        flexDirection: 'column',
                                        gap: 10,
                                        padding: 12,
                                        border: '1px solid var(--h-line)',
                                        borderRadius: 'var(--h-radius)',
                                        background: 'var(--h-well)',
                                    }}
                                >
                                    <header
                                        style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'space-between',
                                            gap: 8,
                                        }}
                                    >
                                        <span
                                            style={{
                                                display: 'inline-flex',
                                                alignItems: 'center',
                                                gap: 7,
                                                fontSize: 12.5,
                                                fontWeight: 600,
                                            }}
                                        >
                                            <i
                                                className="h-dot"
                                                style={{
                                                    background: column.tone,
                                                }}
                                            />
                                            {column.label}
                                        </span>
                                        <span className="h-pill h-pill--muted">
                                            {columnTasks.length}
                                        </span>
                                    </header>

                                    {columnTasks.length === 0 ? (
                                        <EmptyState title="Nothing here" />
                                    ) : (
                                        columnTasks.map((task) => {
                                            const overdue =
                                                task.status !== 'done' &&
                                                task.due < TODAY_ISO;

                                            return (
                                                <button
                                                    key={task.id}
                                                    type="button"
                                                    className="h-card"
                                                    onClick={() =>
                                                        setSelected(task.id)
                                                    }
                                                    style={{
                                                        display: 'flex',
                                                        flexDirection: 'column',
                                                        gap: 8,
                                                        padding: '12px 14px',
                                                        textAlign: 'left',
                                                        cursor: 'pointer',
                                                    }}
                                                >
                                                    <span
                                                        style={{
                                                            display: 'flex',
                                                            alignItems:
                                                                'flex-start',
                                                            justifyContent:
                                                                'space-between',
                                                            gap: 8,
                                                        }}
                                                    >
                                                        <b
                                                            style={{
                                                                fontSize: 12.5,
                                                                lineHeight: 1.35,
                                                            }}
                                                        >
                                                            {task.title}
                                                        </b>
                                                        <span
                                                            className={`h-pill h-pill--${PRIORITY_TONE[task.priority]}`}
                                                        >
                                                            {
                                                                PRIORITY_LABEL[
                                                                    task
                                                                        .priority
                                                                ]
                                                            }
                                                        </span>
                                                    </span>

                                                    <small
                                                        className="h-muted"
                                                        style={{ fontSize: 11 }}
                                                    >
                                                        {task.project}
                                                    </small>

                                                    <span
                                                        style={{
                                                            display: 'flex',
                                                            alignItems:
                                                                'center',
                                                            justifyContent:
                                                                'space-between',
                                                            gap: 8,
                                                            marginTop: 2,
                                                        }}
                                                    >
                                                        <span className="h-cell">
                                                            <Avatar
                                                                name={
                                                                    task.assignee
                                                                }
                                                                size="sm"
                                                                tone={
                                                                    employeeByName(
                                                                        task.assignee,
                                                                    )?.tone ??
                                                                    'slate'
                                                                }
                                                            />
                                                            <small
                                                                style={{
                                                                    fontSize: 10.5,
                                                                }}
                                                            >
                                                                {task.assignee}
                                                            </small>
                                                        </span>
                                                        <span
                                                            className="h-mono"
                                                            style={{
                                                                fontSize: 10,
                                                                color: overdue
                                                                    ? 'var(--h-bad)'
                                                                    : 'var(--h-muted)',
                                                            }}
                                                        >
                                                            {formatDateShort(
                                                                task.due,
                                                            )}{' '}
                                                            ·{' '}
                                                            {formatHours(
                                                                task.hours,
                                                            )}
                                                        </span>
                                                    </span>
                                                </button>
                                            );
                                        })
                                    )}
                                </section>
                            );
                        })}
                    </div>
                </div>

                <Modal
                    open={creating}
                    onClose={() => setCreating(false)}
                    title="New task"
                    description="Add a task to the board."
                    footer={
                        <>
                            <button
                                type="button"
                                className="h-btn h-btn--ghost"
                                onClick={() => setCreating(false)}
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                disabled={!form.title.trim() || !form.due}
                                onClick={createTask}
                            >
                                Create task
                            </button>
                        </>
                    }
                >
                    <label className="h-field">
                        <span className="h-label">Title</span>
                        <input
                            className="h-input"
                            value={form.title}
                            onChange={(event) =>
                                setForm({ ...form, title: event.target.value })
                            }
                            placeholder="Finalise onboarding flow"
                        />
                    </label>

                    <label className="h-field">
                        <span className="h-label">Project</span>
                        <select
                            className="h-select"
                            value={form.project}
                            onChange={(event) =>
                                setForm({
                                    ...form,
                                    project: event.target.value,
                                })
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
                        <span className="h-label">Assignee</span>
                        <select
                            className="h-select"
                            value={form.assignee}
                            onChange={(event) =>
                                setForm({
                                    ...form,
                                    assignee: event.target.value,
                                })
                            }
                        >
                            {employees.map((employee) => (
                                <option key={employee.id} value={employee.name}>
                                    {employee.name}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="h-field">
                        <span className="h-label">Priority</span>
                        <select
                            className="h-select"
                            value={form.priority}
                            onChange={(event) =>
                                setForm({
                                    ...form,
                                    priority: event.target
                                        .value as TaskPriority,
                                })
                            }
                        >
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </label>

                    <label className="h-field">
                        <span className="h-label">Due date</span>
                        <input
                            className="h-input"
                            type="date"
                            value={form.due}
                            onChange={(event) =>
                                setForm({ ...form, due: event.target.value })
                            }
                        />
                    </label>
                </Modal>

                {selectedTask && (
                    <Modal
                        open
                        onClose={() => setSelected(null)}
                        title={selectedTask.title}
                        description={`${selectedTask.project} · ${selectedTask.team}`}
                        footer={
                            <button
                                type="button"
                                className="h-btn h-btn--ghost"
                                onClick={() => setSelected(null)}
                            >
                                Close
                            </button>
                        }
                    >
                        <div className="h-kv">
                            <span>Status</span>
                            <b
                                className={`h-pill h-pill--${selectedTask.status === 'done' ? 'good' : 'info'}`}
                            >
                                {STATUS_LABEL[selectedTask.status]}
                            </b>
                        </div>
                        <div className="h-kv">
                            <span>Priority</span>
                            <b
                                className={`h-pill h-pill--${PRIORITY_TONE[selectedTask.priority]}`}
                            >
                                {PRIORITY_LABEL[selectedTask.priority]}
                            </b>
                        </div>
                        <div className="h-kv">
                            <span>Assignee</span>
                            <b
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: 7,
                                }}
                            >
                                <Avatar
                                    name={selectedTask.assignee}
                                    size="sm"
                                    tone={
                                        employeeByName(selectedTask.assignee)
                                            ?.tone ?? 'slate'
                                    }
                                />
                                {selectedTask.assignee}
                            </b>
                        </div>
                        <div className="h-kv">
                            <span>Due date</span>
                            <b>{formatDateShort(selectedTask.due)}</b>
                        </div>
                        <div className="h-kv">
                            <span>Planned hours</span>
                            <b>{formatHours(selectedTask.hours)}</b>
                        </div>

                        <label className="h-field">
                            <span className="h-label">Move to</span>
                            <select
                                className="h-select"
                                value={selectedTask.status}
                                onChange={(event) =>
                                    moveTask(
                                        selectedTask,
                                        event.target.value as TaskStatus,
                                    )
                                }
                            >
                                {COLUMNS.map((column) => (
                                    <option key={column.key} value={column.key}>
                                        {column.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </Modal>
                )}
            </PageTransition>
        </>
    );
}
