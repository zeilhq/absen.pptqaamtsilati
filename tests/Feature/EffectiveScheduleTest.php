<?php

use App\Models\AcademicGroup;
use App\Models\KbmSchedule;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\EffectiveSchedule;
use Carbon\CarbonImmutable;

test('jadwal efektif mengikuti akademik kelompok dan jadwal khusus akademik menggantikan jadwal akademik', function () {
    $teacher = User::factory()->pengajar()->create();
    $academicA = AcademicGroup::factory()->create();
    $academicB = AcademicGroup::factory()->create();

    TeachingGroup::factory()->create(['academic_group_id' => $academicA->id, 'teacher_id' => $teacher->id]);
    TeachingGroup::factory()->create(['academic_group_id' => $academicB->id, 'teacher_id' => $teacher->id]);

    KbmSchedule::factory()->create([
        'academic_group_id' => $academicA->id,
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '09:30:00',
    ]);
    $overrideA = KbmSchedule::factory()->custom($teacher->id)->create([
        'academic_group_id' => $academicA->id,
        'day_of_week' => 1,
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
    ]);
    $baseB = KbmSchedule::factory()->create([
        'academic_group_id' => $academicB->id,
        'day_of_week' => 1,
        'start_time' => '13:00:00',
        'end_time' => '14:30:00',
    ]);
    $tuesdayB = KbmSchedule::factory()->create([
        'academic_group_id' => $academicB->id,
        'day_of_week' => 2,
        'start_time' => '13:00:00',
        'end_time' => '14:30:00',
    ]);

    $service = app(EffectiveSchedule::class);
    $monday = CarbonImmutable::parse('2026-12-14');

    expect($service->forTeacherOnDate($teacher, $monday, $academicA->id)->pluck('id')->all())
        ->toBe([$overrideA->id]);

    expect($service->forTeacherOnDate($teacher, $monday, $academicB->id)->pluck('id')->all())
        ->toBe([$baseB->id]);

    expect($service->forTeacherOnDate($teacher, $monday)->pluck('id')->all())
        ->toBe([$overrideA->id, $baseB->id]);

    expect($service->forTeacherOnDate($teacher, $monday->addDay(), $academicA->id)->pluck('id')->all())
        ->toBe([]);

    expect($service->forTeacherOnDate($teacher, $monday->addDay(), $academicB->id)->pluck('id')->all())
        ->toBe([$tuesdayB->id]);
});

test('jadwal khusus menggantikan jadwal umum hanya pada hari yang sama', function () {
    $teacher = User::factory()->pengajar()->create();

    $generalMonday = KbmSchedule::factory()->create([
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '09:30:00',
    ]);
    $generalTuesday = KbmSchedule::factory()->create([
        'day_of_week' => 2,
        'start_time' => '08:00:00',
        'end_time' => '09:30:00',
    ]);
    $customMonday = KbmSchedule::factory()->custom($teacher->id)->create([
        'day_of_week' => 1,
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
    ]);

    $service = app(EffectiveSchedule::class);
    $monday = CarbonImmutable::parse('2026-12-14');
    $tuesday = CarbonImmutable::parse('2026-12-15');

    expect($service->forTeacherOnDate($teacher, $monday)->pluck('id')->all())
        ->toBe([$customMonday->id]);

    expect($service->forTeacherOnDate($teacher, $tuesday)->pluck('id')->all())
        ->toBe([$generalTuesday->id]);

    expect($generalMonday->is_custom)->toBeFalse();
});

test('jadwal efektif seluruh pengajar memakai jadwal khusus masing-masing', function () {
    $customTeacher = User::factory()->pengajar()->create();
    $generalTeacher = User::factory()->pengajar()->create();

    KbmSchedule::factory()->create(['day_of_week' => 3, 'start_time' => '08:00:00', 'end_time' => '09:00:00']);
    $custom = KbmSchedule::factory()->custom($customTeacher->id)->create(['day_of_week' => 3, 'start_time' => '13:00:00', 'end_time' => '14:00:00']);

    $rows = collect(app(EffectiveSchedule::class)->forDate(CarbonImmutable::parse('2026-12-16')))
        ->keyBy(fn (array $row): int => $row['teacher']->id);

    expect($rows[$customTeacher->id]['schedules']->pluck('id')->all())->toBe([$custom->id]);
    expect($rows[$generalTeacher->id]['schedules'])->toHaveCount(1);
    expect($rows[$generalTeacher->id]['schedules']->first()->is_custom)->toBeFalse();
});
