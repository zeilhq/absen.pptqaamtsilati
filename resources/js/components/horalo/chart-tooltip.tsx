type TooltipEntry = {
    name?: string | number;
    value?: string | number;
    color?: string;
    dataKey?: string | number;
};

type ChartTooltipProps = {
    active?: boolean;
    payload?: TooltipEntry[];
    label?: string | number;
};

export function ChartTooltip({ active, payload, label }: ChartTooltipProps) {
    if (!active || !payload || payload.length === 0) {
        return null;
    }

    return (
        <div className="h-chart-tip">
            {label !== undefined && <b>{label}</b>}
            {payload.map((entry, index) => (
                <div key={`${entry.dataKey ?? index}`}>
                    <span>
                        <i
                            className="h-dot"
                            style={{ background: entry.color ?? 'var(--h-ink)' }}
                        />
                        {entry.name ?? entry.dataKey}
                    </span>
                    <em>{entry.value}</em>
                </div>
            ))}
        </div>
    );
}
