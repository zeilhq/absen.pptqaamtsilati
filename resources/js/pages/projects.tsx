import { Head } from '@inertiajs/react';
import {
    Banknote,
    CircleDollarSign,
    Download,
    Flame,
    FolderKanban,
    Plus,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { Avatar } from '@/components/horalo/avatar';
import { DataTable } from '@/components/horalo/data-table';
import type { Column } from '@/components/horalo/data-table';
import { EmptyState } from '@/components/horalo/empty-state';
import { Modal } from '@/components/horalo/modal';
import { PageHeader } from '@/components/horalo/page-header';
import { StatCard } from '@/components/horalo/stat-card';
import { Tabs, useTab } from '@/components/horalo/tabs';
import { undoToast } from '@/components/horalo/toast';
import { PageTransition } from '@/components/horalo/page-transition';
import { TEAMS, projects, teamTone } from '@/data/horalo-mock';
import { filterByQuery, useHoraloFilters } from '@/lib/horalo-filters';
import { formatNumber } from '@/lib/horalo-format';
import type { Project, TeamName } from '@/types';

const money = (value: number): string => `$${formatNumber(value)}`;

const burnOf = (project: Project): number => project.logged / project.budget;

const burnTone = (burn: number): 'good' | 'warn' | 'bad' =>
    burn < 0.6 ? 'good' : burn < 0.85 ? 'warn' : 'bad';

type ProjectForm = {
    name: string;
    client: string;
    team: TeamName;
    budget: string;
};

const blankForm: ProjectForm = {
    name: '',
    client: '',
    team: 'Design',
    budget: '',
};

export default function Projects() {
    const filters = useHoraloFilters();
    const [tab, setTab] = useTab('all', ['all', 'budgets', 'clients']);
    const [creating, setCreating] = useState(false);
    const [form, setForm] = useState<ProjectForm>(blankForm);
    const [detail, setDetail] = useState<Project | null>(null);
    const [completed, setCompleted] = useState<number[]>([]);

    const isDone = (project: Project): boolean =>
        project.status === 'completed' || completed.includes(project.id);

    const filtered = useMemo(
        () =>
            filterByQuery(
                projects.filter(
                    (project) =>
                        filters.team === 'all' || project.team === filters.team,
                ),
                filters.query,
                (project) =>
                    `${project.name} ${project.client} ${project.team}`,
            ),
        [filters.team, filters.query],
    );

    const active = filtered.filter((project) => !isDone(project));
    const totalBudget = active.reduce(
        (sum, project) => sum + project.budget,
        0,
    );
    const totalLogged = active.reduce(
        (sum, project) => sum + project.logged,
        0,
    );
    const avgBurn = totalBudget > 0 ? totalLogged / totalBudget : 0;
    const clientCount = new Set(active.map((project) => project.client)).size;

    const complete = (project: Project): void => {
        setCompleted((previous) =>
            previous.includes(project.id)
                ? previous
                : [...previous, project.id],
        );
        setDetail(null);
        undoToast(`${project.name} marked completed`, () =>
            setCompleted((previous) =>
                previous.filter((id) => id !== project.id),
            ),
        );
    };

    const createProject = (): void => {
        toast(`${form.name.trim()} created`);
        setCreating(false);
        setForm(blankForm);
    };

    const openClient = (client: string): void => {
        filters.setFilters({ query: client });
        setTab('all');
    };

    const budgetTones = active.map((project) => burnOf(project));
    const past80 = budgetTones.filter((burn) => burn >= 0.8).length;
    const overBudget = budgetTones.filter((burn) => burn > 1).length;

    const budgetColumns: Column<Project>[] = [
        {
            key: 'project',
            header: 'Project',
            render: (project) => (
                <div className="h-cell__text">
                    <b>{project.name}</b>
                    <small>{project.client}</small>
                </div>
            ),
        },
        {
            key: 'budget',
            header: 'Budget',
            align: 'right',
            render: (project) => (
                <span className="h-mono">{money(project.budget)}</span>
            ),
        },
        {
            key: 'logged',
            header: 'Logged',
            align: 'right',
            render: (project) => (
                <span className="h-mono">{money(project.logged)}</span>
            ),
        },
        {
            key: 'remaining',
            header: 'Remaining',
            align: 'right',
            render: (project) => (
                <span className="h-mono">
                    {money(Math.max(project.budget - project.logged, 0))}
                </span>
            ),
        },
        {
            key: 'burn',
            header: 'Burn',
            render: (project) => {
                const burn = burnOf(project);

                return (
                    <div
                        className="h-bar"
                        style={{
                            gridTemplateColumns: 'minmax(90px, 140px) auto',
                        }}
                    >
                        <div className="h-bar__track">
                            <i
                                className={`h-bar__fill h-bar__fill--${burnTone(burn)}`}
                                style={{
                                    transform: `scaleX(${Math.min(burn, 1)})`,
                                }}
                            />
                        </div>
                        <span className="h-bar__value">
                            {Math.round(burn * 100)}%
                        </span>
                    </div>
                );
            },
        },
        {
            key: 'runsOut',
            header: 'Runs out at this pace',
            render: (project) => (
                <span className="h-muted" style={{ fontSize: 11.5 }}>
                    {project.runsOut}
                </span>
            ),
        },
        {
            key: 'actions',
            header: 'Actions',
            align: 'right',
            render: (project) => (
                <button
                    type="button"
                    className="h-btn h-btn--sm h-btn--ghost"
                    onClick={() => complete(project)}
                >
                    Mark completed
                </button>
            ),
        },
    ];

    const clients = Array.from(
        new Set(active.map((project) => project.client)),
    ).map((client) => {
        const rows = active.filter((project) => project.client === client);
        const budget = rows.reduce((sum, row) => sum + row.budget, 0);
        const logged = rows.reduce((sum, row) => sum + row.logged, 0);

        return { client, rows, budget, logged };
    });

    return (
        <>
            <Head title="Projects" />

            <PageTransition>
                <PageHeader
                    title="Projects"
                    subtitle={`${active.length} active projects · ${clientCount} clients`}
                    actions={
                        <>
                            <button
                                type="button"
                                className="h-btn"
                                onClick={() =>
                                    toast('Projects exported as CSV')
                                }
                            >
                                <Download />
                                Export
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                onClick={() => setCreating(true)}
                            >
                                <Plus />
                                New project
                            </button>
                        </>
                    }
                />

                <Tabs
                    ariaLabel="Project views"
                    value={tab}
                    onChange={setTab}
                    items={[
                        {
                            value: 'all',
                            label: 'All projects',
                            count: active.length,
                        },
                        { value: 'budgets', label: 'Budgets' },
                        {
                            value: 'clients',
                            label: 'Clients',
                            count: clients.length,
                        },
                    ]}
                />

                {tab === 'all' && (
                    <>
                        <div className="h-grid h-grid-4">
                            <StatCard
                                label="Active projects"
                                value={active.length}
                                icon={FolderKanban}
                                hint={`${filtered.length - active.length} completed`}
                            />
                            <StatCard
                                label="Total budget"
                                value={money(totalBudget)}
                                icon={Banknote}
                                hint="Approved across active work"
                            />
                            <StatCard
                                label="Logged"
                                value={money(totalLogged)}
                                icon={CircleDollarSign}
                                hint="Billed time to date"
                            />
                            <StatCard
                                label="Avg burn"
                                value={`${Math.round(avgBurn * 100)}%`}
                                icon={Flame}
                                hint="Logged against budget"
                            />
                        </div>

                        {filtered.length === 0 ? (
                            <section className="h-card h-mt">
                                <EmptyState
                                    title="No projects match"
                                    description="Try another team or clear the search."
                                />
                            </section>
                        ) : (
                            <div className="h-grid h-grid-3 h-mt">
                                {filtered.map((project) => {
                                    const burn = burnOf(project);

                                    return (
                                        <button
                                            key={project.id}
                                            type="button"
                                            className="h-card h-animate"
                                            onClick={() => setDetail(project)}
                                            style={{
                                                display: 'flex',
                                                flexDirection: 'column',
                                                gap: 10,
                                                textAlign: 'left',
                                                cursor: 'pointer',
                                            }}
                                        >
                                            <span
                                                style={{
                                                    display: 'flex',
                                                    alignItems: 'flex-start',
                                                    justifyContent:
                                                        'space-between',
                                                    gap: 10,
                                                }}
                                            >
                                                <span style={{ minWidth: 0 }}>
                                                    <b
                                                        style={{
                                                            display: 'block',
                                                            fontFamily:
                                                                'var(--h-font-heading)',
                                                            fontSize: 15,
                                                            fontWeight: 700,
                                                            letterSpacing:
                                                                '-0.01em',
                                                        }}
                                                    >
                                                        {project.name}
                                                    </b>
                                                    <small
                                                        className="h-muted"
                                                        style={{
                                                            fontSize: 11.5,
                                                        }}
                                                    >
                                                        {project.client}
                                                    </small>
                                                </span>
                                                <span
                                                    className={`h-pill h-pill--${isDone(project) ? 'muted' : 'good'}`}
                                                >
                                                    {isDone(project)
                                                        ? 'Completed'
                                                        : 'Active'}
                                                </span>
                                            </span>

                                            <span
                                                style={{
                                                    display: 'flex',
                                                    gap: 6,
                                                    flexWrap: 'wrap',
                                                }}
                                            >
                                                <span className="h-pill h-pill--muted">
                                                    {project.team}
                                                </span>
                                                <span className="h-pill h-pill--muted">
                                                    Runs out {project.runsOut}
                                                </span>
                                            </span>

                                            <span
                                                style={{
                                                    display: 'flex',
                                                    justifyContent:
                                                        'space-between',
                                                    gap: 8,
                                                    fontSize: 11.5,
                                                }}
                                            >
                                                <span className="h-muted">
                                                    Budget{' '}
                                                    <b
                                                        className="h-ink h-mono"
                                                        style={{
                                                            fontWeight: 600,
                                                        }}
                                                    >
                                                        {money(project.budget)}
                                                    </b>
                                                </span>
                                                <span className="h-muted">
                                                    Logged{' '}
                                                    <b
                                                        className="h-ink h-mono"
                                                        style={{
                                                            fontWeight: 600,
                                                        }}
                                                    >
                                                        {money(project.logged)}
                                                    </b>
                                                </span>
                                            </span>

                                            <span
                                                className="h-bar"
                                                style={{
                                                    gridTemplateColumns:
                                                        'minmax(0, 1fr) auto',
                                                }}
                                            >
                                                <span className="h-bar__track">
                                                    <i
                                                        className={`h-bar__fill h-bar__fill--${burnTone(burn)}`}
                                                        style={{
                                                            transform: `scaleX(${Math.min(burn, 1)})`,
                                                        }}
                                                    />
                                                </span>
                                                <span className="h-bar__value">
                                                    {Math.round(burn * 100)}%
                                                </span>
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </>
                )}

                {tab === 'budgets' && (
                    <>
                        <div className="h-grid h-grid-4">
                            <StatCard
                                label="Budgeted"
                                value={money(totalBudget)}
                                icon={Banknote}
                            />
                            <StatCard
                                label="Logged"
                                value={money(totalLogged)}
                                icon={CircleDollarSign}
                            />
                            <StatCard
                                label="Past 80%"
                                value={past80}
                                icon={Flame}
                                hint="Projects close to the limit"
                            />
                            <StatCard
                                label="Over budget"
                                value={overBudget}
                                icon={Flame}
                                hint="Logged above approved budget"
                            />
                        </div>

                        <section className="h-card h-mt">
                            <div className="h-chead">
                                <div>
                                    <h2>Budget health</h2>
                                    <p>
                                        Active projects, ordered as in the
                                        portfolio
                                    </p>
                                </div>
                            </div>

                            <DataTable
                                columns={budgetColumns}
                                rows={active}
                                rowKey={(project) => project.id}
                                empty={
                                    <EmptyState
                                        title="No open budgets"
                                        description="Every project in this view is completed."
                                    />
                                }
                            />

                            <p
                                className="h-muted"
                                style={{ fontSize: 11.5, marginTop: 22 }}
                            >
                                Burn tracks logged spend against the approved
                                budget. Rows disappear when marked completed and
                                can be restored from the toast.
                            </p>
                        </section>
                    </>
                )}

                {tab === 'clients' && (
                    <>
                        {clients.length === 0 ? (
                            <section className="h-card">
                                <EmptyState
                                    title="No clients match"
                                    description="Try another team or clear the search."
                                />
                            </section>
                        ) : (
                            <div className="h-grid h-grid-3">
                                {clients.map(
                                    ({ client, rows, budget, logged }) => {
                                        const teams = Array.from(
                                            new Set(
                                                rows.map((row) => row.team),
                                            ),
                                        );
                                        const burn =
                                            budget > 0 ? logged / budget : 0;

                                        return (
                                            <article
                                                key={client}
                                                className="h-card"
                                            >
                                                <div
                                                    style={{
                                                        display: 'flex',
                                                        alignItems:
                                                            'flex-start',
                                                        justifyContent:
                                                            'space-between',
                                                        gap: 10,
                                                    }}
                                                >
                                                    <div>
                                                        <b
                                                            style={{
                                                                fontFamily:
                                                                    'var(--h-font-heading)',
                                                                fontSize: 16,
                                                                fontWeight: 700,
                                                            }}
                                                        >
                                                            {client}
                                                        </b>
                                                        <small
                                                            className="h-muted"
                                                            style={{
                                                                display:
                                                                    'block',
                                                                fontSize: 11,
                                                            }}
                                                        >
                                                            {teams.length} teams
                                                            engaged
                                                        </small>
                                                    </div>
                                                    <span className="h-pill h-pill--muted">
                                                        {rows.length} projects
                                                    </span>
                                                </div>

                                                <div
                                                    style={{
                                                        display: 'flex',
                                                        alignItems: 'center',
                                                        gap: 5,
                                                        marginTop: 12,
                                                    }}
                                                >
                                                    {teams.map((team) => (
                                                        <Avatar
                                                            key={team}
                                                            name={team}
                                                            tone={
                                                                teamTone[team]
                                                            }
                                                            size="sm"
                                                        />
                                                    ))}
                                                    <span
                                                        className="h-mono h-muted"
                                                        style={{
                                                            marginLeft: 'auto',
                                                            fontSize: 11.5,
                                                        }}
                                                    >
                                                        {money(budget)}
                                                    </span>
                                                </div>

                                                <div
                                                    className="h-bar"
                                                    style={{
                                                        gridTemplateColumns:
                                                            'minmax(0, 1fr) auto',
                                                        marginTop: 12,
                                                    }}
                                                >
                                                    <div className="h-bar__track">
                                                        <i
                                                            className={`h-bar__fill h-bar__fill--${burnTone(burn)}`}
                                                            style={{
                                                                transform: `scaleX(${Math.min(burn, 1)})`,
                                                            }}
                                                        />
                                                    </div>
                                                    <span className="h-bar__value">
                                                        {Math.round(burn * 100)}
                                                        %
                                                    </span>
                                                </div>

                                                <div
                                                    style={{
                                                        display: 'flex',
                                                        alignItems: 'center',
                                                        justifyContent:
                                                            'space-between',
                                                        gap: 8,
                                                        marginTop: 10,
                                                    }}
                                                >
                                                    <span
                                                        className="h-muted"
                                                        style={{ fontSize: 11 }}
                                                    >
                                                        Logged {money(logged)}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        className="h-btn h-btn--sm"
                                                        onClick={() =>
                                                            openClient(client)
                                                        }
                                                    >
                                                        View projects
                                                    </button>
                                                </div>
                                            </article>
                                        );
                                    },
                                )}
                            </div>
                        )}
                    </>
                )}

                <Modal
                    open={creating}
                    onClose={() => setCreating(false)}
                    title="New project"
                    description="Create a project and start tracking its budget."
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
                                disabled={
                                    !form.name.trim() || !form.client.trim()
                                }
                                onClick={createProject}
                            >
                                Create project
                            </button>
                        </>
                    }
                >
                    <label className="h-field">
                        <span className="h-label">Name</span>
                        <input
                            className="h-input"
                            value={form.name}
                            onChange={(event) =>
                                setForm({ ...form, name: event.target.value })
                            }
                            placeholder="Website relaunch"
                        />
                    </label>

                    <label className="h-field">
                        <span className="h-label">Client</span>
                        <input
                            className="h-input"
                            value={form.client}
                            onChange={(event) =>
                                setForm({ ...form, client: event.target.value })
                            }
                            placeholder="Northwind"
                        />
                    </label>

                    <label className="h-field">
                        <span className="h-label">Team</span>
                        <select
                            className="h-select"
                            value={form.team}
                            onChange={(event) =>
                                setForm({
                                    ...form,
                                    team: event.target.value as TeamName,
                                })
                            }
                        >
                            {TEAMS.map((team) => (
                                <option key={team} value={team}>
                                    {team}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="h-field">
                        <span className="h-label">Budget</span>
                        <input
                            className="h-input"
                            type="number"
                            min={0}
                            step={1000}
                            value={form.budget}
                            onChange={(event) =>
                                setForm({ ...form, budget: event.target.value })
                            }
                            placeholder="48000"
                        />
                    </label>
                </Modal>

                {detail && (
                    <Modal
                        open
                        onClose={() => setDetail(null)}
                        title="Project details"
                        description={`${detail.name} · ${detail.client}`}
                        footer={
                            <>
                                <button
                                    type="button"
                                    className="h-btn h-btn--ghost"
                                    onClick={() => setDetail(null)}
                                >
                                    Close
                                </button>
                                {!isDone(detail) && (
                                    <button
                                        type="button"
                                        className="h-btn h-btn--primary"
                                        onClick={() => complete(detail)}
                                    >
                                        Mark completed
                                    </button>
                                )}
                            </>
                        }
                    >
                        <div className="h-kv">
                            <span>Status</span>
                            <b
                                className={`h-pill h-pill--${isDone(detail) ? 'muted' : 'good'}`}
                            >
                                {isDone(detail) ? 'Completed' : 'Active'}
                            </b>
                        </div>
                        <div className="h-kv">
                            <span>Team</span>
                            <b>{detail.team}</b>
                        </div>
                        <div className="h-kv">
                            <span>Budget</span>
                            <b>{money(detail.budget)}</b>
                        </div>
                        <div className="h-kv">
                            <span>Logged</span>
                            <b>{money(detail.logged)}</b>
                        </div>
                        <div className="h-kv">
                            <span>Remaining</span>
                            <b>
                                {money(
                                    Math.max(detail.budget - detail.logged, 0),
                                )}
                            </b>
                        </div>
                        <div className="h-kv">
                            <span>Runs out at this pace</span>
                            <b>{detail.runsOut}</b>
                        </div>

                        <div
                            className="h-bar"
                            style={{
                                gridTemplateColumns: 'minmax(0, 1fr) auto',
                                marginTop: 4,
                            }}
                        >
                            <div className="h-bar__track">
                                <i
                                    className={`h-bar__fill h-bar__fill--${burnTone(burnOf(detail))}`}
                                    style={{
                                        transform: `scaleX(${Math.min(burnOf(detail), 1)})`,
                                    }}
                                />
                            </div>
                            <span className="h-bar__value">
                                {Math.round(burnOf(detail) * 100)}% burn
                            </span>
                        </div>
                    </Modal>
                )}
            </PageTransition>
        </>
    );
}
