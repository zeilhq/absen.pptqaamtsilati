<?php

use App\Jobs\SendTelegramNotificationJob;
use App\Jobs\SendWaNotificationJob;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\TelegramSetting;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withoutVite();
});

test('pengajar dapat mencatat absensi santri di kelompoknya', function () {
    Queue::fake();
    $teacher = User::factory()->pengajar()->create();
    $group = TeachingGroup::factory()->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->create();
    $group->students()->attach($student->id);

    // Jadwal umum hari ini (Kamis 2026-12-17)
    $schedule = KbmSchedule::factory()->create([
        'day_of_week' => 4,
        'start_time' => '08:00:00',
        'end_time' => '09:00:00',
    ]);

    $this->actingAs($teacher)
        ->post(route('pengajar.student-attendance.store'), [
            'teaching_group_id' => $group->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => '2026-12-17',
            'records' => [
                [
                    'student_id' => $student->id,
                    'status' => 'hadir',
                    'notes' => 'Hadir tepat waktu',
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(StudentAttendance::count())->toBe(1);
    $attendance = StudentAttendance::first();
    expect($attendance->status->value)->toBe('hadir');
    expect($attendance->recorded_by)->toBe($teacher->id);
});

test('catatan wajib diisi minimal 3 karakter', function () {
    $teacher = User::factory()->pengajar()->create();
    $group = TeachingGroup::factory()->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->create();
    $group->students()->attach($student->id);
    $schedule = KbmSchedule::factory()->create(['day_of_week' => now()->dayOfWeekIso]);

    $this->actingAs($teacher)
        ->from(route('pengajar.student-attendance.index'))
        ->post(route('pengajar.student-attendance.store'), [
            'teaching_group_id' => $group->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => now()->toDateString(),
            'records' => [
                ['student_id' => $student->id, 'status' => 'hadir', 'notes' => ''],
            ],
        ])
        ->assertRedirect(route('pengajar.student-attendance.index'))
        ->assertSessionHasErrors(['records.0.notes']);

    expect(StudentAttendance::count())->toBe(0);
});

test('notifikasi alfa dikirim saat santri dicatat alfa', function () {
    Queue::fake();
    config(['services.whatsapp.enabled' => true, 'services.telegram.enabled' => true, 'services.telegram.admin_chat_id' => '123']);
    TelegramSetting::current()->update(['enabled' => true, 'chat_id' => '123']);
    User::factory()->supervisor()->withWa()->create();

    $teacher = User::factory()->pengajar()->create();
    $group = TeachingGroup::factory()->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->create();
    $group->students()->attach($student->id);
    $schedule = KbmSchedule::factory()->create(['day_of_week' => 4]);

    $this->actingAs($teacher)
        ->post(route('pengajar.student-attendance.store'), [
            'teaching_group_id' => $group->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => '2026-12-17',
            'records' => [
                ['student_id' => $student->id, 'status' => 'alfa', 'notes' => 'Tanpa keterangan'],
            ],
        ]);

    Queue::assertPushed(SendWaNotificationJob::class);
    // studentAlfa explicitly calls notify which dispatches for each chat ID
    Queue::assertPushed(SendTelegramNotificationJob::class);
});

test('pengajar tidak bisa mencatat santri di luar kelompoknya', function () {
    $teacher = User::factory()->pengajar()->create();
    $group = TeachingGroup::factory()->create(['teacher_id' => $teacher->id]);
    $otherStudent = Student::factory()->create(); // Bukan anggota group
    $schedule = KbmSchedule::factory()->create(['day_of_week' => now()->dayOfWeekIso]);

    $this->actingAs($teacher)
        ->post(route('pengajar.student-attendance.store'), [
            'teaching_group_id' => $group->id,
            'kbm_schedule_id' => $schedule->id,
            'attendance_date' => now()->toDateString(),
            'records' => [
                ['student_id' => $otherStudent->id, 'status' => 'hadir', 'notes' => 'Tes'],
            ],
        ])
        ->assertSessionHasErrors(['records']);
});
