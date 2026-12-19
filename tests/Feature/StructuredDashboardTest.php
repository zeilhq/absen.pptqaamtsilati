<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentTest;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->withoutVite();
});

test('dashboard admin menampilkan ringkasan donat pengajar, alfa minimum tiga, jadwal, dan kelompok', function () {
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create(['name' => 'Santri Alfa']);
    $teacher = User::factory()->pengajar()->create(['name' => 'Pengajar Alfa']);
    $academic = AcademicGroup::factory()->create(['name' => "Yanbu'a"]);
    $group = TeachingGroup::factory()->create(['academic_group_id' => $academic->id]);

    foreach ([0, 1, 2] as $offset) {
        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'teaching_group_id' => $group->id,
            'status' => AttendanceStatus::Alfa,
            'attendance_date' => now()->subDays($offset)->toDateString(),
        ]);
        TeacherAttendance::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => AttendanceStatus::Alfa,
            'approval_status' => ApprovalStatus::Approved,
            'attendance_date' => now()->subDays($offset)->toDateString(),
        ]);
    }

    KbmSchedule::factory()->create([
        'academic_group_id' => $academic->id,
        'day_of_week' => 1,
        'start_time' => '07:00:00',
        'end_time' => '08:30:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Dashboard')
            ->where('topAlfa.0.name', 'Santri Alfa')
            ->where('topAlfa.0.total', 3)
            ->where('teacherAlfa.0.name', 'Pengajar Alfa')
            ->where('teacherAlfa.0.total', 3)
            ->where('scheduleSummary.0.name', "Yanbu'a")
            ->has('scheduleSummary.0.slots', 1)
            ->where('groupsSummary.0.students_count', 0)
            ->where('counts.academic_groups', 1));
});

test('detail santri menampilkan data pribadi, kalender setoran, dan riwayat tes per marhalah', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create(['name' => "Yanbu'a"]);
    $level = AcademicLevel::factory()->create(['academic_group_id' => $academic->id, 'name' => 'Jilid 1']);
    $student = Student::factory()->create([
        'name' => 'Ahmad',
        'nis' => '2026001',
        'address' => 'Jl. Contoh',
        'parent_name' => 'Bapak Ahmad',
        'guardian_phone' => '08123456789',
        'class_level' => 'MI',
        'current_academic_group_id' => $academic->id,
        'current_level_id' => $level->id,
        'promotion_status' => 'ready',
    ]);
    $group = TeachingGroup::factory()->create([
        'academic_group_id' => $academic->id,
        'academic_level_id' => $level->id,
    ]);
    $group->students()->attach($student->id);

    StudentAttendance::factory()->create([
        'student_id' => $student->id,
        'teaching_group_id' => $group->id,
        'status' => AttendanceStatus::Hadir,
        'setoran' => 'Jilid 1 halaman 4',
        'attendance_date' => '2026-12-10',
        'notes' => 'Lancar membaca',
    ]);
    StudentAttendance::factory()->create([
        'student_id' => $student->id,
        'teaching_group_id' => $group->id,
        'status' => AttendanceStatus::Alfa,
        'attendance_date' => '2026-12-11',
        'notes' => 'Tanpa keterangan',
    ]);
    StudentTest::factory()->create([
        'student_id' => $student->id,
        'academic_group_id' => $academic->id,
        'academic_level_id' => $level->id,
        'teaching_group_id' => $group->id,
        'test_name' => 'Tes Jilid 1',
        'attempt_number' => 2,
        'result' => 'lulus',
        'test_date' => '2026-12-12',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.students.index', [
            'student_id' => $student->id,
            'marhalah' => $academic->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'month' => '2026-12',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Students')
            ->where('students.0.name', 'Ahmad')
            ->where('students.0.promotion_status', 'ready')
            ->where('students.0.summary.hadir', 1)
            ->where('students.0.summary.alfa', 1)
            ->where('detail.student.address', 'Jl. Contoh')
            ->where('detail.student.guardian_phone', '08123456789')
            ->where('detail.summary.hadir', 1)
            ->where('detail.summary.alfa', 1)
            ->where('detail.calendar.2026-12-10.0.setoran', 'Jilid 1 halaman 4')
            ->where('detail.tests.Yanbu\'a.0.attempt_number', 2)
            ->where('detail.tests.Yanbu\'a.0.result_label', 'Lulus'));
});

test('admin dapat mereset kata sandi dan menonaktifkan akun pengajar', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->pengajar()->create();

    $this->actingAs($admin)
        ->put(route('admin.teachers.reset-password', $teacher), ['password' => 'password-baru'])
        ->assertRedirect();

    expect(Hash::check('password-baru', $teacher->fresh()->password))->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.teachers.toggle-active', $teacher))
        ->assertRedirect();

    expect($teacher->fresh()->is_active)->toBeFalse();
});

test('admin dapat melihat metrik kualitas akademik dan mengelola sub-level', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create(['name' => "Yanbu'a", 'sort_order' => 1]);
    $level = AcademicLevel::factory()->create(['academic_group_id' => $academic->id, 'name' => 'Jilid 1']);
    $group = TeachingGroup::factory()->create(['academic_group_id' => $academic->id, 'academic_level_id' => $level->id]);

    foreach ([
        ['hadir', 'Jilid 1'],
        ['hadir', 'Jilid 1'],
        ['hadir', null],
        ['alfa', null],
    ] as [$status, $setoran]) {
        StudentAttendance::factory()->create([
            'teaching_group_id' => $group->id,
            'status' => $status,
            'setoran' => $setoran,
            'attendance_date' => now()->toDateString(),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.academics.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Academics')
            ->where('academics.0.quality.hadir', 3)
            ->where('academics.0.quality.alfa', 1)
            ->where('academics.0.quality.hadir_percentage', 75)
            ->where('academics.0.quality.setoran_percentage', 66.7)
            ->where('academics.0.quality.rajin_hadir', true)
            ->where('academics.0.quality.rajin_setoran', true));

    $this->actingAs($admin)
        ->post(route('admin.academics.levels.store', $academic), ['name' => 'Jilid 2', 'order' => 2])
        ->assertRedirect();
    $newLevel = AcademicLevel::where('name', 'Jilid 2')->first();

    $this->actingAs($admin)
        ->put(route('admin.academics.levels.update', $newLevel), ['name' => 'Jilid 2 Revisi', 'order' => 2])
        ->assertRedirect();
    expect($newLevel->fresh()->name)->toBe('Jilid 2 Revisi');

    $this->actingAs($admin)
        ->delete(route('admin.academics.levels.destroy', $newLevel))
        ->assertRedirect();
    expect(AcademicLevel::find($newLevel->id))->toBeNull();

    $this->actingAs($admin)
        ->delete(route('admin.academics.levels.destroy', $level))
        ->assertRedirect();
    expect(AcademicLevel::find($level->id))->not->toBeNull();
});

test('input tes yang bernama sama untuk santri yang sama otomatis bernomor', function () {
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();
    $academic = AcademicGroup::factory()->create();

    $payload = [
        'student_id' => $student->id,
        'academic_group_id' => $academic->id,
        'test_name' => 'Tes Jilid 1',
        'result' => 'lulus',
        'score' => '85',
        'test_date' => now()->toDateString(),
    ];

    $this->actingAs($admin)->post(route('admin.tests.store'), $payload)->assertRedirect();
    $this->actingAs($admin)->post(route('admin.tests.store'), [...$payload, 'result' => 'her'])->assertRedirect();

    expect(StudentTest::query()->orderBy('attempt_number')->pluck('attempt_number')->all())->toBe([1, 2]);
    expect(StudentTest::query()->pluck('result')->all())->toBe(['lulus', 'her']);

    $this->actingAs($admin)
        ->get(route('admin.tests.index', ['academic_group_id' => $academic->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Tests')
            ->where('academics.0.stats.lulus', 1)
            ->where('academics.0.stats.her', 1)
            ->where('tests.0.attempt_number', 2));
});

test('semua halaman utama menu admin dapat dibuka', function () {
    $admin = User::factory()->admin()->create();

    foreach ([
        'admin.dashboard',
        'admin.students.index',
        'admin.teachers.index',
        'admin.academics.index',
        'admin.groups.index',
        'admin.schedules.index',
        'admin.tests.index',
        'admin.promotions.index',
        'admin.reports.index',
        'admin.ai-agent.index',
    ] as $routeName) {
        $this->actingAs($admin)->get(route($routeName))->assertOk();
    }
});

test('jadwal KBM dapat disimpan untuk akademik tertentu', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'academic_group_id' => $academic->id,
            'day_of_week' => 2,
            'start_time' => '08:00',
            'end_time' => '09:30',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $schedule = KbmSchedule::first();
    expect($schedule->academic_group_id)->toBe($academic->id);
});
