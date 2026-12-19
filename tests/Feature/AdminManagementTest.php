<?php

use App\Models\AcademicGroup;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingGroup;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('admin dapat mengelola pengajar dan menormalisasi nomor WA', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.teachers.store'), [
            'name' => 'Ustadz Baru',
            'username' => 'ustadz-baru', // alpha_dash
            'email' => 'baru@example.test',
            'role' => 'pengajar',
            'wa_number' => '0812-3456-7890',
            'password' => 'password123',
        ])
        ->assertRedirect();

    $user = User::where('username', 'ustadz-baru')->first();
    expect($user)->not->toBeNull();
    expect($user->wa_number)->toBe('6281234567890');
});

test('admin dapat mengubah anggota kelompok pengajar', function () {
    $admin = User::factory()->admin()->create();
    $group = TeachingGroup::factory()->create();
    $student = Student::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.groups.teaching.students', $group), [
            'student_ids' => [$student->id],
        ])
        ->assertRedirect();

    expect($group->students()->count())->toBe(1);
    expect($group->students()->first()->id)->toBe($student->id);
});

test('admin dapat menambah jadwal KBM untuk akademik', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'academic_group_id' => $academic->id,
            'day_of_week' => 1,
            'start_time' => '07:00',
            'end_time' => '08:30',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $schedule = KbmSchedule::first();
    expect($schedule->academic_group_id)->toBe($academic->id);
    expect($schedule->teacher_id)->toBeNull();
    expect($schedule->is_custom)->toBeFalse();
    expect($schedule->start_time)->toBe('07:00:00');
});

test('jadwal KBM wajib memiliki akademik', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.schedules.index'))
        ->post(route('admin.schedules.store'), [
            'day_of_week' => 1,
            'start_time' => '07:00',
            'end_time' => '08:30',
        ])
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHasErrors('academic_group_id');

    expect(KbmSchedule::count())->toBe(0);
});

test('jadwal KBM tidak dapat dihapus jika sudah ada riwayat absensi', function () {
    $admin = User::factory()->admin()->create();
    $schedule = KbmSchedule::factory()->create();
    StudentAttendance::factory()->create(['kbm_schedule_id' => $schedule->id]);

    $this->actingAs($admin)
        ->from(route('admin.schedules.index'))
        ->delete(route('admin.schedules.destroy', $schedule))
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHasErrors(['schedule']);

    expect(KbmSchedule::count())->toBe(1);
});
