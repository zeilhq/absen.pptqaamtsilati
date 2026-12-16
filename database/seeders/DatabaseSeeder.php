<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin',
            'role' => UserRole::Admin,
            'team' => 'Operations',
            'job_title' => 'Workspace Admin',
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        User::query()->firstOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'role' => UserRole::User,
            'team' => 'Design',
            'job_title' => 'Designer',
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        $staff = [
            ['Yuna Park', 'yuna@example.com', 'Design', 'Product Designer'],
            ['Ama Okafor', 'ama@example.com', 'Design', 'Design Lead'],
            ['Oliver Grant', 'oliver@example.com', 'Engineering', 'Systems Engineer'],
            ['Marco Silva', 'marco@example.com', 'Engineering', 'Frontend Engineer'],
            ['Camila Reyes', 'camila@example.com', 'Product', 'Product Manager'],
            ['Tomás Vidal', 'tomas@example.com', 'Marketing', 'Client Partner'],
            ['Priya Nair', 'priya@example.com', 'Operations', 'Ops Manager'],
            ['Noah Berg', 'noah@example.com', 'Engineering', 'QA Engineer'],
        ];

        foreach ($staff as [$name, $email, $team, $jobTitle]) {
            User::query()->firstOrCreate(['email' => $email], [
                'name' => $name,
                'role' => UserRole::User,
                'team' => $team,
                'job_title' => $jobTitle,
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
        }

        mt_srand(2026);

        $rows = [];
        $users = User::query()->pluck('id');

        for ($daysAgo = 90; $daysAgo >= 0; $daysAgo--) {
            $date = now()->subDays($daysAgo)->startOfDay();

            if ($date->isWeekend()) {
                continue;
            }

            foreach ($users as $userId) {
                $rows[] = [
                    'user_id' => $userId,
                    'date' => $date->toDateString(),
                    'productive_minutes' => mt_rand(240, 420),
                    'idle_minutes' => mt_rand(30, 120),
                    'offline_minutes' => mt_rand(0, 60),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        TimeEntry::query()->insertOrIgnore($rows);
    }
}
