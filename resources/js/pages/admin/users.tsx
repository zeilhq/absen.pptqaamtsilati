import { Head } from '@inertiajs/react';
import { Users } from 'lucide-react';
import type { User } from '@/types';

type UserRow = Pick<
    User,
    'id' | 'name' | 'email' | 'role' | 'team' | 'job_title' | 'email_verified_at' | 'created_at'
>;

export default function AdminUsers({ users }: { users: UserRow[] }) {
    return (
        <>
            <Head title="Manajemen Pengguna" />

            <div className="h-phead">
                <div>
                    <h1>Manajemen Pengguna</h1>
                    <p>{users.length} akun di workspace ini</p>
                </div>
            </div>

            <section className="h-card">
                <div className="h-chead">
                    <div>
                        <h2>
                            <Users
                                size={17}
                                className="mr-2 inline align-[-2px]"
                            />
                            Semua pengguna
                        </h2>
                        <p>Read-only · role dan status verifikasi</p>
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="h-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Team</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                            </tr>
                        </thead>
                        <tbody>
                            {users.map((user) => (
                                <tr key={user.id}>
                                    <td>
                                        <div>
                                            <b>{user.name}</b>
                                            <div className="text-xs text-[var(--h-muted)]">
                                                {user.job_title ?? '—'}
                                            </div>
                                        </div>
                                    </td>
                                    <td>{user.email}</td>
                                    <td>{user.team ?? '—'}</td>
                                    <td>
                                        <span
                                            className={`h-pill${user.role === 'admin' ? ' h-pill--good' : ''}`}
                                        >
                                            {user.role}
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            className={`h-pill${user.email_verified_at ? ' h-pill--good' : ' h-pill--warn'}`}
                                        >
                                            {user.email_verified_at
                                                ? 'Terverifikasi'
                                                : 'Belum verifikasi'}
                                        </span>
                                    </td>
                                    <td>
                                        {new Date(
                                            user.created_at,
                                        ).toLocaleDateString('id-ID')}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}
