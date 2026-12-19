<?php

use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\AttendanceStatistics;
use App\Support\Period;

test('statistik bulanan santri menghitung ringkasan, persentase, dan tren harian', function () {
    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create();

    StudentAttendance::factory()->create([
        'student_id' => $student->id,
        'teaching_group_id' => $group->id,
        'attendance_date' => '2026-12-01',
        'status' => 'hadir',
    ]);
    StudentAttendance::factory()->create([
        'student_id' => $student->id,
        'teaching_group_id' => $group->id,
        'attendance_date' => '2026-12-02',
        'status' => 'alfa',
    ]);
    StudentAttendance::factory()->create([
        'student_id' => $student->id,
        'teaching_group_id' => $group->id,
        'attendance_date' => '2026-12-02',
        'status' => 'izin',
    ]);
    // Di luar periode (November) tidak boleh ikut dihitung.
    StudentAttendance::factory()->create([
        'student_id' => $student->id,
        'teaching_group_id' => $group->id,
        'attendance_date' => '2026-11-30',
        'status' => 'hadir',
    ]);

    $stats = app(AttendanceStatistics::class)->students([$student->id], Period::month(12, 2026));

    expect($stats['label'])->toBe('Desember 2026');
    expect($stats['summary'])->toMatchArray([
        'hadir' => 1,
        'alfa' => 1,
        'izin' => 1,
        'total' => 3,
        'hadir_percentage' => 33.3,
        'alfa_percentage' => 33.3,
        'izin_percentage' => 33.3,
    ]);
    expect($stats['trend'])->toHaveCount(31);
    expect($stats['trend'][0])->toMatchArray(['key' => 1, 'hadir' => 1, 'alfa' => 0, 'izin' => 0]);
    expect($stats['trend'][1])->toMatchArray(['key' => 2, 'hadir' => 0, 'alfa' => 1, 'izin' => 1]);
});

test('statistik tahunan mengelompokkan tren per bulan', function () {
    $student = Student::factory()->create();
    $group = TeachingGroup::factory()->create();

    foreach ([['2026-01-10', 'hadir'], ['2026-01-11', 'hadir'], ['2026-03-05', 'alfa']] as [$date, $status]) {
        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'teaching_group_id' => $group->id,
            'attendance_date' => $date,
            'status' => $status,
        ]);
    }

    $stats = app(AttendanceStatistics::class)->students([$student->id], Period::year(2026));

    expect($stats['label'])->toBe('Tahun 2026');
    expect($stats['summary'])->toMatchArray(['hadir' => 2, 'alfa' => 1, 'izin' => 0, 'total' => 3]);
    expect($stats['summary']['hadir_percentage'])->toBe(66.7);
    expect($stats['trend'])->toHaveCount(12);
    expect($stats['trend'][0])->toMatchArray(['key' => 1, 'hadir' => 2, 'alfa' => 0]);
    expect($stats['trend'][2])->toMatchArray(['key' => 3, 'hadir' => 0, 'alfa' => 1]);
});

test('statistik pengajar hanya menghitung absensi yang disetujui', function () {
    $teacher = User::factory()->pengajar()->create();
    $supervisor = User::factory()->supervisor()->create();

    TeacherAttendance::factory()->create([
        'teacher_id' => $teacher->id,
        'attendance_date' => '2026-12-03',
        'status' => 'hadir',
        'approval_status' => 'approved',
        'input_by' => $supervisor->id,
    ]);
    TeacherAttendance::factory()->create([
        'teacher_id' => $teacher->id,
        'attendance_date' => '2026-12-04',
        'status' => 'izin',
        'approval_status' => 'approved',
        'input_by' => $supervisor->id,
    ]);
    // Menunggu ACC & ditolak tidak dihitung.
    TeacherAttendance::factory()->academicRequest()->create([
        'teacher_id' => $teacher->id,
        'attendance_date' => '2026-12-05',
        'input_by' => $supervisor->id,
    ]);
    TeacherAttendance::factory()->academicRequest()->create([
        'teacher_id' => $teacher->id,
        'attendance_date' => '2026-12-06',
        'approval_status' => 'rejected',
        'input_by' => $supervisor->id,
    ]);

    $stats = app(AttendanceStatistics::class)->teachers([$teacher->id], Period::month(12, 2026));

    expect($stats['summary'])->toMatchArray([
        'hadir' => 1,
        'alfa' => 0,
        'izin' => 1,
        'total' => 2,
        'hadir_percentage' => 50.0,
        'izin_percentage' => 50.0,
    ]);
});

test('dashboard admin menampilkan statistik periode dari query string', function () {
    $this->withoutVite();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/dashboard?period=yearly&year=2026')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Dashboard')
            ->where('period.mode', 'yearly')
            ->where('period.year', 2026)
            ->where('period.label', 'Tahun 2026')
            ->has('studentStats.trend', 12)
            ->has('teacherStats.trend', 12));
});
