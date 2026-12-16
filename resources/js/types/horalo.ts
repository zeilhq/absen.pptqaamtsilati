export type TeamName =
    | 'Design'
    | 'Engineering'
    | 'Product'
    | 'Marketing'
    | 'Operations';

export type AvatarTone =
    | 'peach'
    | 'clay'
    | 'sand'
    | 'moss'
    | 'teal'
    | 'sky'
    | 'slate';

export type EmployeeStatus = 'working' | 'meeting' | 'break' | 'offline';

export type AttendanceStatus =
    | 'on-time'
    | 'late'
    | 'leave'
    | 'remote'
    | 'absent';

export type Employee = {
    id: number;
    name: string;
    initials: string;
    role: string;
    team: TeamName;
    location: string;
    status: EmployeeStatus;
    tone: AvatarTone;
    email: string;
    phone: string;
    manager: string;
    startDate: string;
    weeklyHours: number;
    /** Hours logged per weekday, Monday first. */
    weekly: number[];
    /** Attendance for the last 30 days, oldest first. */
    attendance30: AttendanceStatus[];
    todayHours: number;
    rangeHours: number;
};

export type Project = {
    id: number;
    name: string;
    client: string;
    team: TeamName;
    budget: number;
    logged: number;
    status: 'active' | 'completed';
    runsOut: string;
};

export type Task = {
    id: number;
    title: string;
    project: string;
    assignee: string;
    team: TeamName;
    status: 'todo' | 'in-progress' | 'review' | 'done';
    priority: 'low' | 'medium' | 'high';
    due: string;
    hours: number;
};

export type TimeEntry = {
    id: number;
    date: string;
    employee: string;
    team: TeamName;
    project: string;
    task: string;
    hours: number;
    productive: number;
    idle: number;
};

export type Timesheet = {
    id: number;
    employee: string;
    team: TeamName;
    week: string;
    hours: number;
    submitted: string;
};

export type DayPoint = {
    date: string;
    productive: number;
    idle: number;
    score: number;
};

export type TrendPoint = {
    date: string;
    current: number;
    previous: number;
};

export type Totals = {
    productive: number;
    idle: number;
    offline: number;
    tracked: number;
    score: number;
    idlePct: number;
    focus: number;
    overtime: number;
};

export type RankRow = {
    name: string;
    value: number;
    meta: string;
};

export type HeatCell = {
    day: number;
    hour: number;
    value: number;
};

export type Performer = {
    id: number;
    name: string;
    team: TeamName;
    tone: AvatarTone;
    score: number;
    focus: number;
    idlePct: number;
    spark: number[];
};

export type InsightTone = 'good' | 'warn' | 'bad' | 'info';

export type Insight = {
    tone: InsightTone;
    title: string;
    body: string;
};

export type Desk = {
    id: string;
    zone: 'North studio' | 'South studio';
    status: 'free' | 'taken' | 'yours';
    occupant: string | null;
};

export type Room = {
    id: number;
    name: string;
    capacity: number;
    floor: string;
    bookings: { start: number; end: number; title: string; tone: AvatarTone }[];
};

export type Equipment = {
    id: number;
    name: string;
    kind: string;
    status: 'available' | 'in-use' | 'maintenance';
    assignedTo: string | null;
    serial: string;
};

export type LeaveKind = 'Vacation' | 'Sick' | 'Remote' | 'Personal';

export type LeaveRequest = {
    id: number;
    employee: string;
    team: TeamName;
    tone: AvatarTone;
    kind: LeaveKind;
    from: string;
    to: string;
    days: number;
    status: 'pending' | 'approved';
    note: string;
};

export type Holiday = {
    date: string;
    name: string;
};

export type Notification = {
    id: number;
    title: string;
    body: string;
    time: string;
    tone: 'info' | 'good' | 'warn';
    unread: boolean;
};
