import { useSyncExternalStore } from 'react';
import {
    DEFAULT_RANGE,
    RANGE_PRESETS,
    TEAMS,
    rangeBounds,
} from '@/data/horalo-mock';
import type { RangeKey } from '@/data/horalo-mock';

export type HoraloFilters = {
    range: RangeKey;
    team: string;
    query: string;
    compare: boolean;
};

const STORAGE_KEY = 'horalo:filters';

const DEFAULTS: HoraloFilters = {
    range: DEFAULT_RANGE,
    team: 'all',
    query: '',
    compare: true,
};

const listeners = new Set<() => void>();
let current: HoraloFilters = load();

function isValidRange(value: unknown): value is RangeKey {
    return RANGE_PRESETS.some((preset) => preset.key === value);
}

function load(): HoraloFilters {
    if (typeof window === 'undefined') {
        return DEFAULTS;
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);

        if (!raw) {
            return DEFAULTS;
        }

        const parsed = JSON.parse(raw) as Partial<HoraloFilters>;

        return {
            range: isValidRange(parsed.range) ? parsed.range : DEFAULTS.range,
            team:
                parsed.team === 'all' ||
                (TEAMS as readonly string[]).includes(parsed.team as string)
                    ? (parsed.team as string)
                    : 'all',
            query: typeof parsed.query === 'string' ? parsed.query : '',
            compare: typeof parsed.compare === 'boolean' ? parsed.compare : true,
        };
    } catch {
        return DEFAULTS;
    }
}

function persist(): void {
    if (typeof window === 'undefined') {
        return;
    }

    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(current));
}

function subscribe(callback: () => void): () => void {
    listeners.add(callback);

    return () => listeners.delete(callback);
}

function notify(): void {
    listeners.forEach((listener) => listener());
}

export function setFilters(patch: Partial<HoraloFilters>): void {
    current = { ...current, ...patch };
    persist();
    notify();
}

export function resetFilters(): void {
    current = DEFAULTS;
    persist();
    notify();
}

export function useHoraloFilters() {
    const filters = useSyncExternalStore(
        subscribe,
        () => current,
        () => DEFAULTS,
    );

    const bounds = rangeBounds(filters.range);

    return {
        ...filters,
        ...bounds,
        teams: ['all', ...TEAMS],
        setFilters,
        resetFilters,
    } as const;
}

export function filterByQuery<T>(
    rows: T[],
    query: string,
    selector: (row: T) => string,
): T[] {
    const needle = query.trim().toLowerCase();

    if (!needle) {
        return rows;
    }

    return rows.filter((row) => selector(row).toLowerCase().includes(needle));
}
