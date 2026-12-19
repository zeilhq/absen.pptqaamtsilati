export type AttendanceStatus = 'hadir' | 'alfa' | 'izin';

export const STATUS_META: Record<
    AttendanceStatus,
    { label: string; color: string; soft: string; ink: string; chip: string; dot: string }
> = {
    hadir: {
        label: 'Hadir',
        color: 'var(--hadir)',
        soft: 'var(--hadir-soft)',
        ink: 'var(--hadir-ink)',
        chip: 'chip-hadir',
        dot: 'bg-hadir',
    },
    alfa: {
        label: 'Alfa',
        color: 'var(--alfa)',
        soft: 'var(--alfa-soft)',
        ink: 'var(--alfa-ink)',
        chip: 'chip-alfa',
        dot: 'bg-alfa',
    },
    izin: {
        label: 'Izin',
        color: 'var(--izin)',
        soft: 'var(--izin-soft)',
        ink: 'var(--izin-ink)',
        chip: 'chip-izin',
        dot: 'bg-izin',
    },
};

export function statusMeta(status: string | null | undefined) {
    return STATUS_META[(status ?? 'hadir') as AttendanceStatus] ?? STATUS_META.hadir;
}

export function approvalChip(status: string | null | undefined): string {
    switch (status) {
        case 'approved':
            return 'chip-ok';
        case 'rejected':
            return 'chip-danger';
        case 'pending':
            return 'chip-warn';
        default:
            return 'chip-neutral';
    }
}

export function waChip(status: string | null | undefined): string {
    switch (status) {
        case 'sent':
            return 'chip-ok';
        case 'failed':
            return 'chip-danger';
        case 'pending':
            return 'chip-warn';
        default:
            return 'chip-neutral';
    }
}

export function logChip(status: string | null | undefined): string {
    switch (status) {
        case 'sent':
            return 'chip-ok';
        case 'failed':
            return 'chip-danger';
        case 'pending':
            return 'chip-warn';
        case 'batched':
            return 'chip-info';
        default:
            return 'chip-neutral';
    }
}
