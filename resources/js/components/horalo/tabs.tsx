import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export type TabItem = {
    value: string;
    label: string;
    count?: number;
};

type TabsProps = {
    items: TabItem[];
    value: string;
    onChange: (value: string) => void;
    ariaLabel?: string;
};

export function Tabs({
    items,
    value,
    onChange,
    ariaLabel = 'Tabs',
}: TabsProps) {
    return (
        <div className="h-tabs" role="tablist" aria-label={ariaLabel}>
            {items.map((item) => (
                <button
                    key={item.value}
                    type="button"
                    role="tab"
                    aria-selected={value === item.value}
                    className="h-tab"
                    onClick={() => onChange(item.value)}
                >
                    {item.label}
                    {typeof item.count === 'number' && (
                        <span className="h-tab__count">{item.count}</span>
                    )}
                </button>
            ))}
        </div>
    );
}

export function useTab(initial: string, valid: string[]) {
    const { url } = usePage();
    const requested = new URL(url, 'https://horalo.local').searchParams.get(
        'tab',
    );
    const fromUrl =
        requested && valid.includes(requested) ? requested : initial;
    const [value, setValue] = useState(fromUrl);

    useEffect(() => {
        setValue(fromUrl);
    }, [fromUrl]);

    const update = (next: string) => {
        setValue(next);

        if (typeof window !== 'undefined') {
            const nextUrl = new URL(window.location.href);
            nextUrl.searchParams.set('tab', next);
            window.history.replaceState({}, '', nextUrl);
        }
    };

    return [value, update] as const;
}
