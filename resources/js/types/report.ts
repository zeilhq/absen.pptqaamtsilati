export type ReportRange = {
    key: string;
    label: string;
    from: string;
    to: string;
    sub: string;
};

export type ReportPerson = {
    id: number;
    name: string;
    team: string;
    job_title: string;
    share: number;
    worked_minutes: number;
};

export type ReportTeamHours = {
    name: string;
    people: number;
    hours: number;
    hue: string;
};

export type ReportDay = {
    date: string;
    productive: number;
    idle: number;
};

export type ReportTotals = {
    productive: number;
    idle: number;
    offline: number;
    share: {
        productive: number;
        idle: number;
        offline: number;
    };
};

export type ProductivityReportProps = {
    range: ReportRange;
    options: {
        ranges: Record<string, string>;
    };
    team: string;
    teams: string[];
    totals: ReportTotals;
    days: ReportDay[];
    mostIdle: ReportPerson[];
    leastIdle: ReportPerson[];
    teamHours: ReportTeamHours[];
};
