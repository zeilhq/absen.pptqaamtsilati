import type { ReportDay, ReportTotals } from '@/types';

const WIDTH = 640;
const HEIGHT = 250;
const PADDING = { top: 16, right: 12, bottom: 30, left: 38 };

function formatDay(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString('en-US', {
        day: 'numeric',
        month: 'short',
    });
}

export function ReportLineChart({ days }: { days: ReportDay[] }) {
    const innerW = WIDTH - PADDING.left - PADDING.right;
    const innerH = HEIGHT - PADDING.top - PADDING.bottom;

    const x = (index: number) =>
        PADDING.left +
        (days.length === 1 ? innerW / 2 : (index / (days.length - 1)) * innerW);

    const y = (value: number) =>
        PADDING.top + (1 - Math.min(Math.max(value, 0), 100) / 100) * innerH;

    const path = (key: 'productive' | 'idle') =>
        days
            .map(
                (day, index) =>
                    `${index === 0 ? 'M' : 'L'}${x(index)},${y(day[key])}`,
            )
            .join(' ');

    const productiveLine = path('productive');
    const idleLine = path('idle');
    const area = `${productiveLine} L${x(days.length - 1)},${y(0)} L${x(0)},${y(0)} Z`;

    const labelStep = Math.max(1, Math.ceil(days.length / 6));

    return (
        <div>
            <svg
                viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
                className="h-auto w-full"
                role="img"
                aria-label="Productive share by day"
            >
                {[0, 25, 50, 75, 100].map((tick) => (
                    <g key={tick}>
                        <line
                            x1={PADDING.left}
                            x2={WIDTH - PADDING.right}
                            y1={y(tick)}
                            y2={y(tick)}
                            stroke="var(--h-line-2)"
                            strokeDasharray={tick === 0 ? undefined : '3 5'}
                        />
                        <text
                            x={PADDING.left - 8}
                            y={y(tick) + 4}
                            textAnchor="end"
                            fill="var(--h-muted)"
                            fontSize="11"
                            fontWeight="600"
                        >
                            {tick}%
                        </text>
                    </g>
                ))}

                <path d={area} fill="var(--h-accent)" opacity="0.08" />
                <path
                    d={idleLine}
                    fill="none"
                    stroke="var(--h-accent-2-line)"
                    strokeWidth="2"
                    strokeDasharray="5 5"
                />
                <path
                    d={productiveLine}
                    fill="none"
                    stroke="var(--h-accent)"
                    strokeWidth="2.4"
                    strokeLinejoin="round"
                    strokeLinecap="round"
                />

                {days.map((day, index) => (
                    <g key={day.date}>
                        {index % labelStep === 0 && (
                            <text
                                x={x(index)}
                                y={HEIGHT - 8}
                                textAnchor="middle"
                                fill="var(--h-muted)"
                                fontSize="11"
                                fontWeight="600"
                            >
                                {formatDay(day.date)}
                            </text>
                        )}
                        <circle
                            cx={x(index)}
                            cy={y(day.productive)}
                            r="3.4"
                            fill="var(--h-card)"
                            stroke="var(--h-accent)"
                            strokeWidth="2"
                        >
                            <title>
                                {`${formatDay(day.date)} · ${day.productive}% productive`}
                            </title>
                        </circle>
                    </g>
                ))}
            </svg>

            <ul className="h-legend h-legend--inline mt-2">
                <li>
                    <span className="h-dot h-dot--a" />
                    <span>
                        <b>Productive</b>
                    </span>
                </li>
                <li>
                    <span className="h-dot h-dot--b" />
                    <span>
                        <b>Idle</b>
                    </span>
                </li>
            </ul>
        </div>
    );
}

const TONE_COLORS: Record<string, string> = {
    a: 'var(--h-accent)',
    b: 'var(--h-accent-2)',
    c: 'var(--h-accent-soft)',
};

export function ReportDonut({ totals }: { totals: ReportTotals }) {
    const parts = [
        { id: 'a', label: 'Productive', value: totals.productive },
        { id: 'b', label: 'Idle', value: totals.idle },
        { id: 'c', label: 'Offline', value: totals.offline },
    ];

    const total = Math.max(
        parts.reduce((sum, part) => sum + part.value, 0),
        0.001,
    );
    const radius = 58;
    const circumference = 2 * Math.PI * radius;
    let offset = 0;

    return (
        <div className="h-donut">
            <div className="h-donut__box">
                <svg viewBox="0 0 150 150" role="img" aria-label="Hours split">
                    <circle
                        cx="75"
                        cy="75"
                        r={radius}
                        fill="none"
                        stroke="var(--h-track)"
                        strokeWidth="16"
                    />
                    {parts.map((part) => {
                        const length =
                            (part.value / total) * circumference;

                        if (length <= 0) {
                            return null;
                        }

                        const circle = (
                            <circle
                                key={part.id}
                                cx="75"
                                cy="75"
                                r={radius}
                                fill="none"
                                stroke={TONE_COLORS[part.id]}
                                strokeWidth="16"
                                strokeLinecap="butt"
                                strokeDasharray={`${Math.max(length - 2, 0)} ${circumference}`}
                                strokeDashoffset={-offset}
                                transform="rotate(-90 75 75)"
                            >
                                <title>{`${part.label}: ${part.value}h`}</title>
                            </circle>
                        );

                        offset += length;

                        return circle;
                    })}
                </svg>
                <div className="h-donut__center">
                    <b>{totals.share.productive.toFixed(0)}%</b>
                    <small>Productive</small>
                </div>
            </div>

            <ul className="h-legend">
                {parts.map((part) => (
                    <li key={part.id}>
                        <span className={`h-dot h-dot--${part.id}`} />
                        <span>
                            <b>
                                {part.id === 'a'
                                    ? `${totals.share.productive}%`
                                    : part.id === 'b'
                                      ? `${totals.share.idle}%`
                                      : `${totals.share.offline}%`}
                            </b>
                            <small>{part.label}</small>
                        </span>
                        <em>{part.value}h</em>
                    </li>
                ))}
            </ul>
        </div>
    );
}
