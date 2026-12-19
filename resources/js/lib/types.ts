export interface TrendBucket {
    key: number;
    label: string;
    hadir: number;
    alfa: number;
    izin: number;
}

export interface WaSummary {
    status: string | null;
    sent: number;
    pending: number;
    failed: number;
}

export interface ReportStudent {
    id: number;
    nis: string;
    name: string;
}

export interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Summary {
    hadir: number;
    alfa: number;
    izin: number;
    total: number;
    hadir_percentage: number;
    alfa_percentage: number;
    izin_percentage: number;
}

export interface AttendanceStats {
    label: string;
    summary: Summary;
    trend: TrendBucket[];
}
