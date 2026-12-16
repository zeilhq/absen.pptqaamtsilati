import { useSyncExternalStore } from 'react';

export type BackgroundKey = 'paper' | 'stone' | 'sand' | 'sage' | 'mist' | 'blush';
export type TextSize = 'S' | 'M' | 'L' | 'XL';
export type HeadingFont = 'Urbanist' | 'Oswald';
export type CardStyle = 'Solid' | 'Glass';
export type Density = 'Comfortable' | 'Compact';
export type MotionLevel = 'Full' | 'Calm';

export type AppearanceSettings = {
    background: BackgroundKey | string;
    textSize: TextSize;
    glow: number;
    headingFont: HeadingFont;
    style: CardStyle;
    roundness: number;
    density: Density;
    focusRing: string;
    motion: MotionLevel;
};

export const BACKGROUNDS: {
    key: BackgroundKey;
    label: string;
    color: string;
}[] = [
    { key: 'paper', label: 'Paper', color: '#0a0a0a' },
    { key: 'stone', label: 'Stone', color: '#0f0e0c' },
    { key: 'sand', label: 'Sand', color: '#12100b' },
    { key: 'sage', label: 'Sage', color: '#0b100d' },
    { key: 'mist', label: 'Mist', color: '#0c0f12' },
    { key: 'blush', label: 'Blush', color: '#120c0e' },
];

export const DEFAULT_APPEARANCE: AppearanceSettings = {
    background: 'paper',
    textSize: 'M',
    glow: 35,
    headingFont: 'Urbanist',
    style: 'Solid',
    roundness: 14,
    density: 'Comfortable',
    focusRing: '#8bb6ef',
    motion: 'Full',
};

const STORAGE_KEY = 'horalo:appearance';
const listeners = new Set<() => void>();

let current: AppearanceSettings = load();

function load(): AppearanceSettings {
    if (typeof window === 'undefined') {
        return DEFAULT_APPEARANCE;
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);

        if (!raw) {
            return DEFAULT_APPEARANCE;
        }

        return { ...DEFAULT_APPEARANCE, ...(JSON.parse(raw) as Partial<AppearanceSettings>) };
    } catch {
        return DEFAULT_APPEARANCE;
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

export function backgroundHex(value: string): string {
    return BACKGROUNDS.find((item) => item.key === value)?.color ?? value;
}

function hexToRgb(hex: string): [number, number, number] {
    const clean = hex.replace('#', '');

    if (clean.length === 3) {
        return [
            Number.parseInt(clean[0] + clean[0], 16),
            Number.parseInt(clean[1] + clean[1], 16),
            Number.parseInt(clean[2] + clean[2], 16),
        ];
    }

    return [
        Number.parseInt(clean.slice(0, 2), 16) || 10,
        Number.parseInt(clean.slice(2, 4), 16) || 10,
        Number.parseInt(clean.slice(4, 6), 16) || 10,
    ];
}

function mix(hex: string, amount: number, target = 255): string {
    const [red, green, blue] = hexToRgb(hex);
    const channel = (value: number): string =>
        Math.round(value + (target - value) * amount)
            .toString(16)
            .padStart(2, '0');

    return `#${channel(red)}${channel(green)}${channel(blue)}`;
}

const TEXT_SIZES: Record<TextSize, string> = {
    S: '13px',
    M: '14px',
    L: '15.5px',
    XL: '17px',
};

export function applyAppearance(settings: AppearanceSettings): void {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.documentElement;
    const bg = backgroundHex(String(settings.background));
    const glass = settings.style === 'Glass';

    root.classList.add('dark');
    root.style.colorScheme = 'dark';

    root.style.setProperty('--h-bg', bg);
    root.style.setProperty('--h-frame', mix(bg, 0.035));
    root.style.setProperty('--h-card', glass ? 'rgba(18, 18, 18, 0.64)' : mix(bg, 0.055));
    root.style.setProperty('--h-card-2', mix(bg, 0.09));
    root.style.setProperty('--h-card-3', 'rgba(255, 255, 255, 0.05)');
    root.style.setProperty('--h-well', mix(bg, 0.03));
    root.style.setProperty('--h-ink', '#f4f4f1');
    root.style.setProperty('--h-ink-2', '#c9c9c4');
    root.style.setProperty('--h-muted', '#8a8a8a');
    root.style.setProperty('--h-line', 'rgba(255, 255, 255, 0.08)');
    root.style.setProperty('--h-line-2', 'rgba(255, 255, 255, 0.15)');
    root.style.setProperty('--h-track', mix(bg, 0.08));
    root.style.setProperty('--h-accent', '#ffffff');
    root.style.setProperty('--h-accent-hi', '#e7e7e4');
    root.style.setProperty('--h-accent-ink', '#0a0a0a');
    root.style.setProperty('--h-accent-soft', mix(bg, 0.07));
    root.style.setProperty('--h-accent-2', mix(bg, 0.18));
    root.style.setProperty('--h-accent-2-ink', '#f4f4f1');
    root.style.setProperty('--h-accent-2-line', mix(bg, 0.42));
    root.style.setProperty('--h-good', '#5fd08a');
    root.style.setProperty('--h-warn', '#f0a35e');
    root.style.setProperty('--h-bad', '#f0645c');
    root.style.setProperty('--h-info', '#7fb0f0');
    root.style.setProperty('--h-radius', `${settings.roundness}px`);
    root.style.setProperty('--h-radius-sm', `${Math.max(6, settings.roundness - 4)}px`);
    root.style.setProperty(
        '--h-font-heading',
        settings.headingFont === 'Oswald'
            ? "'Oswald', 'Urbanist', ui-sans-serif, system-ui, sans-serif"
            : "'Urbanist', ui-sans-serif, system-ui, sans-serif",
    );
    root.style.setProperty('--h-fs-base', TEXT_SIZES[settings.textSize]);
    root.style.setProperty('--h-glow', String(settings.glow / 100));
    root.style.setProperty('--h-focus', settings.focusRing);
    root.style.setProperty('--h-motion', settings.motion === 'Full' ? '1' : '0');
    root.style.setProperty('--h-density', settings.density === 'Comfortable' ? '1' : '0.82');
    root.style.setProperty('--h-card-blur', glass ? '18px' : '0px');
    root.dataset.horaloStyle = settings.style.toLowerCase();
    root.dataset.horaloMotion = settings.motion.toLowerCase();
}

export function initializeHoraloAppearance(): void {
    applyAppearance(current);
}

export function updateAppearance(patch: Partial<AppearanceSettings>): void {
    current = { ...current, ...patch };
    persist();
    applyAppearance(current);
    notify();
}

export function resetAppearance(): void {
    current = DEFAULT_APPEARANCE;
    persist();
    applyAppearance(current);
    notify();
}

export function useHoraloAppearance() {
    const settings = useSyncExternalStore(
        subscribe,
        () => current,
        () => DEFAULT_APPEARANCE,
    );

    return { settings, updateAppearance, resetAppearance } as const;
}
