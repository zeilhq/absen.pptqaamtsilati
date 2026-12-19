<?php

namespace Database\Seeders;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Enums\TelegramDeliveryMode;
use App\Enums\TelegramEventType;
use App\Enums\TelegramLogStatus;
use App\Enums\UserRole;
use App\Enums\WaEventType;
use App\Enums\WaNotificationStatus;
use App\Models\AcademicGroup;
use App\Models\AcademicGroupTeacher;
use App\Models\AcademicLevel;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentPromotion;
use App\Models\StudentTest;
use App\Models\SupervisorNote;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\TelegramNotificationLog;
use App\Models\TelegramSetting;
use App\Models\User;
use App\Models\WaNotificationLog;
use App\Services\EffectiveSchedule;
use App\Support\Fmt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261217);

        $password = Hash::make('password');

        $admin = User::query()->create([
            'name' => 'Admin PPTQA',
            'username' => 'admin',
            'email' => 'admin@pptqa.test',
            'role' => UserRole::Admin,
            'is_active' => true,
            'password' => $password,
        ]);

        $supervisor = User::query()->create([
            'name' => 'Ustadz Hasan (Supervisor)',
            'username' => 'supervisor',
            'email' => 'supervisor@pptqa.test',
            'role' => UserRole::Supervisor,
            'is_active' => true,
            'wa_number' => '6281234567890',
            'password' => $password,
        ]);

        $supervisor2 = User::query()->create([
            'name' => 'Ustadzah Laila (Supervisor)',
            'username' => 'supervisor2',
            'email' => 'supervisor2@pptqa.test',
            'role' => UserRole::Supervisor,
            'is_active' => true,
            'wa_number' => '6281298765432',
            'password' => $password,
        ]);

        $akademik = User::query()->create([
            'name' => 'Ustadzah Aminah (Akademik)',
            'username' => 'akademik',
            'email' => 'akademik@pptqa.test',
            'role' => UserRole::Akademik,
            'is_active' => true,
            'wa_number' => '6281300000001',
            'position' => 'Ketua Akademik',
            'division' => 'Yanbu\'a',
            'address' => 'Asrama PPTQA, Blok A',
            'password' => $password,
        ]);

        $akademik2 = User::query()->create([
            'name' => 'Ustadz Fikri (Akademik)',
            'username' => 'akademik2',
            'email' => 'akademik2@pptqa.test',
            'role' => UserRole::Akademik,
            'is_active' => true,
            'wa_number' => '6281300000002',
            'position' => 'Ketua Akademik',
            'division' => 'Amtsilati',
            'address' => 'Asrama PPTQA, Blok B',
            'password' => $password,
        ]);

        $akademik3 = User::query()->create([
            'name' => 'Ustadzah Salma (Akademik)',
            'username' => 'akademik3',
            'email' => 'akademik3@pptqa.test',
            'role' => UserRole::Akademik,
            'is_active' => true,
            'wa_number' => '6281300000003',
            'position' => 'Ketua Akademik',
            'division' => 'Taqiyyah',
            'address' => 'Asrama PPTQA, Blok C',
            'password' => $password,
        ]);

        $akademik4 = User::query()->create([
            'name' => 'Ustadz Zaid (Akademik)',
            'username' => 'akademik4',
            'email' => 'akademik4@pptqa.test',
            'role' => UserRole::Akademik,
            'is_active' => true,
            'wa_number' => '6281300000004',
            'position' => 'Ketua Akademik',
            'division' => 'Halaqoh Qur\'an',
            'address' => 'Asrama PPTQA, Blok D',
            'password' => $password,
        ]);

        $pengajar1 = User::query()->create([
            'name' => 'Ustadz Ahmad Fauzan',
            'username' => 'pengajar1',
            'email' => 'pengajar1@pptqa.test',
            'role' => UserRole::Pengajar,
            'is_active' => true,
            'wa_number' => '6281400000001',
            'position' => 'Pengajar',
            'division' => 'Yanbu\'a',
            'address' => 'Jl. Pesantren No. 1',
            'password' => $password,
        ]);

        $pengajar2 = User::query()->create([
            'name' => 'Ustadzah Siti Aisyah',
            'username' => 'pengajar2',
            'email' => 'pengajar2@pptqa.test',
            'role' => UserRole::Pengajar,
            'is_active' => true,
            'wa_number' => '6281400000002',
            'position' => 'Pengajar',
            'division' => 'Amtsilati',
            'address' => 'Jl. Pesantren No. 2',
            'password' => $password,
        ]);

        $pengajar3 = User::query()->create([
            'name' => 'Ustadz Muhammad Rizki',
            'username' => 'pengajar3',
            'email' => 'pengajar3@pptqa.test',
            'role' => UserRole::Pengajar,
            'is_active' => true,
            'position' => 'Pengajar',
            'division' => 'Taqiyyah',
            'address' => 'Jl. Pesantren No. 3',
            'password' => $password,
        ]);

        $pengajar4 = User::query()->create([
            'name' => 'Ustadzah Nurul Hidayah',
            'username' => 'pengajar4',
            'email' => 'pengajar4@pptqa.test',
            'role' => UserRole::Pengajar,
            'is_active' => true,
            'position' => 'Pengajar',
            'division' => 'Halaqoh Qur\'an',
            'address' => 'Jl. Pesantren No. 4',
            'password' => $password,
        ]);

        $teachers = [$pengajar1, $pengajar2, $pengajar3, $pengajar4];

        $groupYanbu = AcademicGroup::query()->create([
            'name' => 'Yanbu\'a',
            'code' => 'yanbu',
            'description' => 'Pembelajaran dasar membaca Al-Qur\'an metode Yanbu\'a.',
            'leader_id' => $akademik->id,
            'sort_order' => 1,
        ]);
        $groupAmtsilati = AcademicGroup::query()->create([
            'name' => 'Amtsilati',
            'code' => 'amtsilati',
            'description' => 'Program cepat membaca kitab kuning.',
            'leader_id' => $akademik2->id,
            'sort_order' => 2,
        ]);
        $groupTaqiyyah = AcademicGroup::query()->create([
            'name' => 'Taqiyyah',
            'code' => 'taqiyyah',
            'description' => 'Pendalaman tajwid dan hafalan.',
            'leader_id' => $akademik3->id,
            'sort_order' => 3,
        ]);
        $groupQuran = AcademicGroup::query()->create([
            'name' => 'Halaqoh Qur\'an',
            'code' => 'quran',
            'description' => 'Halaqoh tahfidz dan tadabbur Al-Qur\'an.',
            'leader_id' => $akademik4->id,
            'sort_order' => 4,
        ]);

        $levelsByGroup = [
            $groupYanbu->id => ['Jilid 1', 'Jilid 2', 'Jilid 3', 'Jilid 4', 'Jilid 5', 'Jilid 6', 'Jilid 7', 'Tes Akhir'],
            $groupAmtsilati->id => ['Amtsilati 1', 'Amtsilati 2', 'Amtsilati 3'],
            $groupTaqiyyah->id => ['Taqiyyah 1', 'Taqiyyah 2', 'Taqiyyah 3'],
            $groupQuran->id => ['Halaqoh 1', 'Halaqoh 2', 'Halaqoh 3'],
        ];

        $levelModels = [];
        foreach ($levelsByGroup as $academicId => $names) {
            foreach ($names as $index => $levelName) {
                $levelModels[$academicId][] = AcademicLevel::query()->create([
                    'academic_group_id' => $academicId,
                    'name' => $levelName,
                    'order' => $index + 1,
                ]);
            }
        }

        $memberships = [
            [$groupYanbu, $akademik, true],
            [$groupAmtsilati, $akademik2, true],
            [$groupTaqiyyah, $akademik3, true],
            [$groupQuran, $akademik4, true],
            [$groupYanbu, $pengajar1, true],
            [$groupAmtsilati, $pengajar2, true],
            [$groupTaqiyyah, $pengajar3, true],
            [$groupQuran, $pengajar4, true],
        ];

        foreach ($memberships as [$group, $teacher, $isOwn]) {
            AcademicGroupTeacher::query()->create([
                'academic_group_id' => $group->id,
                'teacher_id' => $teacher->id,
                'is_own_group' => $isOwn,
            ]);
        }

        $teachingGroups = [
            ['Halaqah Yanbu\'a 1', $groupYanbu, $pengajar1, 0],
            ['Halaqah Amtsilati 1', $groupAmtsilati, $pengajar2, 0],
            ['Halaqah Taqiyyah 1', $groupTaqiyyah, $pengajar3, 0],
            ['Halaqah Qur\'an 1', $groupQuran, $pengajar4, 0],
        ];

        $studentNames = [
            'Abdullah Azzam', 'Fatimah Azzahra', 'Muhammad Alif', 'Khadijah Salsabila', 'Yusuf Hidayat',
            'Aisyah Putri', 'Ibrahim Malik', 'Maryam Hanifah', 'Umar Faruq', 'Zainab Nabila',
            'Hasan Basri', 'Husna Kamila', 'Salman Alfarisi', 'Raihanah Zahra', 'Bilal Ramadhan',
            'Sumayyah Aziza', 'Hamzah Fikri', 'Layla Rahmawati', 'Ali Murtadho', 'Nadia Syakirah',
        ];

        $students = [];
        $academicList = [$groupYanbu, $groupAmtsilati, $groupTaqiyyah, $groupQuran];
        $classLevels = ['MI', 'MTs', 'MA'];
        foreach ($studentNames as $index => $name) {
            $academic = $academicList[intdiv($index, 5)];
            $levels = $levelModels[$academic->id];
            $level = $levels[$index % min(4, count($levels))];
            $student = Student::query()->create([
                'nis' => '2026'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'name' => $name,
                'status' => $index === 19 ? StudentStatus::Inactive : StudentStatus::Active,
                'address' => 'Jl. Santri No. '.($index + 1).', Kecamatan Sukamaju',
                'parent_name' => 'Bapak/Ibu '.explode(' ', $name)[0],
                'guardian_phone' => '0812'.str_pad((string) (10000000 + $index), 8, '0', STR_PAD_LEFT),
                'class_level' => $classLevels[$index % 3],
                'current_academic_group_id' => $academic->id,
                'current_level_id' => $level->id,
                'promotion_status' => 'normal',
            ]);
            $students[] = $student;
        }

        $groups = [];
        foreach ($teachingGroups as $index => [$name, $academicGroup, $teacher, $levelIndex]) {
            $group = TeachingGroup::query()->create([
                'name' => $name,
                'academic_group_id' => $academicGroup->id,
                'academic_level_id' => $levelModels[$academicGroup->id][$levelIndex]->id,
                'teacher_id' => $teacher->id,
            ]);
            $members = array_slice($students, $index * 5, 5);
            $group->students()->attach(array_map(fn (Student $s): int => $s->id, $members));
            $groups[] = $group;
        }

        // Sample test results (including retry numbering) per academic.
        $testResults = ['lulus', 'gagal', 'her', 'lulus'];
        foreach ($students as $index => $student) {
            $academic = $academicList[intdiv($index, 5)];
            $levels = $levelModels[$academic->id];
            $testName = $academic->code === 'yanbu' ? 'Tes Jilid'.' '.($index % 7 + 1) : 'Tes '.$academic->name;
            StudentTest::query()->create([
                'student_id' => $student->id,
                'academic_group_id' => $academic->id,
                'academic_level_id' => $levels[min($index % 4, count($levels) - 1)]->id,
                'teaching_group_id' => $groups[intdiv($index, 5)]->id,
                'test_name' => $testName,
                'stage' => $levels[min($index % 4, count($levels) - 1)]->name,
                'score' => (string) (65 + ($index * 7) % 35),
                'result' => $testResults[$index % count($testResults)],
                'attempt_number' => 1,
                'notes' => 'Hasil tes tahap awal.',
                'test_date' => CarbonImmutable::today()->subDays(30 - $index)->toDateString(),
                'created_by' => $akademik->id,
            ]);
        }

        // One student has a repeated same-name test (Tes ke-2).
        StudentTest::query()->create([
            'student_id' => $students[0]->id,
            'academic_group_id' => $groupYanbu->id,
            'academic_level_id' => $levelModels[$groupYanbu->id][0]->id,
            'teaching_group_id' => $groups[0]->id,
            'test_name' => 'Tes Jilid 1',
            'stage' => 'Jilid 1',
            'score' => '80',
            'result' => 'lulus',
            'attempt_number' => 2,
            'notes' => 'Ulang tes setelah perbaikan bacaan.',
            'test_date' => CarbonImmutable::today()->subDays(5)->toDateString(),
            'created_by' => $akademik->id,
        ]);

        // Sample promotion readiness for one Yanbu'a student (admin checks done, leader pending).
        $promotionChecklist = [
            ['key' => 'admin_administration', 'label' => 'Administrasi & data santri lengkap', 'role' => 'admin', 'checked' => true],
            ['key' => 'admin_tests', 'label' => 'Riwayat hasil tes akademik lengkap', 'role' => 'admin', 'checked' => true],
            ['key' => 'leader_reading', 'label' => 'Verifikasi bacaan oleh Ketua Akademik', 'role' => 'leader', 'checked' => false],
            ['key' => 'leader_readiness', 'label' => 'Kesiapan mengikuti program akademik tujuan', 'role' => 'leader', 'checked' => false],
        ];
        StudentPromotion::query()->create([
            'student_id' => $students[0]->id,
            'from_academic_group_id' => $groupYanbu->id,
            'to_academic_group_id' => $groupAmtsilati->id,
            'year' => (int) now()->year,
            'status' => 'draft',
            'checklist' => $promotionChecklist,
            'admin_by' => $admin->id,
            'admin_checked_at' => now()->subDay(),
        ]);

        // Jadwal KBM per akademik: Senin–Kamis dua sesi, Jumat & Sabtu satu sesi.
        foreach ($academicList as $index => $academic) {
            $baseStart = 7 + $index;
            foreach ([1, 2, 3, 4] as $day) {
                KbmSchedule::query()->create([
                    'academic_group_id' => $academic->id,
                    'day_of_week' => $day,
                    'start_time' => sprintf('%02d:00:00', $baseStart),
                    'end_time' => sprintf('%02d:30:00', $baseStart + 1),
                    'is_custom' => false,
                ]);
                KbmSchedule::query()->create([
                    'academic_group_id' => $academic->id,
                    'day_of_week' => $day,
                    'start_time' => sprintf('%02d:00:00', $baseStart + 2),
                    'end_time' => sprintf('%02d:30:00', $baseStart + 3),
                    'is_custom' => false,
                ]);
            }
            KbmSchedule::query()->create([
                'academic_group_id' => $academic->id,
                'day_of_week' => 5,
                'start_time' => sprintf('%02d:00:00', $baseStart),
                'end_time' => sprintf('%02d:00:00', $baseStart + 1),
                'is_custom' => false,
            ]);
            KbmSchedule::query()->create([
                'academic_group_id' => $academic->id,
                'day_of_week' => 6,
                'start_time' => sprintf('%02d:00:00', $baseStart),
                'end_time' => sprintf('%02d:30:00', $baseStart + 1),
                'is_custom' => false,
            ]);
        }

        // Jadwal khusus Ustadzah Siti Aisyah pada Senin (Amtsilati).
        KbmSchedule::query()->create([
            'teacher_id' => $pengajar2->id,
            'academic_group_id' => $groupAmtsilati->id,
            'day_of_week' => 1,
            'start_time' => '13:00:00',
            'end_time' => '14:30:00',
            'is_custom' => true,
        ]);

        $effective = app(EffectiveSchedule::class);
        $hadirNotes = [
            'Santri mengikuti pembelajaran dengan tertib dan aktif bertanya.',
            'Setoran hafalan lancar, makhraj sudah membaik.',
            'Mengerjakan tugas dengan baik dan tepat waktu.',
            'Aktif dalam diskusi kelompok dan membantu teman.',
            'Materi pertemuan sebelumnya sudah dikuasai dengan baik.',
        ];
        $alfaNotes = [
            'Tidak hadir tanpa keterangan, orang tua belum dapat dihubungi.',
            'Tidak mengikuti KBM, tidak ada surat izin.',
            'Alfa tanpa kabar, akan ditindaklanjuti Supervisor.',
        ];
        $izinNotes = [
            'Izin sakit, disertai surat keterangan dari orang tua.',
            'Izin mengikuti lomba di luar lembaga.',
            'Izin keperluan keluarga yang mendesak.',
        ];

        $studentRows = [];
        $alfaRecords = [];
        $startDate = CarbonImmutable::today()->subDays(45);

        for ($offset = 0; $offset < 45; $offset++) {
            $date = $startDate->addDays($offset);
            if ($date->dayOfWeekIso === 7) {
                continue;
            }

            foreach ($groups as $group) {
                $teacher = $group->teacher;
                foreach ($effective->forTeacherOnDate($teacher, $date, $group->academic_group_id) as $schedule) {
                    // Deterministic pseudo-random: keep some sessions empty for monitoring demo.
                    $sessionSeed = crc32($date->toDateString().'|'.$group->id.'|'.$schedule->id);
                    if ($sessionSeed % 10 === 0) {
                        continue;
                    }

                    foreach ($group->students as $student) {
                        $roll = crc32($date->toDateString().'|'.$group->id.'|'.$student->id.'|'.$schedule->id) % 100;
                        if ($student->status === StudentStatus::Inactive) {
                            continue;
                        }

                        if ($roll < 78) {
                            $status = 'hadir';
                            $notes = $hadirNotes[$roll % count($hadirNotes)];
                        } elseif ($roll < 90) {
                            $status = 'alfa';
                            $notes = $alfaNotes[$roll % count($alfaNotes)];
                        } else {
                            $status = 'izin';
                            $notes = $izinNotes[$roll % count($izinNotes)];
                        }

                        $studentRows[] = [
                            'student_id' => $student->id,
                            'teaching_group_id' => $group->id,
                            'kbm_schedule_id' => $schedule->id,
                            'recorded_by' => $teacher->id,
                            'attendance_date' => $date->toDateString(),
                            'status' => $status,
                            'notes' => $notes,
                            'setoran' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        if ($status === 'alfa' && count($alfaRecords) < 60) {
                            $alfaRecords[] = [
                                'student_id' => $student->id,
                                'teaching_group_id' => $group->id,
                                'kbm_schedule_id' => $schedule->id,
                                'recorded_by' => $teacher->id,
                                'attendance_date' => $date->toDateString(),
                                'status' => $status,
                                'notes' => $notes,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                }
            }
        }

        $materi = [
            'Jilid 1: huruf hijaiyah dan harakat',
            'Jilid 2: mad thabi\'i dan sukun',
            'Tajwid: hukum nun sukun',
            'Tahfidz: Surah Al-Mulk ayat 1-5',
            'Amtsilati: fi\'il madhi dan mudhari\'',
        ];

        foreach ($studentRows as &$row) {
            if ($row['status'] === 'hadir') {
                $seed = crc32($row['attendance_date'].'|'.$row['student_id']);
                $row['setoran'] = $materi[$seed % count($materi)];
            }
        }
        unset($row);

        foreach (array_chunk($studentRows, 200) as $chunk) {
            StudentAttendance::query()->insert($chunk);
        }

        // Teacher attendance history (mostly approved supervisor input).
        for ($offset = 30; $offset >= 1; $offset--) {
            $date = CarbonImmutable::today()->subDays($offset);
            if ($date->dayOfWeekIso === 7) {
                continue;
            }

            foreach ($teachers as $teacher) {
                $roll = crc32($date->toDateString().'|teacher|'.$teacher->id) % 100;
                $status = $roll < 88 ? AttendanceStatus::Hadir : ($roll < 95 ? AttendanceStatus::Izin : AttendanceStatus::Alfa);
                TeacherAttendance::query()->create([
                    'teacher_id' => $teacher->id,
                    'kbm_schedule_id' => null,
                    'attendance_date' => $date->toDateString(),
                    'status' => $status,
                    'reason' => $status === AttendanceStatus::Hadir ? null : ($status === AttendanceStatus::Izin ? 'Izin keperluan keluarga.' : 'Tanpa keterangan.'),
                    'source' => AttendanceSource::SupervisorInput,
                    'approval_status' => ApprovalStatus::Approved,
                    'input_by' => $supervisor->id,
                    'approved_by' => $supervisor->id,
                    'approval_notes' => null,
                ]);
            }
        }

        // Pending academic leave requests (queue for Supervisor + WA logs).
        $generalDay = CarbonImmutable::today();
        while ($generalDay->dayOfWeekIso === 7) {
            $generalDay = $generalDay->addDay();
        }
        $generalSchedules = KbmSchedule::query()->whereNull('teacher_id')->where('day_of_week', $generalDay->dayOfWeekIso)->orderBy('start_time')->get();

        $pendingLeave = TeacherAttendance::query()->create([
            'teacher_id' => $pengajar2->id,
            'kbm_schedule_id' => $generalSchedules->first()?->id,
            'attendance_date' => CarbonImmutable::today()->addDay()->toDateString(),
            'status' => AttendanceStatus::Izin,
            'reason' => 'Mengikuti kegiatan pelatihan kurikulum di luar kota.',
            'source' => AttendanceSource::AcademicRequest,
            'approval_status' => ApprovalStatus::Pending,
            'input_by' => $akademik->id,
        ]);

        $pendingLeave2 = TeacherAttendance::query()->create([
            'teacher_id' => $akademik->id,
            'kbm_schedule_id' => null,
            'attendance_date' => CarbonImmutable::today()->toDateString(),
            'status' => AttendanceStatus::Izin,
            'reason' => 'Izin keperluan keluarga (pengajuan untuk diri sendiri).',
            'source' => AttendanceSource::AcademicRequest,
            'approval_status' => ApprovalStatus::Pending,
            'input_by' => $akademik->id,
        ]);

        $decidedLeave = TeacherAttendance::query()->create([
            'teacher_id' => $pengajar3->id,
            'kbm_schedule_id' => null,
            'attendance_date' => CarbonImmutable::today()->subDays(3)->toDateString(),
            'status' => AttendanceStatus::Izin,
            'reason' => 'Izin sakit demam.',
            'source' => AttendanceSource::AcademicRequest,
            'approval_status' => ApprovalStatus::Approved,
            'input_by' => $akademik->id,
            'approved_by' => $supervisor->id,
            'approval_notes' => 'Semoga lekas sembuh, izin disetujui.',
        ]);

        $rejectedLeave = TeacherAttendance::query()->create([
            'teacher_id' => $pengajar4->id,
            'kbm_schedule_id' => null,
            'attendance_date' => CarbonImmutable::today()->subDays(5)->toDateString(),
            'status' => AttendanceStatus::Izin,
            'reason' => 'Izin menghadiri acara keluarga.',
            'source' => AttendanceSource::AcademicRequest,
            'approval_status' => ApprovalStatus::Rejected,
            'input_by' => $akademik->id,
            'approved_by' => $supervisor->id,
            'approval_notes' => 'Ditolak karena pada jam tersebut belum ada pengajar pengganti.',
        ]);

        // Sample WhatsApp logs for the pending leave request.
        foreach ([$supervisor, $supervisor2] as $index => $recipient) {
            $message = "*Permohonan Izin Pengajar — Menunggu ACC*\n"
                ."Pengajar: {$pengajar2->name}\n"
                ."Kelompok Pengajar: Halaqah Amtsilati 1\n"
                .'Jadwal: '.Fmt::schedule($pendingLeave->attendance_date, $generalSchedules->first())."\n"
                ."Alasan: {$pendingLeave->reason}\n"
                ."Diajukan oleh: {$akademik->name}\n"
                .'Status: Menunggu ACC';

            WaNotificationLog::query()->create([
                'dedup_key' => "teacher_leave:{$pendingLeave->id}:{$recipient->id}",
                'event_type' => WaEventType::TeacherLeaveRequested,
                'notifiable_type' => $pendingLeave->getMorphClass(),
                'notifiable_id' => $pendingLeave->id,
                'recipient_user_id' => $recipient->id,
                'recipient_phone' => $recipient->wa_number,
                'message' => $message,
                'status' => $index === 1 ? WaNotificationStatus::Pending : WaNotificationStatus::Sent,
                'provider_message_id' => $index === 0 ? 'wamid.demo.'.$pendingLeave->id : null,
                'attempts' => $index === 0 ? 1 : 0,
                'queued_at' => now(),
                'sent_at' => $index === 0 ? now() : null,
            ]);
        }

        WaNotificationLog::query()->create([
            'dedup_key' => "teacher_leave:{$pendingLeave2->id}:none",
            'event_type' => WaEventType::TeacherLeaveRequested,
            'notifiable_type' => $pendingLeave2->getMorphClass(),
            'notifiable_id' => $pendingLeave2->id,
            'message' => "*Permohonan Izin Pengajar — Menunggu ACC*\nPengajar: {$akademik->name}\nAlasan: {$pendingLeave2->reason}\nStatus: Menunggu ACC",
            'status' => WaNotificationStatus::Failed,
            'error_message' => 'Nomor tujuan belum terverifikasi (contoh log gagal).',
            'attempts' => 3,
            'queued_at' => now()->subMinutes(20),
            'failed_at' => now()->subMinutes(18),
        ]);

        // Sample student alfa log.
        $alfaSample = StudentAttendance::query()->where('status', 'alfa')->with(['student', 'teachingGroup.teacher', 'schedule'])->first();
        if ($alfaSample) {
            WaNotificationLog::query()->create([
                'dedup_key' => "student_alfa:{$alfaSample->id}:{$supervisor->id}",
                'event_type' => WaEventType::StudentAlfa,
                'notifiable_type' => $alfaSample->getMorphClass(),
                'notifiable_id' => $alfaSample->id,
                'recipient_user_id' => $supervisor->id,
                'recipient_phone' => $supervisor->wa_number,
                'message' => "*Pemberitahuan Alfa Santri*\nSantri: {$alfaSample->student->name} (NIS {$alfaSample->student->nis})\nKelompok Pengajar: {$alfaSample->teachingGroup->name}\nCatatan sesi: {$alfaSample->notes}",
                'status' => WaNotificationStatus::Sent,
                'provider_message_id' => 'wamid.demo.alfa.'.$alfaSample->id,
                'attempts' => 1,
                'queued_at' => now()->subDay(),
                'sent_at' => now()->subDay(),
            ]);
        }

        // Sample Telegram logs and settings.
        TelegramSetting::current();

        $alfaStudentName = e($alfaSample?->student?->name ?? 'Santri');
        $alfaGroupName = e($alfaSample?->teachingGroup?->name ?? 'Halaqah');

        $telegramSamples = [
            [TelegramEventType::LeaveSubmitted, TelegramDeliveryMode::Realtime, TelegramLogStatus::Sent, '<b>Pengajuan Izin Pengajar - Menunggu ACC</b>', ['digest_line' => e($pengajar2->name).' - menunggu ACC']],
            [TelegramEventType::StudentAlfa, TelegramDeliveryMode::Realtime, TelegramLogStatus::Sent, '<b>Santri Tercatat Alfa</b>'."\n".'Santri: '.$alfaStudentName."\n".'Kelompok: '.$alfaGroupName, ['digest_line' => 'Santri alfa tercatat']],
            [TelegramEventType::GroupChanged, TelegramDeliveryMode::Realtime, TelegramLogStatus::Failed, '<b>Perubahan Pembagian Kelompok</b>'."\n".'Kelompok pengajar Halaqah Yanbu\'a 1: 4 -> 5 santri', ['digest_line' => 'Kelompok pengajar diperbarui']],
        ];

        foreach ($telegramSamples as $index => [$event, $mode, $status, $message, $payload]) {
            TelegramNotificationLog::query()->create([
                'dedup_key' => 'demo:telegram:'.$index,
                'event_type' => $event,
                'delivery_mode' => $mode,
                'chat_id' => config('services.telegram.admin_chat_id') ?: '-1001234567890',
                'message' => $message,
                'payload' => $payload,
                'status' => $status,
                'provider_message_id' => $status === TelegramLogStatus::Sent ? 'tg.demo.'.$index : null,
                'error_message' => $status === TelegramLogStatus::Failed ? 'Chat not found (contoh log gagal).' : null,
                'attempts' => $status === TelegramLogStatus::Sent ? 1 : 3,
                'queued_at' => now()->subHours(2 - $index),
                'sent_at' => $status === TelegramLogStatus::Sent ? now()->subHours(2 - $index) : null,
                'failed_at' => $status === TelegramLogStatus::Failed ? now()->subHour() : null,
            ]);
        }

        // Supervisor coordination notes.
        SupervisorNote::query()->create([
            'author_id' => $supervisor->id,
            'note_date' => now()->toDateString(),
            'title' => 'Koordinasi pengajar pengganti',
            'content' => 'Jika Ustadzah Siti Aisyah izin, Halaqah Bilal sementara digabung dengan Halaqah Ali. Mohon konfirmasi ke Akademik sebelum KBM dimulai.',
        ]);
        SupervisorNote::query()->create([
            'author_id' => $supervisor->id,
            'note_date' => now()->subDay()->toDateString(),
            'title' => 'Tindak lanjut santri alfa',
            'content' => 'Santri dengan alfa lebih dari 3 kali bulan ini agar dihubungi orang tuanya melalui wali kelompok masing-masing.',
        ]);
        SupervisorNote::query()->create([
            'author_id' => $supervisor2->id,
            'note_date' => now()->subDays(2)->toDateString(),
            'title' => 'Pengingat absensi',
            'content' => 'Pastikan pengajar mengisi absensi santri maksimal 15 menit setelah KBM selesai.',
        ]);

        $this->command?->info('Demo data seeded. Login: admin@pptqa.test / supervisor@pptqa.test / akademik@pptqa.test / pengajar1@pptqa.test (password: password).');
    }
}
