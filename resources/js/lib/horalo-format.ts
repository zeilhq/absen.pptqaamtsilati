import { parseIso } from '@/data/horalo-mock';

const shortDate = new Intl.DateTimeFormat('en-US', {
    month: 'short',
    day: '2-digit',
});

const shortDateNoPad = new Intl.DateTimeFormat('en-US', {
    month: 'short',
    day: 'numeric',
});

const longDate = new Intl.DateTimeFormat('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
});

const monthName = new Intl.DateTimeFormat('en-US', {
    month: 'long',
    year: 'numeric',
});

export function formatHours(value: number): string {
    const rounded = Math.round(value * 10) / 10;

    return `${rounded % 1 === 0 ? rounded.toFixed(0) : rounded.toFixed(1)}h`;
}

export function formatNumber(value: number): string {
    return new Intl.NumberFormat('en-US').format(value);
}

export function formatDateShort(value: string): string {
    return shortDateNoPad.format(parseIso(value));
}

export function formatDatePadded(value: string): string {
    return shortDate.format(parseIso(value));
}

export function formatDateLong(value: string): string {
    return longDate.format(parseIso(value));
}

export function formatMonth(year: number, month: number): string {
    return monthName.format(new Date(year, month, 1));
}

export function formatRange(from: string, to: string): string {
    const start = parseIso(from);
    const end = parseIso(to);

    return `${shortDate.format(start)} – ${shortDate.format(end)}, ${end.getFullYear()}`;
}

export function formatWeekday(value: string): string {
    return new Intl.DateTimeFormat('en-US', { weekday: 'short' }).format(parseIso(value));
}

export function initials(name: string): string {
    return name
        .split(' ')
        .map((part) => part.charAt(0))
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

export function formatClock(totalSeconds: number): string {
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    return [hours, minutes, seconds]
        .map((value) => String(value).padStart(2, '0'))
        .join(':');
}

export function formatDelta(value: number): string {
    const rounded = Math.round(value * 10) / 10;

    return `${rounded > 0 ? '+' : ''}${rounded}%`;
}
