import { Head } from '@inertiajs/react';
import {
    Armchair,
    CalendarClock,
    DoorOpen,
    Map,
    Plus,
    Wrench,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Avatar } from '@/components/horalo/avatar';
import { DataTable } from '@/components/horalo/data-table';
import type { Column } from '@/components/horalo/data-table';
import { EmptyState } from '@/components/horalo/empty-state';
import { PageHeader } from '@/components/horalo/page-header';
import { StatCard } from '@/components/horalo/stat-card';
import { Tabs, useTab } from '@/components/horalo/tabs';
import { undoToast } from '@/components/horalo/toast';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    currentUser,
    desks as seedDesks,
    employeeByName,
    equipment as seedEquipment,
    rooms,
} from '@/data/horalo-mock';
import { useHoraloFilters } from '@/lib/horalo-filters';
import type { Desk, Equipment } from '@/types';

type ZoneFilter = 'All zones' | Desk['zone'];
type FloorFilter = 'All floors' | 'Floor 2' | 'Floor 3';

const ZONES: ZoneFilter[] = ['All zones', 'North studio', 'South studio'];
const FLOORS: FloorFilter[] = ['All floors', 'Floor 2', 'Floor 3'];
const ROOM_HOURS = Array.from({ length: 10 }, (_, index) => index + 9);

const EQUIPMENT_TONE: Record<Equipment['status'], string> = {
    available: 'good',
    'in-use': 'info',
    maintenance: 'warn',
};

const EQUIPMENT_LABEL: Record<Equipment['status'], string> = {
    available: 'Available',
    'in-use': 'In use',
    maintenance: 'Maintenance',
};

function hourLabel(value: number): string {
    return `${String(Math.floor(value)).padStart(2, '0')}:${value % 1 === 0 ? '00' : '30'}`;
}

export default function Office() {
    const [tab, setTab] = useTab('desks', ['desks', 'rooms', 'equipment']);
    const [deskState, setDeskState] = useState<Desk[]>(seedDesks);
    const [zone, setZone] = useState<ZoneFilter>('All zones');
    const [floor, setFloor] = useState<FloorFilter>('All floors');
    const [gear, setGear] = useState<Equipment[]>(seedEquipment);
    const { query } = useHoraloFilters();
    const needle = query.trim().toLowerCase();
    const matches = (value: string): boolean =>
        !needle || value.toLowerCase().includes(needle);

    const occupied = deskState.filter((desk) => desk.status !== 'free').length;

    const bookDesk = (desk: Desk): void => {
        if (desk.status === 'taken') {
            toast(
                `Desk ${desk.id} occupied by ${desk.occupant ?? 'a teammate'}`,
            );

            return;
        }

        if (desk.status === 'yours') {
            toast(`Desk ${desk.id} is already yours`);

            return;
        }

        const previous = desk;
        setDeskState((current) =>
            current.map((item) =>
                item.id === desk.id
                    ? {
                          ...item,
                          status: 'yours' as const,
                          occupant: currentUser.name,
                      }
                    : item,
            ),
        );
        undoToast(`Desk ${desk.id} booked for today`, () =>
            setDeskState((current) =>
                current.map((item) => (item.id === desk.id ? previous : item)),
            ),
        );
    };

    const assign = (item: Equipment): void => {
        setGear((current) =>
            current.map((row) =>
                row.id === item.id
                    ? {
                          ...row,
                          status: 'in-use' as const,
                          assignedTo: currentUser.name,
                      }
                    : row,
            ),
        );
        toast(`${item.name} assigned to ${currentUser.name}`);
    };

    const release = (item: Equipment): void => {
        setGear((current) =>
            current.map((row) =>
                row.id === item.id
                    ? { ...row, status: 'available' as const, assignedTo: null }
                    : row,
            ),
        );
        toast(`${item.name} returned to inventory`);
    };

    const visibleRooms = rooms.filter(
        (room) =>
            (floor === 'All floors' || room.floor === floor) &&
            matches(room.name),
    );
    const bookedToday = visibleRooms.reduce(
        (sum, room) => sum + room.bookings.length,
        0,
    );
    const now = new Date();
    const hourNow = now.getHours() + now.getMinutes() / 60;
    const availableNow = visibleRooms.filter(
        (room) =>
            !room.bookings.some(
                (booking) => booking.start <= hourNow && booking.end > hourNow,
            ),
    ).length;

    const equipmentCounts = {
        available: gear.filter((item) => item.status === 'available').length,
        inUse: gear.filter((item) => item.status === 'in-use').length,
        maintenance: gear.filter((item) => item.status === 'maintenance')
            .length,
    };

    const equipmentColumns: Column<Equipment>[] = [
        {
            key: 'name',
            header: 'Name',
            render: (item) => <b style={{ fontSize: 12.5 }}>{item.name}</b>,
        },
        {
            key: 'kind',
            header: 'Kind',
            render: (item) => <span className="h-muted">{item.kind}</span>,
        },
        {
            key: 'serial',
            header: 'Serial',
            render: (item) => (
                <span className="h-mono h-muted" style={{ fontSize: 11 }}>
                    {item.serial}
                </span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            render: (item) => (
                <span
                    className={`h-pill h-pill--${EQUIPMENT_TONE[item.status]}`}
                >
                    {EQUIPMENT_LABEL[item.status]}
                </span>
            ),
        },
        {
            key: 'assignedTo',
            header: 'Assigned to',
            render: (item) =>
                item.assignedTo ? (
                    <span className="h-cell">
                        <Avatar
                            name={item.assignedTo}
                            size="sm"
                            tone={
                                employeeByName(item.assignedTo)?.tone ?? 'slate'
                            }
                        />
                        <span style={{ fontSize: 12 }}>{item.assignedTo}</span>
                    </span>
                ) : (
                    <span className="h-muted">—</span>
                ),
        },
        {
            key: 'actions',
            header: 'Actions',
            align: 'right',
            render: (item) =>
                item.assignedTo ? (
                    <button
                        type="button"
                        className="h-btn h-btn--sm h-btn--ghost"
                        onClick={() => release(item)}
                    >
                        Return
                    </button>
                ) : (
                    <button
                        type="button"
                        className="h-btn h-btn--sm h-btn--ghost"
                        onClick={() => assign(item)}
                    >
                        Assign
                    </button>
                ),
        },
    ];

    return (
        <>
            <Head title="Office Management" />

            <PageTransition>
                <PageHeader
                    title="Office Management"
                    subtitle={`${occupied} of ${deskState.length} desks taken · ${rooms.length} rooms`}
                    actions={
                        <>
                            <button
                                type="button"
                                className="h-btn"
                                onClick={() => toast('Floor plan opened')}
                            >
                                <Map />
                                Floor plan
                            </button>
                            <button
                                type="button"
                                className="h-btn h-btn--primary"
                                onClick={() =>
                                    toast(
                                        'Pick a free desk below to book it for today',
                                    )
                                }
                            >
                                <Plus />
                                Book a desk
                            </button>
                        </>
                    }
                />

                <Tabs
                    ariaLabel="Office views"
                    value={tab}
                    onChange={setTab}
                    items={[
                        { value: 'desks', label: 'Desks' },
                        { value: 'rooms', label: 'Rooms' },
                        { value: 'equipment', label: 'Equipment' },
                    ]}
                />

                {tab === 'desks' && (
                    <>
                        <div
                            className="h-seg"
                            role="group"
                            aria-label="Filter desks by zone"
                        >
                            {ZONES.map((item) => (
                                <button
                                    key={item}
                                    type="button"
                                    aria-pressed={zone === item}
                                    onClick={() => setZone(item)}
                                >
                                    {item}
                                </button>
                            ))}
                        </div>

                        <section className="h-card" style={{ marginTop: 16 }}>
                            <div className="h-chead">
                                <div>
                                    <h2>Desks occupied</h2>
                                    <p>Live view for today</p>
                                </div>
                            </div>

                            <span className="h-stat__value">
                                {occupied}
                                <small>of {deskState.length}</small>
                            </span>

                            <div
                                className="h-bar__track"
                                style={{ height: 10, marginTop: 12 }}
                            >
                                <i
                                    className="h-bar__fill"
                                    style={{
                                        transform: `scaleX(${occupied / deskState.length})`,
                                    }}
                                />
                            </div>

                            <ul className="h-legend" style={{ marginTop: 12 }}>
                                <li>
                                    <i
                                        className="h-dot"
                                        style={{ background: 'var(--h-info)' }}
                                    />
                                    Free
                                </li>
                                <li>
                                    <i
                                        className="h-dot"
                                        style={{ background: 'var(--h-muted)' }}
                                    />
                                    Taken
                                </li>
                                <li>
                                    <i
                                        className="h-dot"
                                        style={{ background: 'var(--h-ink)' }}
                                    />
                                    Yours
                                </li>
                            </ul>
                        </section>

                        {(['North studio', 'South studio'] as const)
                            .filter(
                                (item) => zone === 'All zones' || zone === item,
                            )
                            .map((item) => {
                                const zoneDesks = deskState.filter(
                                    (desk) =>
                                        desk.zone === item &&
                                        matches(
                                            `${desk.id} ${desk.occupant ?? ''}`,
                                        ),
                                );
                                const free = zoneDesks.filter(
                                    (desk) => desk.status === 'free',
                                ).length;

                                return (
                                    <div
                                        key={item}
                                        className="h-floor"
                                        style={{ marginTop: 14 }}
                                    >
                                        <div className="h-floor__head">
                                            <b>{item}</b>
                                            <span className="h-pill h-pill--muted">
                                                {free} free
                                            </span>
                                        </div>

                                        <div className="h-floor__grid">
                                            {zoneDesks.map((desk) => (
                                                <button
                                                    key={desk.id}
                                                    type="button"
                                                    className={`h-desk${desk.status === 'taken' ? ' h-desk--taken' : ''}${desk.status === 'yours' ? ' h-desk--yours' : ''}`}
                                                    onClick={() =>
                                                        bookDesk(desk)
                                                    }
                                                    aria-label={`Desk ${desk.id}: ${
                                                        desk.status === 'free'
                                                            ? 'free'
                                                            : (desk.occupant ??
                                                              'taken')
                                                    }`}
                                                >
                                                    <b>{desk.id}</b>
                                                    <small>
                                                        {desk.status === 'free'
                                                            ? 'Free'
                                                            : (desk.occupant ??
                                                              'Taken')}
                                                    </small>
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                );
                            })}
                    </>
                )}

                {tab === 'rooms' && (
                    <>
                        <div
                            className="h-seg"
                            role="group"
                            aria-label="Filter rooms by floor"
                        >
                            {FLOORS.map((item) => (
                                <button
                                    key={item}
                                    type="button"
                                    aria-pressed={floor === item}
                                    onClick={() => setFloor(item)}
                                >
                                    {item}
                                </button>
                            ))}
                        </div>

                        <div
                            className="h-grid h-grid-3"
                            style={{ marginTop: 16 }}
                        >
                            <StatCard
                                label="Booked today"
                                value={bookedToday}
                                icon={CalendarClock}
                                hint="Sessions on the calendar"
                            />
                            <StatCard
                                label="Available now"
                                value={availableNow}
                                icon={DoorOpen}
                                hint="No meeting in progress"
                            />
                            <StatCard
                                label="Rooms"
                                value={visibleRooms.length}
                                icon={Map}
                                hint="In the selected floor"
                            />
                        </div>

                        {visibleRooms.length === 0 ? (
                            <section
                                className="h-card"
                                style={{ marginTop: 16 }}
                            >
                                <EmptyState
                                    title="No rooms on this floor"
                                    description="Try another floor filter."
                                />
                            </section>
                        ) : (
                            <div
                                className="h-grid h-grid-2"
                                style={{ marginTop: 16 }}
                            >
                                {visibleRooms.map((room) => (
                                    <section key={room.id} className="h-card">
                                        <div
                                            className="h-chead"
                                            style={{ marginBottom: 12 }}
                                        >
                                            <div>
                                                <h2>{room.name}</h2>
                                                <p>
                                                    {room.floor} ·{' '}
                                                    {room.capacity} seats
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                className="h-btn h-btn--sm h-btn--ghost"
                                                onClick={() =>
                                                    toast(
                                                        `Booking started for ${room.name}`,
                                                    )
                                                }
                                            >
                                                Book room
                                            </button>
                                        </div>

                                        <div className="h-timeline">
                                            <div className="h-timeline__row">
                                                <div className="h-timeline__name">
                                                    <b>Today</b>
                                                    <small>09:00 – 18:00</small>
                                                </div>
                                                <div className="h-timeline__track">
                                                    {room.bookings.map(
                                                        (booking, index) => (
                                                            <div
                                                                key={`${booking.title}-${index}`}
                                                                className="h-timeline__block"
                                                                title={`${booking.title} · ${hourLabel(
                                                                    booking.start,
                                                                )}–${hourLabel(
                                                                    booking.end,
                                                                )}`}
                                                                style={{
                                                                    left: `${
                                                                        ((booking.start -
                                                                            8) /
                                                                            10) *
                                                                        100
                                                                    }%`,
                                                                    width: `${
                                                                        ((booking.end -
                                                                            booking.start) /
                                                                            10) *
                                                                        100
                                                                    }%`,
                                                                    background: `color-mix(in srgb, var(--h-${booking.tone}) 32%, transparent)`,
                                                                    color: 'var(--h-ink)',
                                                                }}
                                                            >
                                                                {booking.title}
                                                            </div>
                                                        ),
                                                    )}
                                                </div>
                                            </div>

                                            <div
                                                className="h-timeline__hours"
                                                aria-hidden="true"
                                            >
                                                <span />
                                                {ROOM_HOURS.map((hour) => (
                                                    <span
                                                        key={hour}
                                                        style={{
                                                            textAlign: 'center',
                                                        }}
                                                    >
                                                        {hour}
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    </section>
                                ))}
                            </div>
                        )}
                    </>
                )}

                {tab === 'equipment' && (
                    <>
                        <div className="h-grid h-grid-3">
                            <StatCard
                                label="Available"
                                value={equipmentCounts.available}
                                icon={Armchair}
                                hint="Ready to assign"
                            />
                            <StatCard
                                label="In use"
                                value={equipmentCounts.inUse}
                                icon={DoorOpen}
                                hint="With a team member"
                            />
                            <StatCard
                                label="Maintenance"
                                value={equipmentCounts.maintenance}
                                icon={Wrench}
                                hint="Out of rotation"
                            />
                        </div>

                        <section className="h-card" style={{ marginTop: 16 }}>
                            <div className="h-chead">
                                <div>
                                    <h2>Equipment</h2>
                                    <p>
                                        Assign gear to the current user or
                                        return it
                                    </p>
                                </div>
                            </div>

                            <DataTable
                                columns={equipmentColumns}
                                rows={gear.filter((item) =>
                                    matches(
                                        `${item.name} ${item.kind} ${item.serial} ${item.assignedTo ?? ''}`,
                                    ),
                                )}
                                rowKey={(item) => item.id}
                                empty={
                                    <EmptyState
                                        title="No equipment"
                                        description="Nothing in the inventory yet."
                                    />
                                }
                            />
                        </section>
                    </>
                )}
            </PageTransition>
        </>
    );
}
