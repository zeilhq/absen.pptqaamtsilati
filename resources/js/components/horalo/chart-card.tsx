import type { ReactNode } from 'react';

type ChartCardProps = {
    title: string;
    subtitle?: string;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
};

export function ChartCard({
    title,
    subtitle,
    actions,
    children,
    className = '',
}: ChartCardProps) {
    return (
        <section className={`h-card h-animate ${className}`.trim()}>
            <header className="h-chead">
                <div>
                    <h2>{title}</h2>
                    {subtitle && <p>{subtitle}</p>}
                </div>
                {actions && <div className="h-chead__actions">{actions}</div>}
            </header>
            {children}
        </section>
    );
}
