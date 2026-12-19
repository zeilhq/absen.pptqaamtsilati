<?php

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceSource;
use App\Models\AcademicGroup;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\TeachingGroup;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withoutVite();
});

test('admin dapat membuka seluruh halaman absensi dan daftar navigasi admin', function () {
    $admin = User::factory()->admin()->create();
    AcademicGroup::factory()->create(['name' => "Yanbu'a"]);

    foreach ([
        'admin.attendance.index',
        'admin.attendance.santri',
        'admin.attendance.pengajar',
        'admin.telegram.index',
    ] as $routeName) {
        $this->actingAs($admin)->get(route($routeName))->assertOk();
    }
});

test('halaman absensi santri admin mengirim props yang valid dan mendukung filter akademik', function () {
    $admin = User::factory()->admin()->create();
    $academicA = AcademicGroup::factory()->create(['name' => "Yanbu'a"]);
    $academicB = AcademicGroup::factory()->create(['name' => 'Amtsilati']);
    $teacherA = User::factory()->pengajar()->create(['name' => 'Ustadz A']);
    $teacherB = User::factory()->pengajar()->create(['name' => 'Ustadz B']);

    $groupA = TeachingGroup::factory()->create([
        'name' => 'Halaqah A',
        'academic_group_id' => $academicA->id,
        'teacher_id' => $teacherA->id,
    ]);
    $groupB = TeachingGroup::factory()->create([
        'name' => 'Halaqah B',
        'academic_group_id' => $academicB->id,
        'teacher_id' => $teacherB->id,
    ]);

    $studentA = Student::factory()->create(['name' => 'Santri A']);
    $groupA->students()->attach($studentA->id);

    KbmSchedule::factory()->create([
        'academic_group_id' => $academicA->id,
        'day_of_week' => 4, // Kamis 2026-12-17
        'start_time' => '07:00:00',
        'end_time' => '08:30:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.santri', [
            'academic_group_id' => $academicA->id,
            'date' => '2026-12-17',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('shared/StudentAttendance')
            ->where('role', 'admin')
            ->where('selectedAcademicId', $academicA->id)
            ->has('academics', 2)
            ->has('groups', 1)
            ->where('groups.0.id', $groupA->id)
            ->has('scheduleOptions', 1)
            ->has('statusOptions', 3)
            ->where('students.0.id', $studentA->id));

    expect($groupB->id)->not->toBe($groupA->id);
});

test('admin dapat menyimpan absensi santri beserta setoran melalui rute admin', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();
    $teacher = User::factory()->pengajar()->create();
    $group = TeachingGroup::factory()->create([
        'academic_group_id' => $academic->id,
        'teacher_id' => $teacher->id,
    ]);
    $student = Student::factory()->create();
    $group->students()->attach($student->id);

    $schedule = KbmSchedule::factory()->create([
        'academic_group_id' => $academic->id,
        'day_of_week' => 4,
        'start_time' => '08:00:00',
        'end_time' => '09:30:00',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.attendance.santri.store'), [
            'teaching_group_id' => $group->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => '2026-12-17',
            'records' => [
                [
                    'student_id' => $student->id,
                    'status' => 'hadir',
                    'notes' => 'Hadir tepat waktu dan tertib',
                    'setoran' => 'Jilid 2 halaman 10',
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $attendance = StudentAttendance::query()->first();
    expect($attendance)->not->toBeNull();
    expect($attendance->recorded_by)->toBe($admin->id);
    expect($attendance->setoran)->toBe('Jilid 2 halaman 10');
});

test('admin wajib mengisi catatan saat menyimpan absensi santri', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();
    $group = TeachingGroup::factory()->create(['academic_group_id' => $academic->id]);
    $student = Student::factory()->create();
    $group->students()->attach($student->id);
    $schedule = KbmSchedule::factory()->create([
        'academic_group_id' => $academic->id,
        'day_of_week' => 4,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.attendance.santri'))
        ->post(route('admin.attendance.santri.store'), [
            'teaching_group_id' => $group->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => '2026-12-17',
            'records' => [
                ['student_id' => $student->id, 'status' => 'hadir', 'notes' => 'ab'],
            ],
        ])
        ->assertRedirect(route('admin.attendance.santri'))
        ->assertSessionHasErrors(['records.0.notes']);

    expect(StudentAttendance::count())->toBe(0);
});

test('halaman absensi pengajar admin mengirim seluruh props yang dibutuhkan tampilan', function () {
    $admin = User::factory()->admin()->create();
    $academicA = AcademicGroup::factory()->create(['name' => "Yanbu'a"]);
    $academicB = AcademicGroup::factory()->create(['name' => 'Amtsilati']);
    $teacherA = User::factory()->pengajar()->create(['name' => 'Ustadz A']);
    $teacherB = User::factory()->pengajar()->create(['name' => 'Ustadz B']);

    $academicA->teachers()->attach($teacherA->id, ['is_own_group' => true]);
    $academicB->teachers()->attach($teacherB->id, ['is_own_group' => true]);

    TeachingGroup::factory()->create(['academic_group_id' => $academicA->id, 'teacher_id' => $teacherA->id]);
    TeachingGroup::factory()->create(['academic_group_id' => $academicB->id, 'teacher_id' => $teacherB->id]);

    $scheduleA = KbmSchedule::factory()->create([
        'academic_group_id' => $academicA->id,
        'day_of_week' => 4,
        'start_time' => '07:00:00',
        'end_time' => '08:30:00',
    ]);

    TeacherAttendance::factory()->create([
        'teacher_id' => $teacherA->id,
        'kbm_schedule_id' => $scheduleA->id,
        'attendance_date' => '2026-12-17',
        'status' => 'hadir',
        'approval_status' => ApprovalStatus::Approved,
        'input_by' => $admin->id,
        'approved_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.pengajar', [
            'academic_group_id' => $academicA->id,
            'date' => '2026-12-17',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('supervisor/TeacherAttendance')
            ->where('role', 'admin')
            ->where('selectedAcademicId', $academicA->id)
            ->has('academics', 2)
            ->has('records', 1)
            ->has('days', 6)
            ->has('statusOptions', 3)
            ->has('teachers', 1)
            ->where('teachers.0.id', $teacherA->id)
            ->has('schedulesForForm.'.$teacherA->id, 1));
});

test('admin dapat mencatat absensi pengajar dengan status langsung disetujui', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();
    $teacher = User::factory()->pengajar()->create();
    $schedule = KbmSchedule::factory()->create([
        'academic_group_id' => $academic->id,
        'day_of_week' => 4,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.attendance.pengajar.store'), [
            'teacher_id' => $teacher->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => '2026-12-17',
            'status' => 'izin',
            'reason' => 'Tugas dinas luar',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $record = TeacherAttendance::query()->first();
    expect($record)->not->toBeNull();
    expect($record->status->value)->toBe('izin');
    expect($record->source)->toBe(AttendanceSource::SupervisorInput);
    expect($record->approval_status)->toBe(ApprovalStatus::Approved);
    expect($record->input_by)->toBe($admin->id);
    expect($record->approved_by)->toBe($admin->id);
});

test('peran selain admin ditolak mengakses rute absensi admin', function () {
    $supervisor = User::factory()->supervisor()->create();
    $akademik = User::factory()->akademik()->create();
    $pengajar = User::factory()->pengajar()->create();

    foreach ([$supervisor, $akademik, $pengajar] as $user) {
        $this->actingAs($user)->get(route('admin.attendance.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.attendance.santri'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.attendance.santri.store'), [])->assertForbidden();
        $this->actingAs($user)->get(route('admin.attendance.pengajar'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.attendance.pengajar.store'), [])->assertForbidden();
    }
});
