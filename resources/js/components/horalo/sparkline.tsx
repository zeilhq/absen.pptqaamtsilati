type SparklineProps = {
    values: number[];
    tone?: 'good' | 'warn' | 'bad' | 'info';
    width?: number;
    height?: number;
};

const COLORS = {
    good: 'var(--h-good)',
    warn: 'var(--h-warn)',
    bad: 'var(--h-bad)',
    info: 'var(--h-info)',
};

export function Sparkline({
    values,
    tone = 'info',
    width = 82,
    height = 26,
}: SparklineProps) {
    if (values.length === 0) {
        return null;
    }

    const max = Math.max(...values, 1);
    const min = Math.min(...values, 0);
    const span = Math.max(max - min, 1);
    const step = values.length > 1 ? width / (values.length - 1) : width;
    const points = values
        .map((value, index) => {
            const x = index * step;
            const y = height - ((value - min) / span) * (height - 3) - 1.5;

            return `${x},${y}`;
        })
        .join(' ');

    return (
        <svg
            className="h-spark"
            viewBox={`0 0 ${width} ${height}`}
            preserveAspectRatio="none"
            aria-hidden="true"
        >
            <polyline
                points={points}
                fill="none"
                stroke={COLORS[tone]}
                strokeWidth="1.6"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}
