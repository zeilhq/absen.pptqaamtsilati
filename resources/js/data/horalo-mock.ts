import type {
    AttendanceStatus,
    AvatarTone,
    DayPoint,
    Desk,
    Employee,
    EmployeeStatus,
    Equipment,
    HeatCell,
    Holiday,
    Insight,
    LeaveKind,
    LeaveRequest,
    Notification,
    Performer,
    Project,
    RankRow,
    Room,
    Task,
    TeamName,
    TimeEntry,
    Timesheet,
    Totals,
    TrendPoint,
} from '@/types';

/**
 * Deterministic mock data. Everything is derived from a fixed seed so the
 * dashboard looks the same on every reload while still feeling realistic.
 */

const DAY_MS = 86_400_000;
const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const HOURS = [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19];
const HOURLY_WEIGHTS = [
    0.45, 0.62, 0.74, 0.88, 0.98, 0.9, 0.78, 0.92, 1, 0.86, 0.64, 0.48,
];

export const TEAMS: TeamName[] = [
    'Design',
    'Engineering',
    'Product',
    'Marketing',
    'Operations',
];

export const teamTone: Record<TeamName, AvatarTone> = {
    Design: 'peach',
    Engineering: 'sky',
    Product: 'teal',
    Marketing: 'sand',
    Operations: 'slate',
};

function startOfDay(date: Date): Date {
    const copy = new Date(date);
    copy.setHours(0, 0, 0, 0);

    return copy;
}

export const TODAY = startOfDay(new Date());

export function iso(date: Date): string {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

export function parseIso(value: string): Date {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day);
}

export function addDays(date: Date, days: number): Date {
    const copy = new Date(date);
    copy.setDate(copy.getDate() + days);

    return copy;
}

export function addDaysIso(value: string, days: number): string {
    return iso(addDays(parseIso(value), days));
}

export function eachDateIso(from: string, to: string): string[] {
    const dates: string[] = [];
    let cursor = parseIso(from);
    const end = parseIso(to);

    while (cursor.getTime() <= end.getTime()) {
        dates.push(iso(cursor));
        cursor = addDays(cursor, 1);
    }

    return dates;
}

export const TODAY_ISO = iso(TODAY);

function mulberry32(seed: number): () => number {
    let a = seed >>> 0;

    return () => {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);

        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function between(random: () => number, min: number, max: number): number {
    return Math.round(min + random() * (max - min));
}

function pick<T>(random: () => number, items: readonly T[]): T {
    return items[Math.floor(random() * items.length)] as T;
}

function dateHash(id: number, date: string): number {
    let hash = (id * 2654435761) >>> 0;

    for (const char of date) {
        hash = (hash * 31 + char.charCodeAt(0)) >>> 0;
    }

    return (hash % 1000) / 1000;
}

/* ------------------------------------------------------------------ */
/* Employees                                                          */
/* ------------------------------------------------------------------ */

type EmployeeSeed = {
    name: string;
    role: string;
    team: TeamName;
    location: string;
    status: EmployeeStatus;
};

const employeeSeeds: EmployeeSeed[] = [
    { name: 'Tomás Vidal', role: 'Admin · Manager', team: 'Operations', location: 'Madrid', status: 'working' },
    { name: 'Yuna Park', role: 'Product Designer', team: 'Design', location: 'Seoul', status: 'working' },
    { name: 'Ama Okafor', role: 'Design Lead', team: 'Design', location: 'Lagos', status: 'meeting' },
    { name: 'Oliver Grant', role: 'Systems Engineer', team: 'Engineering', location: 'London', status: 'working' },
    { name: 'Marco Silva', role: 'Frontend Engineer', team: 'Engineering', location: 'Lisbon', status: 'break' },
    { name: 'Camila Reyes', role: 'Product Manager', team: 'Product', location: 'Mexico City', status: 'working' },
    { name: 'Priya Nair', role: 'Ops Manager', team: 'Operations', location: 'Mumbai', status: 'working' },
    { name: 'Noah Berg', role: 'QA Engineer', team: 'Engineering', location: 'Berlin', status: 'offline' },
    { name: 'Lena Fischer', role: 'Backend Engineer', team: 'Engineering', location: 'Berlin', status: 'working' },
    { name: 'Sofia Rossi', role: 'Brand Designer', team: 'Design', location: 'Milan', status: 'meeting' },
    { name: 'Ethan Cole', role: 'Account Executive', team: 'Marketing', location: 'New York', status: 'working' },
    { name: 'Maya Chen', role: 'Content Strategist', team: 'Marketing', location: 'Singapore', status: 'break' },
    { name: 'Lucas Moreau', role: 'Product Analyst', team: 'Product', location: 'Paris', status: 'working' },
    { name: 'Ines Duarte', role: 'Support Lead', team: 'Operations', location: 'Porto', status: 'offline' },
    { name: 'Kwame Mensah', role: 'Mobile Engineer', team: 'Engineering', location: 'Accra', status: 'working' },
    { name: 'Hana Sato', role: 'UX Researcher', team: 'Design', location: 'Tokyo', status: 'meeting' },
    { name: 'Diego Alvarez', role: 'Growth Marketer', team: 'Marketing', location: 'Bogotá', status: 'working' },
    { name: 'Nina Petrova', role: 'Finance Analyst', team: 'Operations', location: 'Sofia', status: 'working' },
    { name: 'Ravi Shah', role: 'Platform Engineer', team: 'Engineering', location: 'Bengaluru', status: 'working' },
    { name: 'Elise Martin', role: 'Product Designer', team: 'Design', location: 'Lyon', status: 'break' },
    { name: 'Omar Haddad', role: 'Client Partner', team: 'Marketing', location: 'Dubai', status: 'working' },
    { name: 'Freya Larsen', role: 'People Ops', team: 'Operations', location: 'Copenhagen', status: 'offline' },
];

const EMPLOYEE_FACTORS = [
    1.02, 0.96, 1.04, 1.08, 0.79, 0.94, 1.01, 0.71, 1.05, 0.88, 0.91, 0.76,
    0.99, 0.82, 1.03, 0.86, 0.95, 1.02, 1.07, 0.84, 0.97, 0.73,
];

const TONES: AvatarTone[] = ['peach', 'clay', 'sand', 'moss', 'teal', 'sky', 'slate'];

/* ------------------------------------------------------------------ */
/* Projects                                                           */
/* ------------------------------------------------------------------ */

type ProjectSeed = Omit<Project, 'status' | 'runsOut'> & {
    status: Project['status'];
};

const projectSeeds: ProjectSeed[] = [
    { id: 1, name: 'Atlas redesign', client: 'Northwind', team: 'Design', budget: 48000, logged: 31200, status: 'active' },
    { id: 2, name: 'Mobile app v3', client: 'Lumen', team: 'Engineering', budget: 96000, logged: 78400, status: 'active' },
    { id: 3, name: 'Q4 campaign', client: 'Acme', team: 'Marketing', budget: 32000, logged: 28900, status: 'active' },
    { id: 4, name: 'Billing migration', client: 'Northwind', team: 'Engineering', budget: 54000, logged: 46800, status: 'active' },
    { id: 5, name: 'Design system', client: 'Internal', team: 'Design', budget: 26000, logged: 9400, status: 'active' },
    { id: 6, name: 'Customer portal', client: 'Vertex', team: 'Product', budget: 72000, logged: 40800, status: 'active' },
    { id: 7, name: 'Support automation', client: 'Lumen', team: 'Operations', budget: 28000, logged: 23600, status: 'active' },
    { id: 8, name: 'Analytics suite', client: 'Vertex', team: 'Product', budget: 61000, logged: 58200, status: 'active' },
    { id: 9, name: 'Brand refresh', client: 'Acme', team: 'Marketing', budget: 38000, logged: 12100, status: 'active' },
    { id: 10, name: 'API platform', client: 'Internal', team: 'Engineering', budget: 84000, logged: 30100, status: 'active' },
];

export const projects: Project[] = projectSeeds.map((project) => {
    const burn = project.logged / project.budget;
    const runsOutIn = Math.max(2, Math.round((1 - burn) * 46));

    return {
        ...project,
        runsOut: burn > 1 ? 'Already over' : burn > 0.9 ? 'This week' : `${runsOutIn} days`,
    };
});

const projectsByTeam: Record<TeamName, ProjectSeed[]> = {
    Design: [],
    Engineering: [],
    Product: [],
    Marketing: [],
    Operations: [],
};

for (const project of projectSeeds) {
    projectsByTeam[project.team].push(project);
}

/* ------------------------------------------------------------------ */
/* Leave + holidays (declared before employees for status lookups)     */
/* ------------------------------------------------------------------ */

function workingDays(from: string, to: string): number {
    return eachDateIso(from, to).filter((date) => {
        const day = parseIso(date).getDay();

        return day !== 0 && day !== 6;
    }).length;
}

function makeLeave(
    id: number,
    name: string,
    team: TeamName,
    kind: LeaveKind,
    fromOffset: number,
    toOffset: number,
    status: LeaveRequest['status'],
    note: string,
): LeaveRequest {
    const from = addDaysIso(TODAY_ISO, fromOffset);
    const to = addDaysIso(TODAY_ISO, toOffset);

    return {
        id,
        employee: name,
        team,
        tone: teamTone[team],
        kind,
        from,
        to,
        days: workingDays(from, to),
        status,
        note,
    };
}

export const leaveRequests: LeaveRequest[] = [
    makeLeave(1, 'Yuna Park', 'Design', 'Vacation', 2, 6, 'approved', 'Family trip to Busan.'),
    makeLeave(2, 'Marco Silva', 'Engineering', 'Sick', 0, 0, 'approved', 'Flu, working from home if needed.'),
    makeLeave(3, 'Priya Nair', 'Operations', 'Remote', 1, 2, 'approved', 'Remote from Mumbai office.'),
    makeLeave(4, 'Noah Berg', 'Engineering', 'Vacation', 13, 23, 'pending', 'Winter break.'),
    makeLeave(5, 'Sofia Rossi', 'Design', 'Personal', 7, 7, 'pending', 'Apartment move.'),
    makeLeave(6, 'Camila Reyes', 'Product', 'Remote', 9, 10, 'approved', 'Remote from Mexico City.'),
    makeLeave(7, 'Ethan Cole', 'Marketing', 'Vacation', 14, 16, 'pending', 'Long weekend.'),
    makeLeave(8, 'Hana Sato', 'Design', 'Vacation', 20, 24, 'pending', 'Visiting family in Kyoto.'),
    makeLeave(9, 'Ines Duarte', 'Operations', 'Remote', -2, -1, 'approved', 'Remote from Porto.'),
];

const leaveLookup = new Map<string, LeaveRequest>();

for (const leave of leaveRequests) {
    for (const date of eachDateIso(leave.from, leave.to)) {
        leaveLookup.set(`${leave.employee}:${date}`, leave);
    }
}

const year = TODAY.getFullYear();

export const holidays: Holiday[] = [
    { date: `${year}-01-01`, name: "New Year's Day" },
    { date: `${year}-07-04`, name: 'Independence Day' },
    { date: `${year}-11-26`, name: 'Thanksgiving' },
    { date: `${year}-12-25`, name: 'Christmas Day' },
    { date: `${year + 1}-01-01`, name: "New Year's Day" },
];

export function holidayFor(date: string): Holiday | undefined {
    return holidays.find((holiday) => holiday.date === date);
}

/* ------------------------------------------------------------------ */
/* Daily metrics                                                      */
/* ------------------------------------------------------------------ */

export type Metric = {
    productive: number;
    idle: number;
    offline: number;
    byProject: Record<number, number>;
};

type DayMetric = {
    date: string;
    employees: Record<number, Metric>;
};

const metricRandom = mulberry32(20261208);
const METRIC_DAYS = 400;

export const dailyMetrics: Record<string, DayMetric> = {};

const teamBase: Record<TeamName, number> = {
    Design: 344,
    Engineering: 362,
    Product: 338,
    Marketing: 298,
    Operations: 306,
};

for (let offset = -METRIC_DAYS; offset <= 60; offset++) {
    const date = addDays(TODAY, offset);
    const dateIso = iso(date);
    const weekday = date.getDay();
    const weekend = weekday === 0 || weekday === 6;
    const future = offset > 0;
    const employeesForDay: Record<number, Metric> = {};

    for (let index = 0; index < employeeSeeds.length; index++) {
        const id = index + 1;
        const employee = employeeSeeds[index] as EmployeeSeed;

        if (future || (weekend && metricRandom() > 0.12)) {
            employeesForDay[id] = {
                productive: 0,
                idle: 0,
                offline: 0,
                byProject: {},
            };
            continue;
        }

        const factor = EMPLOYEE_FACTORS[index] ?? 1;
        const weeklyScale = weekend ? 0.35 : 1;
        const productive = Math.max(
            90,
            Math.round(
                (teamBase[employee.team] * factor + between(metricRandom, -28, 28)) *
                    weeklyScale,
            ),
        );
        const idle = Math.max(
            15,
            Math.round((58 + (1 - factor) * 180 + between(metricRandom, 0, 46)) * weeklyScale),
        );
        const offline = weekend ? 0 : between(metricRandom, 0, 48);
        const byProject: Record<number, number> = {};
        const teamProjects = projectsByTeam[employee.team];

        if (teamProjects.length > 0) {
            const primary = pick(metricRandom, teamProjects);
            byProject[primary.id] = productive;

            if (metricRandom() > 0.72 && teamProjects.length > 1) {
                const secondary = pick(metricRandom, teamProjects);
                const shared = Math.round(productive * 0.22);
                byProject[primary.id] = productive - shared;
                byProject[secondary.id] = (byProject[secondary.id] ?? 0) + shared;
            }
        }

        employeesForDay[id] = { productive, idle, offline, byProject };
    }

    dailyMetrics[dateIso] = { date: dateIso, employees: employeesForDay };
}

/* ------------------------------------------------------------------ */
/* Employee records                                                   */
/* ------------------------------------------------------------------ */

const attendanceRandom = mulberry32(7771);

function attendanceStatus(name: string, date: string): AttendanceStatus {
    const leave = leaveLookup.get(`${name}:${date}`);

    if (leave) {
        return 'leave';
    }

    if (holidayFor(date)) {
        return 'leave';
    }

    const day = parseIso(date).getDay();

    if (day === 0 || day === 6) {
        return 'remote';
    }

    const hash = dateHash(name.length + name.charCodeAt(0), date);

    if (hash < 0.035) {
        return 'absent';
    }

    if (hash < 0.085) {
        return 'remote';
    }

    if (hash < 0.17) {
        return 'late';
    }

    return 'on-time';
}

function initialsOf(name: string): string {
    return name
        .split(' ')
        .map((part) => part.charAt(0))
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

export const employees: Employee[] = employeeSeeds.map((seed, index) => {
    const id = index + 1;
    const todayMetric = dailyMetrics[TODAY_ISO]?.employees[id];
    const attendance30: AttendanceStatus[] = [];

    for (let offset = -29; offset <= 0; offset++) {
        const date = addDaysIso(TODAY_ISO, offset);
        const day = parseIso(date).getDay();

        if (day === 0 || day === 6) {
            continue;
        }

        attendance30.push(attendanceStatus(seed.name, date));
    }

    const weekly = WEEKDAYS.map((_, weekday) => {
        if (weekday === 5 || weekday === 6) {
            return 0;
        }

        return Math.round((seed.team === 'Engineering' ? 36 : 34) + attendanceRandom() * 8);
    });

    return {
        id,
        name: seed.name,
        initials: initialsOf(seed.name),
        role: seed.role,
        team: seed.team,
        location: seed.location,
        status: seed.status,
        tone: TONES[index % TONES.length] as AvatarTone,
        email: `${seed.name.toLowerCase().replace(/[^a-z]+/g, '.')}@horalo.app`,
        phone: `+34 6${String(10000000 + index * 137111).slice(0, 8)}`,
        manager: index === 0 ? 'Board' : employeeSeeds[index % 2 === 0 ? 0 : 2]?.name ?? 'Tomás Vidal',
        startDate: `${year - 1 - (index % 4)}-${String((index % 12) + 1).padStart(2, '0')}-${String((index % 26) + 1).padStart(2, '0')}`,
        weeklyHours: seed.team === 'Engineering' ? 40 : 36,
        weekly,
        attendance30,
        todayHours: todayMetric ? Math.round(((todayMetric.productive + todayMetric.idle) / 60) * 10) / 10 : 0,
        rangeHours: 0,
    };
});

export function employeeById(id: number): Employee | undefined {
    return employees.find((employee) => employee.id === id);
}

export function employeeByName(name: string): Employee | undefined {
    return employees.find((employee) => employee.name === name);
}

/* ------------------------------------------------------------------ */
/* Aggregations                                                       */
/* ------------------------------------------------------------------ */

function metricFor(id: number, date: string): Metric | undefined {
    return dailyMetrics[date]?.employees[id];
}

export function totalsFor(from: string, to: string, team: string = 'all'): Totals {
    let productive = 0;
    let idle = 0;
    let offline = 0;
    let overtimeMinutes = 0;

    for (const date of eachDateIso(from, to)) {
        for (const employee of employees) {
            if (team !== 'all' && employee.team !== team) {
                continue;
            }

            const metric = metricFor(employee.id, date);

            if (!metric) {
                continue;
            }

            productive += metric.productive;
            idle += metric.idle;
            offline += metric.offline;
            overtimeMinutes += Math.max(0, metric.productive + metric.idle - 480);
        }
    }

    const tracked = productive + idle;

    return {
        productive: Math.round((productive / 60) * 10) / 10,
        idle: Math.round((idle / 60) * 10) / 10,
        offline: Math.round((offline / 60) * 10) / 10,
        tracked: Math.round((tracked / 60) * 10) / 10,
        score: tracked > 0 ? Math.round((productive / tracked) * 1000) / 10 : 0,
        idlePct: tracked > 0 ? Math.round((idle / tracked) * 1000) / 10 : 0,
        focus: Math.round((productive / 60) * 10) / 10,
        overtime: Math.round((overtimeMinutes / 60) * 10) / 10,
    };
}

export function seriesFor(from: string, to: string, team: string = 'all'): DayPoint[] {
    return eachDateIso(from, to)
        .map((date) => {
            let productive = 0;
            let idle = 0;

            for (const employee of employees) {
                if (team !== 'all' && employee.team !== team) {
                    continue;
                }

                const metric = metricFor(employee.id, date);

                if (!metric) {
                    continue;
                }

                productive += metric.productive;
                idle += metric.idle;
            }

            const tracked = productive + idle;

            return {
                date,
                productive: Math.round((productive / 60) * 10) / 10,
                idle: Math.round((idle / 60) * 10) / 10,
                score: tracked > 0 ? Math.round((productive / tracked) * 1000) / 10 : 0,
            };
        })
        .filter((day) => day.productive > 0 || day.idle > 0);
}

export function byTeamFor(from: string, to: string): { team: TeamName; totals: Totals }[] {
    return TEAMS.map((team) => ({ team, totals: totalsFor(from, to, team) }));
}

export function byEmployeeFor(
    from: string,
    to: string,
    team: string = 'all',
): { employee: Employee; totals: Totals }[] {
    return employees
        .filter((employee) => team === 'all' || employee.team === team)
        .map((employee) => {
            let productive = 0;
            let idle = 0;
            let offline = 0;
            let overtimeMinutes = 0;

            for (const date of eachDateIso(from, to)) {
                const metric = metricFor(employee.id, date);

                if (!metric) {
                    continue;
                }

                productive += metric.productive;
                idle += metric.idle;
                offline += metric.offline;
                overtimeMinutes += Math.max(0, metric.productive + metric.idle - 480);
            }

            const tracked = productive + idle;

            return {
                employee,
                totals: {
                    productive: Math.round((productive / 60) * 10) / 10,
                    idle: Math.round((idle / 60) * 10) / 10,
                    offline: Math.round((offline / 60) * 10) / 10,
                    tracked: Math.round((tracked / 60) * 10) / 10,
                    score: tracked > 0 ? Math.round((productive / tracked) * 1000) / 10 : 0,
                    idlePct: tracked > 0 ? Math.round((idle / tracked) * 1000) / 10 : 0,
                    focus: Math.round((productive / 60) * 10) / 10,
                    overtime: Math.round((overtimeMinutes / 60) * 10) / 10,
                },
            };
        })
        .filter((row) => row.totals.tracked > 0);
}

export function byProjectFor(from: string, to: string, team: string = 'all'): { project: Project; hours: number }[] {
    const minutes: Record<number, number> = {};

    for (const date of eachDateIso(from, to)) {
        for (const employee of employees) {
            if (team !== 'all' && employee.team !== team) {
                continue;
            }

            const metric = metricFor(employee.id, date);

            if (!metric) {
                continue;
            }

            for (const [projectId, value] of Object.entries(metric.byProject)) {
                minutes[Number(projectId)] = (minutes[Number(projectId)] ?? 0) + value;
            }
        }
    }

    return projects
        .map((project) => ({
            project,
            hours: Math.round(((minutes[project.id] ?? 0) / 60) * 10) / 10,
        }))
        .filter((row) => row.hours > 0)
        .sort((a, b) => b.hours - a.hours);
}

export function previousBounds(from: string, to: string): { from: string; to: string } {
    const length = Math.round((parseIso(to).getTime() - parseIso(from).getTime()) / DAY_MS) + 1;
    const previousTo = addDaysIso(from, -1);

    return { from: addDaysIso(previousTo, -(length - 1)), to: previousTo };
}

export function trendFor(from: string, to: string, team: string = 'all'): TrendPoint[] {
    const current = seriesFor(from, to, team);
    const previous = previousBounds(from, to);
    const previousSeries = seriesFor(previous.from, previous.to, team);

    return current.map((day, index) => ({
        date: day.date,
        current: day.score,
        previous: previousSeries[index]?.score ?? 0,
    }));
}

export function heatmapFor(from: string, to: string, team: string = 'all'): HeatCell[] {
    const buckets: number[][] = Array.from({ length: 7 }, () => []);

    for (const day of seriesFor(from, to, team)) {
        const weekday = (parseIso(day.date).getDay() + 6) % 7;
        (buckets[weekday] as number[]).push(day.score);
    }

    const averages = buckets.map((values) =>
        values.length > 0 ? values.reduce((sum, value) => sum + value, 0) / values.length : 0,
    );

    const cells: HeatCell[] = [];

    for (let day = 0; day < 7; day++) {
        for (let index = 0; index < HOURS.length; index++) {
            cells.push({
                day,
                hour: HOURS[index] as number,
                value: Math.round((averages[day] ?? 0) * (HOURLY_WEIGHTS[index] ?? 0.5)),
            });
        }
    }

    return cells;
}

export function sparkFor(employeeId: number, end: string, days: number = 10): number[] {
    const values: number[] = [];

    for (let offset = -(days - 1); offset <= 0; offset++) {
        const date = addDaysIso(end, offset);
        const metric = metricFor(employeeId, date);

        if (!metric) {
            values.push(0);
            continue;
        }

        const tracked = metric.productive + metric.idle;
        values.push(tracked > 0 ? Math.round((metric.productive / tracked) * 100) : 0);
    }

    return values;
}

export function performersFor(from: string, to: string, team: string = 'all'): Performer[] {
    return byEmployeeFor(from, to, team)
        .map(({ employee, totals }) => ({
            id: employee.id,
            name: employee.name,
            team: employee.team,
            tone: employee.tone,
            score: totals.score,
            focus: totals.focus,
            idlePct: totals.idlePct,
            spark: sparkFor(employee.id, to),
        }))
        .sort((a, b) => b.score - a.score);
}

export function teamRankingFor(from: string, to: string): RankRow[] {
    return byTeamFor(from, to)
        .map(({ team, totals }) => ({
            name: team,
            value: totals.score,
            meta: `${totals.tracked}h tracked`,
        }))
        .sort((a, b) => b.value - a.value);
}

export function employeeRankingFor(from: string, to: string, team: string = 'all'): RankRow[] {
    return byEmployeeFor(from, to, team)
        .map(({ employee, totals }) => ({
            name: employee.name,
            value: totals.score,
            meta: `${totals.productive}h focus`,
        }))
        .sort((a, b) => b.value - a.value);
}

export function insightsFor(from: string, to: string, team: string = 'all'): Insight[] {
    const totals = totalsFor(from, to, team);
    const teams = byTeamFor(from, to).filter((row) => row.totals.tracked > 0);
    const people = byEmployeeFor(from, to, team);
    const bestTeam = [...teams].sort((a, b) => b.totals.score - a.totals.score)[0];
    const worstPerson = [...people].sort((a, b) => a.totals.score - b.totals.score)[0];
    const bestPerson = [...people].sort((a, b) => b.totals.score - a.totals.score)[0];
    const insights: Insight[] = [];

    if (bestTeam) {
        insights.push({
            tone: 'good',
            title: `${bestTeam.team} leads productivity`,
            body: `${bestTeam.team} is at ${bestTeam.totals.score}% over this range, ${Math.max(0, Math.round(bestTeam.totals.score - totals.score))} points above the workspace average.`,
        });
    }

    if (worstPerson) {
        insights.push({
            tone: worstPerson.totals.score < 70 ? 'bad' : 'warn',
            title: `${worstPerson.employee.name} is losing focus time`,
            body: `Idle time is ${worstPerson.totals.idlePct}% of tracked hours. A short check-in could recover roughly ${Math.round(worstPerson.totals.idle * 0.3)}h this range.`,
        });
    }

    if (totals.idlePct > 15) {
        insights.push({
            tone: 'warn',
            title: 'Idle time is above target',
            body: `Idle sits at ${totals.idlePct}% of tracked time against a 12% target. Most of it lands between 13:00 and 15:00.`,
        });
    } else {
        insights.push({
            tone: 'good',
            title: 'Idle time is inside target',
            body: `Idle is ${totals.idlePct}% of tracked time, under the 12% target for this range. Keep the current meeting cadence.`,
        });
    }

    if (bestPerson) {
        insights.push({
            tone: 'info',
            title: `${bestPerson.employee.name} keeps the streak`,
            body: `${bestPerson.employee.name} logged ${bestPerson.totals.focus}h of focus time at ${bestPerson.totals.score}% productivity, the strongest individual score in this selection.`,
        });
    }

    return insights;
}

/* ------------------------------------------------------------------ */
/* Range presets                                                      */
/* ------------------------------------------------------------------ */

export type RangeKey = 'last_7' | 'last_30' | 'this_month' | 'last_month' | 'last_90';

export const RANGE_PRESETS: { key: RangeKey; label: string }[] = [
    { key: 'last_7', label: 'Last 7 days' },
    { key: 'last_30', label: 'Last 30 days' },
    { key: 'this_month', label: 'This month' },
    { key: 'last_month', label: 'Last month' },
    { key: 'last_90', label: 'Last 90 days' },
];

export const DEFAULT_RANGE: RangeKey = 'last_30';

export function rangeBounds(key: RangeKey): { from: string; to: string } {
    switch (key) {
        case 'last_7':
            return { from: addDaysIso(TODAY_ISO, -6), to: TODAY_ISO };
        case 'this_month': {
            const first = new Date(TODAY.getFullYear(), TODAY.getMonth(), 1);

            return { from: iso(first), to: TODAY_ISO };
        }
        case 'last_month': {
            const first = new Date(TODAY.getFullYear(), TODAY.getMonth() - 1, 1);
            const last = new Date(TODAY.getFullYear(), TODAY.getMonth(), 0);

            return { from: iso(first), to: iso(last) };
        }
        case 'last_90':
            return { from: addDaysIso(TODAY_ISO, -89), to: TODAY_ISO };
        default:
            return { from: addDaysIso(TODAY_ISO, -29), to: TODAY_ISO };
    }
}

/* ------------------------------------------------------------------ */
/* Attendance                                                         */
/* ------------------------------------------------------------------ */

export function attendanceFor(date: string, team: string = 'all'): { employee: Employee; status: AttendanceStatus }[] {
    return employees
        .filter((employee) => team === 'all' || employee.team === team)
        .map((employee) => ({
            employee,
            status: attendanceStatus(employee.name, date),
        }));
}

export function monthDays(yearValue: number, monthValue: number): string[] {
    const days: string[] = [];
    const cursor = new Date(yearValue, monthValue, 1);

    while (cursor.getMonth() === monthValue) {
        days.push(iso(cursor));
        cursor.setDate(cursor.getDate() + 1);
    }

    return days;
}

export function onTimeRate(employee: Employee): number {
    const tracked = employee.attendance30.filter((status) => status !== 'leave');

    if (tracked.length === 0) {
        return 0;
    }

    const onTime = tracked.filter((status) => status === 'on-time' || status === 'remote').length;

    return Math.round((onTime / tracked.length) * 100);
}

/* ------------------------------------------------------------------ */
/* Time tracking                                                      */
/* ------------------------------------------------------------------ */

export const timesheets: Timesheet[] = [
    { id: 1, employee: 'Yuna Park', team: 'Design', week: 'Nov 30 – Dec 06', hours: 38.5, submitted: '2h ago' },
    { id: 2, employee: 'Marco Silva', team: 'Engineering', week: 'Nov 30 – Dec 06', hours: 41, submitted: '3h ago' },
    { id: 3, employee: 'Camila Reyes', team: 'Product', week: 'Nov 30 – Dec 06', hours: 36, submitted: '5h ago' },
    { id: 4, employee: 'Ethan Cole', team: 'Marketing', week: 'Nov 30 – Dec 06', hours: 39.5, submitted: '6h ago' },
    { id: 5, employee: 'Priya Nair', team: 'Operations', week: 'Nov 30 – Dec 06', hours: 40, submitted: 'Yesterday' },
    { id: 6, employee: 'Noah Berg', team: 'Engineering', week: 'Nov 30 – Dec 06', hours: 34, submitted: 'Yesterday' },
    { id: 7, employee: 'Sofia Rossi', team: 'Design', week: 'Nov 30 – Dec 06', hours: 37.5, submitted: 'Yesterday' },
    { id: 8, employee: 'Lucas Moreau', team: 'Product', week: 'Nov 30 – Dec 06', hours: 35, submitted: '2 days ago' },
    { id: 9, employee: 'Maya Chen', team: 'Marketing', week: 'Nov 30 – Dec 06', hours: 33.5, submitted: '2 days ago' },
    { id: 10, employee: 'Ines Duarte', team: 'Operations', week: 'Nov 30 – Dec 06', hours: 38, submitted: '3 days ago' },
];

export const recentEntries: TimeEntry[] = (() => {
    const rows: TimeEntry[] = [];
    let id = 1;

    for (let offset = 0; offset < 7 && rows.length < 16; offset++) {
        const date = addDaysIso(TODAY_ISO, -offset);

        for (const employee of employees) {
            const metric = metricFor(employee.id, date);

            if (!metric || metric.productive === 0) {
                continue;
            }

            const project = projects.find((item) => item.id === Number(Object.keys(metric.byProject)[0]));

            rows.push({
                id: id++,
                date,
                employee: employee.name,
                team: employee.team,
                project: project?.name ?? 'Internal ops',
                task: project ? `${project.name} sprint work` : 'Workspace maintenance',
                hours: Math.round(((metric.productive + metric.idle) / 60) * 10) / 10,
                productive: Math.round((metric.productive / 60) * 10) / 10,
                idle: Math.round((metric.idle / 60) * 10) / 10,
            });

            if (rows.length >= 16) {
                break;
            }
        }
    }

    return rows;
})();

/* ------------------------------------------------------------------ */
/* Tasks                                                              */
/* ------------------------------------------------------------------ */

export const tasks: Task[] = [
    { id: 1, title: 'Finalise Atlas component specs', project: 'Atlas redesign', assignee: 'Yuna Park', team: 'Design', status: 'in-progress', priority: 'high', due: addDaysIso(TODAY_ISO, 2), hours: 6 },
    { id: 2, title: 'Ship billing migration runbook', project: 'Billing migration', assignee: 'Oliver Grant', team: 'Engineering', status: 'review', priority: 'high', due: addDaysIso(TODAY_ISO, 1), hours: 4 },
    { id: 3, title: 'Q4 campaign landing page', project: 'Q4 campaign', assignee: 'Ethan Cole', team: 'Marketing', status: 'in-progress', priority: 'medium', due: addDaysIso(TODAY_ISO, 4), hours: 8 },
    { id: 4, title: 'Customer portal empty states', project: 'Customer portal', assignee: 'Elise Martin', team: 'Design', status: 'todo', priority: 'medium', due: addDaysIso(TODAY_ISO, 6), hours: 5 },
    { id: 5, title: 'Analytics suite performance pass', project: 'Analytics suite', assignee: 'Ravi Shah', team: 'Engineering', status: 'in-progress', priority: 'high', due: addDaysIso(TODAY_ISO, 3), hours: 10 },
    { id: 6, title: 'Support automation QA matrix', project: 'Support automation', assignee: 'Noah Berg', team: 'Engineering', status: 'todo', priority: 'low', due: addDaysIso(TODAY_ISO, 9), hours: 4 },
    { id: 7, title: 'Brand refresh art direction', project: 'Brand refresh', assignee: 'Sofia Rossi', team: 'Design', status: 'review', priority: 'medium', due: addDaysIso(TODAY_ISO, 5), hours: 7 },
    { id: 8, title: 'Mobile app v3 onboarding flow', project: 'Mobile app v3', assignee: 'Kwame Mensah', team: 'Engineering', status: 'in-progress', priority: 'high', due: addDaysIso(TODAY_ISO, 2), hours: 12 },
    { id: 9, title: 'Design system token audit', project: 'Design system', assignee: 'Ama Okafor', team: 'Design', status: 'done', priority: 'medium', due: addDaysIso(TODAY_ISO, -2), hours: 6 },
    { id: 10, title: 'Client partner quarterly review', project: 'Q4 campaign', assignee: 'Omar Haddad', team: 'Marketing', status: 'todo', priority: 'medium', due: addDaysIso(TODAY_ISO, 7), hours: 3 },
    { id: 11, title: 'API platform rate limit docs', project: 'API platform', assignee: 'Lena Fischer', team: 'Engineering', status: 'in-progress', priority: 'medium', due: addDaysIso(TODAY_ISO, 4), hours: 5 },
    { id: 12, title: 'People ops handbook update', project: 'Support automation', assignee: 'Freya Larsen', team: 'Operations', status: 'done', priority: 'low', due: addDaysIso(TODAY_ISO, -4), hours: 4 },
];

/* ------------------------------------------------------------------ */
/* Office                                                             */
/* ------------------------------------------------------------------ */

const deskOccupants = [
    'Yuna Park',
    'Ama Okafor',
    'Oliver Grant',
    'Marco Silva',
    'Camila Reyes',
    'Priya Nair',
    'Lena Fischer',
    'Sofia Rossi',
    'Ethan Cole',
    'Maya Chen',
    'Lucas Moreau',
    'Hana Sato',
    'Diego Alvarez',
    'Ravi Shah',
    'Elise Martin',
    'Omar Haddad',
];

export const desks: Desk[] = Array.from({ length: 22 }, (_, index) => {
    const zone: Desk['zone'] = index < 12 ? 'North studio' : 'South studio';
    const status: Desk['status'] = index === 0 ? 'yours' : index % 3 === 1 ? 'free' : 'taken';

    return {
        id: `${zone === 'North studio' ? 'N' : 'S'}-${String((index % 12) + 1).padStart(2, '0')}`,
        zone,
        status,
        occupant: status === 'taken' ? deskOccupants[index % deskOccupants.length] ?? 'Team member' : status === 'yours' ? 'Tomás Vidal' : null,
    };
});

export const rooms: Room[] = [
    {
        id: 1,
        name: 'North room',
        capacity: 8,
        floor: 'Floor 2',
        bookings: [
            { start: 9, end: 10, title: 'Design critique', tone: 'peach' },
            { start: 11, end: 12, title: 'Atlas sync', tone: 'teal' },
            { start: 14, end: 15.5, title: 'Client call', tone: 'sky' },
        ],
    },
    {
        id: 2,
        name: 'South room',
        capacity: 6,
        floor: 'Floor 2',
        bookings: [
            { start: 10, end: 11, title: 'Sprint planning', tone: 'moss' },
            { start: 13, end: 14, title: '1:1 with Yuna', tone: 'sand' },
        ],
    },
    {
        id: 3,
        name: 'The Library',
        capacity: 4,
        floor: 'Floor 3',
        bookings: [
            { start: 9.5, end: 10.5, title: 'Research readout', tone: 'clay' },
            { start: 15, end: 16, title: 'Interview loop', tone: 'slate' },
        ],
    },
    {
        id: 4,
        name: 'Focus booth',
        capacity: 2,
        floor: 'Floor 3',
        bookings: [{ start: 12, end: 13, title: 'Deep work', tone: 'moss' }],
    },
];

export const equipment: Equipment[] = [
    { id: 1, name: 'MacBook Pro 16"', kind: 'Laptop', status: 'in-use', assignedTo: 'Yuna Park', serial: 'HR-1024' },
    { id: 2, name: 'Dell UltraSharp 27"', kind: 'Monitor', status: 'available', assignedTo: null, serial: 'HR-1099' },
    { id: 3, name: 'Logitech MX Master 3S', kind: 'Mouse', status: 'available', assignedTo: null, serial: 'HR-1130' },
    { id: 4, name: 'Keychron Q1', kind: 'Keyboard', status: 'in-use', assignedTo: 'Marco Silva', serial: 'HR-1151' },
    { id: 5, name: 'Sony WH-1000XM5', kind: 'Headset', status: 'in-use', assignedTo: 'Maya Chen', serial: 'HR-1172' },
    { id: 6, name: 'iPad Pro 11"', kind: 'Tablet', status: 'maintenance', assignedTo: null, serial: 'HR-1188' },
    { id: 7, name: 'Elgato Stream Deck', kind: 'Accessory', status: 'available', assignedTo: null, serial: 'HR-1201' },
    { id: 8, name: 'Studio mic', kind: 'Audio', status: 'in-use', assignedTo: 'Ethan Cole', serial: 'HR-1214' },
];

/* ------------------------------------------------------------------ */
/* Notifications + current user                                       */
/* ------------------------------------------------------------------ */

export const notifications: Notification[] = [
    { id: 1, title: '10 timesheets waiting', body: 'Design and Engineering submitted new hours.', time: '12m ago', tone: 'warn', unread: true },
    { id: 2, title: 'Q4 campaign is at 90% budget', body: 'Logged hours are close to the approved budget.', time: '1h ago', tone: 'warn', unread: true },
    { id: 3, title: 'Yuna Park requested leave', body: 'Vacation · 5 working days starting soon.', time: '3h ago', tone: 'info', unread: false },
];

export const currentUser = {
    name: 'Tomás Vidal',
    initials: 'TV',
    role: 'Admin · Manager',
    team: 'Operations' as TeamName,
    tone: 'peach' as AvatarTone,
    email: 'tomas@horalo.app',
};

export const teamMembersNow = employees.filter((employee) => employee.status === 'working').length;

/* ------------------------------------------------------------------ */
/* Export helpers                                                     */
/* ------------------------------------------------------------------ */

export type ExportDataset = 'time_entries' | 'attendance' | 'leave' | 'tasks';

export function exportRows(
    dataset: ExportDataset,
    from: string,
    to: string,
    team: string,
): Record<string, string | number>[] {
    if (dataset === 'tasks') {
        return tasks
            .filter((task) => team === 'all' || task.team === team)
            .map((task) => ({
                Task: task.title,
                Project: task.project,
                Assignee: task.assignee,
                Team: task.team,
                Status: task.status,
                Priority: task.priority,
                Due: task.due,
                Hours: task.hours,
            }));
    }

    if (dataset === 'leave') {
        return leaveRequests
            .filter((leave) => team === 'all' || leave.team === team)
            .filter((leave) => leave.from <= to && leave.to >= from)
            .map((leave) => ({
                Employee: leave.employee,
                Team: leave.team,
                Kind: leave.kind,
                First: leave.from,
                Last: leave.to,
                Days: leave.days,
                Status: leave.status,
            }));
    }

    if (dataset === 'attendance') {
        const rows: Record<string, string | number>[] = [];

        for (const date of eachDateIso(from, to)) {
            for (const { employee, status } of attendanceFor(date, team)) {
                rows.push({
                    Date: date,
                    Employee: employee.name,
                    Team: employee.team,
                    Status: status,
                });
            }
        }

        return rows;
    }

    const rows: Record<string, string | number>[] = [];

    for (const date of eachDateIso(from, to)) {
        for (const employee of employees) {
            if (team !== 'all' && employee.team !== team) {
                continue;
            }

            const metric = metricFor(employee.id, date);

            if (!metric || metric.productive === 0) {
                continue;
            }

            const project = projects.find(
                (item) => item.id === Number(Object.keys(metric.byProject)[0]),
            );

            rows.push({
                Date: date,
                Employee: employee.name,
                Team: employee.team,
                Project: project?.name ?? 'Internal ops',
                Productive: Math.round((metric.productive / 60) * 10) / 10,
                Idle: Math.round((metric.idle / 60) * 10) / 10,
                Offline: Math.round((metric.offline / 60) * 10) / 10,
            });
        }
    }

    return rows;
}

/* ------------------------------------------------------------------ */
/* Misc labels                                                        */
/* ------------------------------------------------------------------ */

export function scoreTone(score: number): 'good' | 'warn' | 'bad' {
    if (score >= 85) {
        return 'good';
    }

    if (score >= 70) {
        return 'warn';
    }

    return 'bad';
}

export const statusLabel: Record<EmployeeStatus, string> = {
    working: 'Working',
    meeting: 'In meeting',
    break: 'On break',
    offline: 'Offline',
};
