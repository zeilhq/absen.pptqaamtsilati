import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

type StatCardProps = {
    label: string;
    value: ReactNode;
    suffix?: string;
    icon?: LucideIcon;
    delta?: number;
    deltaLabel?: string;
    hint?: string;
    className?: string;
};

export function StatCard({
    label,
    value,
    suffix,
    icon: Icon,
    delta,
    deltaLabel,
    hint = 'vs previous 30 days',
    className = '',
}: StatCardProps) {
    return (
        <article className={`h-card h-stat h-animate ${className}`.trim()}>
            <span className="h-stat__label">
                {Icon && <Icon />}
                {label}
            </span>
            <span className="h-stat__value">
                {value}
                {suffix && <small>{suffix}</small>}
            </span>
            <span className="h-stat__foot">
                {typeof delta === 'number' && (
                    <span
                        className={`h-delta ${delta >= 0 ? 'h-delta--up' : 'h-delta--down'}`}
                    >
                        {delta >= 0 ? '▲' : '▼'} {Math.abs(delta)}%
                    </span>
                )}
                <span>{deltaLabel ?? hint}</span>
            </span>
        </article>
    );
}
