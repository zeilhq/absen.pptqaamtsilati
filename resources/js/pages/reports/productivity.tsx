import { Head, Link } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    Clock3,
    Flame,
    Gauge,
    Info,
    Lightbulb,
    TimerOff,
    TrendingUp,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    Area,
    AreaChart,
    CartesianGrid,
    Cell,
    Pie,
    PieChart,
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
import { PageHeader } from '@/components/horalo/page-header';
import { Sparkline } from '@/components/horalo/sparkline';
import { StatCard } from '@/components/horalo/stat-card';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    byTeamFor,
    employeeRankingFor,
    heatmapFor,
    insightsFor,
    performersFor,
    previousBounds,
    teamRankingFor,
    TODAY,
    totalsFor,
    trendFor,
} from '@/data/horalo-mock';
import { formatDateShort, formatHours, formatRange } from '@/lib/horalo-format';
import { useHoraloFilters } from '@/lib/horalo-filters';
import { useChartAnimation } from '@/lib/motion-config';
import type {
    HeatCell,
    Insight,
    InsightTone,
    Performer,
    Totals,
    TrendPoint,
} from '@/types';

const WEEKDAY_LABELS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const HOUR_LABELS = [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19];

const TONE_STYLES: Record<InsightTone, { icon: typeof Info; color: string }> = {
    good: { icon: TrendingUp, color: 'var(--h-good)' },
    warn: { icon: AlertTriangle, color: 'var(--h-warn)' },
    bad: { icon: TimerOff, color: 'var(--h-bad)' },
    info: { icon: Lightbulb, color: 'var(--h-info)' },
};

function deltaPercent(current: number, previous: number): number {
    if (previous === 0) {
        return 0;
    }

    return Math.round(((current - previous) / previous) * 1000) / 10;
}

function TrendChart({
    data,
    compare,
    onToggleCompare,
}: {
    data: TrendPoint[];
    compare: boolean;
    onToggleCompare: () => void;
}) {
    const [visible, setVisible] = useState({ current: true, previous: true });
    const chartAnimated = useChartAnimation();

    return (
        <>
            <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
                <ul className="h-legend">
                    <li>
                        <button
                            type="button"
                            className="inline-flex items-center gap-2"
                            onClick={() =>
                                setVisible((previous) => ({
                                    ...previous,
                                    current: !previous.current,
                                }))
                            }
                            aria-pressed={visible.current}
                        >
                            <span
                                className="h-dot"
                                style={{
                                    background: 'var(--h-ink)',
                                    opacity: visible.current ? 1 : 0.35,
                                }}
                            />
                            <b>This period</b>
                        </button>
                    </li>
                    <li>
                        <button
                            type="button"
                            className="inline-flex items-center gap-2"
                            onClick={() =>
                                setVisible((previous) => ({
                                    ...previous,
                                    previous: !previous.previous,
                                }))
                            }
                            aria-pressed={visible.previous}
                        >
                            <span
                                className="h-dot"
                                style={{
                                    background: 'var(--h-info)',
                                    opacity: visible.previous ? 1 : 0.35,
                                }}
                            />
                            <b>Previous period</b>
                        </button>
                    </li>
                </ul>

                <label className="h-check">
                    <button
                        type="button"
                        role="switch"
                        aria-checked={compare}
                        className="h-switch"
                        onClick={onToggleCompare}
                    />
                    Compare
                </label>
            </div>

            <div style={{ height: 280 }}>
                <ResponsiveContainer width="100%" height="100%">
                    <AreaChart
                        data={data}
                        margin={{ top: 8, right: 8, bottom: 0, left: -18 }}
                    >
                        <defs>
                            <linearGradient
                                id="current-fill"
                                x1="0"
                                y1="0"
                                x2="0"
                                y2="1"
                            >
                                <stop
                                    offset="0%"
                                    stopColor="var(--h-ink)"
                                    stopOpacity={0.16}
                                />
                                <stop
                                    offset="100%"
                                    stopColor="var(--h-ink)"
                                    stopOpacity={0}
                                />
                            </linearGradient>
                        </defs>
                        <CartesianGrid
                            stroke="var(--h-line)"
                            vertical={false}
                        />
                        <XAxis
                            dataKey="date"
                            tickFormatter={(value: string) =>
                                formatDateShort(value)
                            }
                            tick={{
                                fill: 'var(--h-muted)',
                                fontSize: 10,
                            }}
                            axisLine={false}
                            tickLine={false}
                            minTickGap={24}
                        />
                        <YAxis
                            domain={[0, 100]}
                            tickFormatter={(value: number) => `${value}%`}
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
                            cursor={{ stroke: 'var(--h-line-2)' }}
                        />
                        {compare && visible.previous && (
                            <Area
                                type="monotone"
                                dataKey="previous"
                                name="Previous"
                                stroke="var(--h-info)"
                                strokeWidth={1.6}
                                strokeDasharray="5 5"
                                fill="none"
                                animationDuration={700}
                                isAnimationActive={chartAnimated}
                            />
                        )}
                        {visible.current && (
                            <Area
                                type="monotone"
                                dataKey="current"
                                name="This period"
                                stroke="var(--h-ink)"
                                strokeWidth={2.4}
                                fill="url(#current-fill)"
                                activeDot={{ r: 4 }}
                                animationDuration={700}
                                isAnimationActive={chartAnimated}
                            />
                        )}
                    </AreaChart>
                </ResponsiveContainer>
            </div>
        </>
    );
}

function Donut({ totals }: { totals: Totals }) {
    const chartAnimated = useChartAnimation();
    const total = Math.max(
        totals.productive + totals.idle + totals.offline,
        0.01,
    );
    const data = [
        {
            name: 'Productive',
            value: totals.productive,
            color: 'var(--h-ink)',
            share: (totals.productive / total) * 100,
        },
        {
            name: 'Idle',
            value: totals.idle,
            color: 'var(--h-accent-2-line)',
            share: (totals.idle / total) * 100,
        },
        {
            name: 'Offline',
            value: totals.offline,
            color: '#333333',
            share: (totals.offline / total) * 100,
        },
    ];

    return (
        <div className="h-donut">
            <div className="h-donut__box">
                <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                        <Pie
                            data={data}
                            dataKey="value"
                            nameKey="name"
                            innerRadius={54}
                            outerRadius={72}
                            paddingAngle={2}
                            stroke="none"
                            animationDuration={700}
                            isAnimationActive={chartAnimated}
                        >
                            {data.map((entry) => (
                                <Cell key={entry.name} fill={entry.color} />
                            ))}
                        </Pie>
                        <Tooltip content={<ChartTooltip />} cursor={false} />
                    </PieChart>
                </ResponsiveContainer>
                <div className="h-donut__center">
                    <b>{totals.score.toFixed(0)}%</b>
                    <small>Productive</small>
                </div>
            </div>

            <ul className="h-legend--stack">
                {data.map((entry) => (
                    <li key={entry.name}>
                        <span
                            className="h-dot"
                            style={{ background: entry.color }}
                        />
                        <span>
                            <b>{entry.share.toFixed(1)}%</b>
                            <small>{entry.name}</small>
                        </span>
                        <em>{formatHours(entry.value)}</em>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function Heatmap({ cells }: { cells: HeatCell[] }) {
    const valueAt = (day: number, hour: number) =>
        cells.find((cell) => cell.day === day && cell.hour === hour)?.value ??
        0;

    return (
        <div className="h-scroll-x">
            <div className="h-heat" style={{ minWidth: 480 }}>
                <span />
                {HOUR_LABELS.map((hour) => (
                    <span key={hour} className="h-heat__label">
                        {hour}
                    </span>
                ))}
                {WEEKDAY_LABELS.map((label, day) => (
                    <div key={label} className="contents">
                        <span className="h-heat__label">{label}</span>
                        {HOUR_LABELS.map((hour) => {
                            const value = valueAt(day, hour);

                            return (
                                <span
                                    key={`${day}-${hour}`}
                                    className="h-heat__cell"
                                    title={`${label} ${hour}:00 · ${value}% productive`}
                                    style={{
                                        background:
                                            value > 0
                                                ? `color-mix(in srgb, var(--h-ink) ${Math.max(value, 8)}%, transparent)`
                                                : undefined,
                                    }}
                                />
                            );
                        })}
                    </div>
                ))}
            </div>
        </div>
    );
}

function RankingList({
    rows,
    withAvatars = false,
}: {
    rows: { name: string; value: number; meta: string }[];
    withAvatars?: boolean;
}) {
    const max = Math.max(...rows.map((row) => row.value), 1);

    return (
        <div className="h-bars">
            {rows.map((row) => (
                <div className="h-bar" key={row.name}>
                    <div className="h-bar__label">
                        {withAvatars ? (
                            <span className="h-cell">
                                <Avatar name={row.name} size="sm" />
                                <span className="h-truncate">{row.name}</span>
                            </span>
                        ) : (
                            <>
                                {row.name}
                                <small>{row.meta}</small>
                            </>
                        )}
                    </div>
                    <div className="h-bar__track">
                        <div
                            className={`h-bar__fill${
                                row.value >= 85
                                    ? ' h-bar__fill--good'
                                    : row.value >= 70
                                      ? ' h-bar__fill--warn'
                                      : ' h-bar__fill--bad'
                            }`}
                            style={{ transform: `scaleX(${row.value / max})` }}
                        />
                    </div>
                    <span className="h-bar__value">
                        {row.value.toFixed(1)}%
                    </span>
                </div>
            ))}
        </div>
    );
}

export default function Productivity() {
    const filters = useHoraloFilters();
    const { from, to, team } = filters;

    const totals = useMemo(() => totalsFor(from, to, team), [from, to, team]);
    const previous = useMemo(() => previousBounds(from, to), [from, to]);
    const previousTotals = useMemo(
        () => totalsFor(previous.from, previous.to, team),
        [previous.from, previous.to, team],
    );
    const trend = useMemo(() => trendFor(from, to, team), [from, to, team]);
    const teamRanking = useMemo(() => teamRankingFor(from, to), [from, to]);
    const employeeRanking = useMemo(
        () => employeeRankingFor(from, to, team).slice(0, 8),
        [from, to, team],
    );
    const teamSplit = useMemo(() => byTeamFor(from, to), [from, to]);
    const heatmap = useMemo(() => heatmapFor(from, to, team), [from, to, team]);
    const performers = useMemo(
        () => performersFor(from, to, team),
        [from, to, team],
    );
    const insights = useMemo(
        () => insightsFor(from, to, team),
        [from, to, team],
    );

    const query = filters.query.trim().toLowerCase();
    const filteredTeamRanking = query
        ? teamRanking.filter((row) => row.name.toLowerCase().includes(query))
        : teamRanking;
    const filteredEmployeeRanking = query
        ? employeeRanking.filter((row) =>
              row.name.toLowerCase().includes(query),
          )
        : employeeRanking;
    const filteredPerformers = query
        ? performers.filter(
              (person) =>
                  person.name.toLowerCase().includes(query) ||
                  person.team.toLowerCase().includes(query),
          )
        : performers;

    const top = filteredPerformers.slice(0, 5);
    const bottom = [...filteredPerformers].reverse().slice(0, 5);

    const performanceColumns: Column<Performer>[] = [
        {
            key: 'employee',
            header: 'Employee',
            render: (person) => (
                <span className="h-cell">
                    <Avatar name={person.name} tone={person.tone} size="sm" />
                    <span className="h-cell__text">
                        <b>{person.name}</b>
                        <small>{person.team}</small>
                    </span>
                </span>
            ),
        },
        {
            key: 'score',
            header: 'Score',
            render: (person) => (
                <span
                    className={`h-pill ${
                        person.score >= 85
                            ? 'h-pill--good'
                            : person.score >= 70
                              ? 'h-pill--warn'
                              : 'h-pill--bad'
                    }`}
                >
                    {person.score.toFixed(1)}%
                </span>
            ),
        },
        {
            key: 'focus',
            header: 'Focus',
            render: (person) => (
                <span className="h-mono">{formatHours(person.focus)}</span>
            ),
        },
        {
            key: 'idle',
            header: 'Idle',
            align: 'right',
            render: (person) => (
                <span className="h-mono h-muted">
                    {person.idlePct.toFixed(1)}%
                </span>
            ),
        },
        {
            key: 'spark',
            header: 'Trend',
            align: 'right',
            render: (person) => (
                <Sparkline
                    values={person.spark}
                    tone={
                        person.score >= 85
                            ? 'good'
                            : person.score >= 70
                              ? 'warn'
                              : 'bad'
                    }
                />
            ),
        },
    ];

    const teamColumns: Column<{ name: string; value: number; meta: string }>[] =
        [
            {
                key: 'team',
                header: 'Team',
                render: (row) => <b>{row.name}</b>,
            },
            {
                key: 'people',
                header: 'Tracked',
                render: (row) => (
                    <span className="h-mono h-muted">{row.meta}</span>
                ),
            },
            {
                key: 'score',
                header: 'Score',
                align: 'right',
                render: (row) => (
                    <span
                        className={`h-pill ${
                            row.value >= 85
                                ? 'h-pill--good'
                                : row.value >= 70
                                  ? 'h-pill--warn'
                                  : 'h-pill--bad'
                        }`}
                    >
                        {row.value.toFixed(1)}%
                    </span>
                ),
            },
        ];

    return (
        <>
            <Head title="Productivity report" />

            <PageTransition>
                <PageHeader
                    title="Reports"
                    subtitle={`Productivity · ${
                        team === 'all' ? 'all teams' : team
                    } · ${formatRange(from, to)}`}
                    actions={
                        <span className="h-pill h-pill--muted">
                            <Gauge size={12} /> {totals.score.toFixed(1)}%
                            workspace score
                        </span>
                    }
                />

                <nav className="h-tabs" aria-label="Report sections">
                    <Link href="/reports/hours" className="h-tab">
                        Hours
                    </Link>
                    <Link
                        href="/reports/productivity"
                        className="h-tab is-active"
                        aria-current="page"
                    >
                        Productivity
                    </Link>
                    <Link href="/reports/export" className="h-tab">
                        Export
                    </Link>
                </nav>

                <div className="h-grid h-grid-4">
                    <StatCard
                        label="Productivity score"
                        value={totals.score.toFixed(1)}
                        suffix="%"
                        icon={Gauge}
                        delta={
                            Math.round(
                                (totals.score - previousTotals.score) * 10,
                            ) / 10
                        }
                        deltaLabel="vs previous period"
                    />
                    <StatCard
                        label="Focus hours"
                        value={totals.focus.toFixed(1)}
                        suffix="h"
                        icon={Clock3}
                        delta={deltaPercent(totals.focus, previousTotals.focus)}
                        deltaLabel="vs previous period"
                    />
                    <StatCard
                        label="Idle time"
                        value={totals.idlePct.toFixed(1)}
                        suffix="%"
                        icon={TimerOff}
                        delta={
                            -Math.round(
                                (totals.idlePct - previousTotals.idlePct) * 10,
                            ) / 10
                        }
                        deltaLabel="vs previous period"
                    />
                    <StatCard
                        label="Overtime"
                        value={totals.overtime.toFixed(1)}
                        suffix="h"
                        icon={Flame}
                        delta={
                            -deltaPercent(
                                totals.overtime,
                                previousTotals.overtime,
                            )
                        }
                        deltaLabel="vs previous period"
                    />
                </div>

                <div className="h-grid h-split" style={{ marginTop: 16 }}>
                    <ChartCard
                        title="Productivity trend"
                        subtitle="Daily productive share compared with the previous period"
                    >
                        <TrendChart
                            data={trend}
                            compare={filters.compare}
                            onToggleCompare={() =>
                                filters.setFilters({
                                    compare: !filters.compare,
                                })
                            }
                        />
                    </ChartCard>

                    <ChartCard
                        title="Where the hours went"
                        subtitle={`Shift time · ${formatRange(from, to)}`}
                    >
                        <Donut totals={totals} />
                    </ChartCard>
                </div>

                <div className="h-grid h-grid-2" style={{ marginTop: 16 }}>
                    <ChartCard
                        title="Productivity by team"
                        subtitle="Share of tracked time that is productive"
                    >
                        <RankingList rows={filteredTeamRanking} />
                    </ChartCard>

                    <ChartCard
                        title="Productivity by employee"
                        subtitle="Top 8 people in the selected teams"
                    >
                        <RankingList
                            rows={filteredEmployeeRanking}
                            withAvatars
                        />
                    </ChartCard>
                </div>

                <div className="h-grid h-split" style={{ marginTop: 16 }}>
                    <ChartCard
                        title="When the team is most productive"
                        subtitle="Average productivity by weekday and hour"
                        actions={
                            <span className="h-pill h-pill--muted">
                                <Activity size={12} /> Heatmap
                            </span>
                        }
                    >
                        <Heatmap cells={heatmap} />
                        <div className="mt-3 flex items-center justify-between">
                            <span className="h-mono text-[10px] text-[var(--h-muted)]">
                                Low
                            </span>
                            <span
                                className="h-[6px] flex-1 rounded-full"
                                style={{
                                    margin: '0 8px',
                                    background:
                                        'linear-gradient(90deg, #ffffff12, #ffffffb3)',
                                }}
                            />
                            <span className="h-mono text-[10px] text-[var(--h-muted)]">
                                High
                            </span>
                        </div>
                    </ChartCard>

                    <ChartCard
                        title="Team split"
                        subtitle="Tracked hours by team"
                    >
                        <DataTable
                            columns={teamColumns}
                            rows={teamSplit.map((row) => ({
                                name: row.team,
                                value: row.totals.score,
                                meta: `${formatHours(row.totals.tracked)} tracked`,
                            }))}
                            rowKey={(row) => row.name}
                            compact
                        />
                    </ChartCard>
                </div>

                <div className="h-grid h-grid-2" style={{ marginTop: 16 }}>
                    <ChartCard
                        title="Top performers"
                        subtitle="Highest productive share this range"
                    >
                        <DataTable
                            columns={performanceColumns}
                            rows={top}
                            rowKey={(person) => person.id}
                            compact
                        />
                    </ChartCard>

                    <ChartCard
                        title="Needs attention"
                        subtitle="Lowest productive share this range"
                    >
                        <DataTable
                            columns={performanceColumns}
                            rows={bottom}
                            rowKey={(person) => person.id}
                            compact
                        />
                    </ChartCard>
                </div>

                <div style={{ marginTop: 16 }}>
                    <ChartCard
                        title="Automatic insights"
                        subtitle="Generated from the current range and team filter"
                    >
                        <div className="h-grid h-grid-2">
                            {insights.map((insight: Insight) => {
                                const style = TONE_STYLES[insight.tone];
                                const Icon = style.icon;

                                return (
                                    <article
                                        key={insight.title}
                                        className="h-card"
                                        style={{
                                            padding: 14,
                                            borderLeft: `3px solid ${style.color}`,
                                        }}
                                    >
                                        <span
                                            className="h-stat__label"
                                            style={{ color: style.color }}
                                        >
                                            <Icon size={14} />
                                            Insight
                                        </span>
                                        <b
                                            className="mt-1 block"
                                            style={{
                                                fontFamily:
                                                    'var(--h-font-heading)',
                                                fontSize: 14,
                                            }}
                                        >
                                            {insight.title}
                                        </b>
                                        <p className="mt-1 text-xs text-[var(--h-muted)]">
                                            {insight.body}
                                        </p>
                                    </article>
                                );
                            })}
                        </div>
                    </ChartCard>
                </div>

                <footer className="mt-4 flex items-center justify-between text-[11px] text-[var(--h-muted)]">
                    <span>
                        Generated for {formatRange(from, to)} ·{' '}
                        {team === 'all' ? 'all teams' : team}
                    </span>
                    <span className="h-mono">
                        Updated {new Date(TODAY).toLocaleDateString('en-US')}
                    </span>
                </footer>
            </PageTransition>
        </>
    );
}
