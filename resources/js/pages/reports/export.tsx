import { Head, Link } from '@inertiajs/react';
import { Download, FileSpreadsheet, Table2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { ChartCard } from '@/components/horalo/chart-card';
import { DataTable } from '@/components/horalo/data-table';
import type { Column } from '@/components/horalo/data-table';
import { EmptyState } from '@/components/horalo/empty-state';
import { PageHeader } from '@/components/horalo/page-header';
import { PageTransition } from '@/components/horalo/page-transition';
import { exportRows, TEAMS } from '@/data/horalo-mock';
import type { ExportDataset } from '@/data/horalo-mock';
import { useHoraloFilters } from '@/lib/horalo-filters';
import { formatNumber, formatRange } from '@/lib/horalo-format';

type ExportRow = Record<string, string | number>;

type PreviewRow = {
    id: number;
    data: ExportRow;
};

const DATASETS: { value: ExportDataset; label: string; columns: string[] }[] = [
    {
        value: 'time_entries',
        label: 'Time entries',
        columns: [
            'Date',
            'Employee',
            'Team',
            'Project',
            'Productive',
            'Idle',
            'Offline',
        ],
    },
    {
        value: 'attendance',
        label: 'Attendance',
        columns: ['Date', 'Employee', 'Team', 'Status'],
    },
    {
        value: 'leave',
        label: 'Leave',
        columns: [
            'Employee',
            'Team',
            'Kind',
            'First',
            'Last',
            'Days',
            'Status',
        ],
    },
    {
        value: 'tasks',
        label: 'Tasks',
        columns: [
            'Task',
            'Project',
            'Assignee',
            'Team',
            'Status',
            'Priority',
            'Due',
            'Hours',
        ],
    },
];

const SELECTED_DEFAULTS = Object.fromEntries(
    DATASETS.map((dataset) => [dataset.value, [...dataset.columns]]),
) as Record<ExportDataset, string[]>;

function csvCell(value: string | number): string {
    const text = String(value);

    return /[",\n\r]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

export default function ExportReport() {
    const filters = useHoraloFilters();
    const { from, to, team } = filters;

    const [dataset, setDataset] = useState<ExportDataset>('time_entries');
    const [selected, setSelected] =
        useState<Record<ExportDataset, string[]>>(SELECTED_DEFAULTS);

    const available = useMemo(
        () => DATASETS.find((item) => item.value === dataset)?.columns ?? [],
        [dataset],
    );
    const columns = selected[dataset];

    const rows = useMemo(
        () => exportRows(dataset, from, to, team),
        [dataset, from, to, team],
    );

    const previewRows = useMemo<PreviewRow[]>(
        () => rows.slice(0, 8).map((data, id) => ({ id, data })),
        [rows],
    );

    const previewColumns: Column<PreviewRow>[] = columns.map((column) => ({
        key: column,
        header: column,
        render: (row) => String(row.data[column] ?? ''),
    }));

    const allSelected = available.every((column) => columns.includes(column));

    const toggleColumn = (column: string) => {
        setSelected((previous) => {
            const current = previous[dataset];

            if (current.includes(column)) {
                if (current.length === 1) {
                    return previous;
                }

                return {
                    ...previous,
                    [dataset]: current.filter((item) => item !== column),
                };
            }

            return {
                ...previous,
                [dataset]: [...current, column],
            };
        });
    };

    const toggleAll = () => {
        setSelected((previous) => ({
            ...previous,
            [dataset]: allSelected ? available.slice(0, 1) : [...available],
        }));
    };

    const download = () => {
        if (rows.length === 0 || columns.length === 0) {
            return;
        }

        const lines = [
            columns.map(csvCell).join(','),
            ...rows.map((row) =>
                columns.map((column) => csvCell(row[column] ?? '')).join(','),
            ),
        ];
        const blob = new Blob([lines.join('\r\n')], {
            type: 'text/csv;charset=utf-8;',
        });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');

        anchor.href = url;
        anchor.download = `horalo-${dataset}-${from}-to-${to}.csv`;
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        URL.revokeObjectURL(url);
        toast(`CSV downloaded · ${formatNumber(rows.length)} rows`);
    };

    return (
        <>
            <Head title="Export report" />

            <PageTransition>
                <PageHeader
                    title="Reports"
                    subtitle="Export · build a CSV from the current range"
                />

                <nav className="h-tabs" aria-label="Report sections">
                    <Link
                        href="/reports/hours"
                        className="h-tab"
                        aria-selected={false}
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
                        className="h-tab is-active"
                        aria-selected={true}
                        aria-current="page"
                    >
                        Export
                    </Link>
                </nav>

                <section className="h-card">
                    <header className="h-chead">
                        <div>
                            <h2>Build your export</h2>
                            <p>
                                Every dataset uses the workspace range and team
                                filters.
                            </p>
                        </div>
                        <FileSpreadsheet size={16} />
                    </header>

                    <div className="h-grid h-grid-3">
                        <label className="h-field">
                            <span className="h-label">Dataset</span>
                            <select
                                className="h-select"
                                value={dataset}
                                onChange={(event) =>
                                    setDataset(
                                        event.target.value as ExportDataset,
                                    )
                                }
                            >
                                {DATASETS.map((item) => (
                                    <option key={item.value} value={item.value}>
                                        {item.label}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="h-field">
                            <span className="h-label">Team</span>
                            <select
                                className="h-select"
                                value={team}
                                onChange={(event) =>
                                    filters.setFilters({
                                        team: event.target.value,
                                    })
                                }
                            >
                                <option value="all">All teams</option>
                                {TEAMS.map((item) => (
                                    <option key={item} value={item}>
                                        {item}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <div className="h-field">
                            <span className="h-label">Range</span>
                            <span className="h-pill h-pill--muted self-start">
                                {formatRange(from, to)}
                            </span>
                            <span className="h-help">
                                Change the range in the top bar.
                            </span>
                        </div>
                    </div>

                    <div className="h-divider" />

                    <header className="h-chead">
                        <div>
                            <h2>Columns</h2>
                            <p>Only checked columns are written to the file.</p>
                        </div>
                        <label className="h-check">
                            <input
                                type="checkbox"
                                checked={allSelected}
                                onChange={toggleAll}
                            />
                            Select all
                        </label>
                    </header>

                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        {available.map((column) => (
                            <label key={column} className="h-check">
                                <input
                                    type="checkbox"
                                    checked={columns.includes(column)}
                                    onChange={() => toggleColumn(column)}
                                />
                                {column}
                            </label>
                        ))}
                    </div>

                    <p className="h-help">
                        At least one column is required. Numeric values stay
                        unformatted in the CSV.
                    </p>
                </section>

                <div style={{ marginTop: 16 }}>
                    <ChartCard
                        title="Preview"
                        subtitle={`Preview · first ${previewRows.length} of ${formatNumber(
                            rows.length,
                        )} rows`}
                        actions={
                            <span className="h-pill h-pill--muted">
                                {columns.length} columns
                            </span>
                        }
                    >
                        {rows.length > 0 ? (
                            <DataTable
                                columns={previewColumns}
                                rows={previewRows}
                                rowKey={(row) => row.id}
                                compact
                            />
                        ) : (
                            <EmptyState
                                icon={Table2}
                                title="No rows in this range"
                                description="Try another dataset, team, or wider range."
                            />
                        )}
                    </ChartCard>
                </div>

                <footer className="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <span className="text-xs text-[var(--h-muted)]">
                        {formatNumber(rows.length)} rows · {columns.length} of{' '}
                        {available.length} columns ·{' '}
                        {team === 'all' ? 'all teams' : team}
                    </span>
                    <button
                        type="button"
                        className="h-btn h-btn--primary h-btn--lg"
                        disabled={rows.length === 0 || columns.length === 0}
                        onClick={download}
                    >
                        <Download /> Download CSV · {formatNumber(rows.length)}{' '}
                        rows
                    </button>
                </footer>
            </PageTransition>
        </>
    );
}
