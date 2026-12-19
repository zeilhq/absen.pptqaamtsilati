<?php

use App\Models\AcademicGroup;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentPromotion;
use App\Models\StudentTest;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Services\RecapReportBuilder;

beforeEach(function () {
    $this->withoutVite();
});

test('admin dapat membuka halaman laporan PDF dengan filter rentang tanggal', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'type' => 'pengajar',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'include_tests' => 1,
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Reports')
            ->where('filters.type', 'pengajar')
            ->where('filters.start_date', '2026-12-01')
            ->where('filters.end_date', '2026-12-31')
            ->where('filters.include_tests', true)
            ->has('reportTypes', count(RecapReportBuilder::TYPES))
            ->has('options.students')
            ->has('options.academicGroups')
            ->has('options.teachingGroups')
            ->has('options.teachers'));
});

test('laporan rekap PDF menampilkan pratinjau inline dan unduhan attachment', function () {
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();
    $academic = AcademicGroup::factory()->create();
    $group = TeachingGroup::factory()->create(['academic_group_id' => $academic->id]);
    $group->students()->attach($student->id);

    StudentAttendance::factory()->create([
        'student_id' => $student->id,
        'teaching_group_id' => $group->id,
        'status' => 'hadir',
        'setoran' => 'Jilid 2',
        'attendance_date' => '2026-12-10',
        'notes' => 'Setoran lancar',
    ]);
    StudentTest::factory()->create([
        'student_id' => $student->id,
        'academic_group_id' => $academic->id,
        'test_date' => '2026-12-11',
    ]);
    StudentPromotion::factory()->create([
        'student_id' => $student->id,
        'from_academic_group_id' => $academic->id,
        'to_academic_group_id' => $academic->id,
        'promoted_at' => '2026-12-12 10:00:00',
        'status' => 'promoted',
    ]);

    $query = [
        'type' => 'santri',
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'include_notes' => 1,
        'include_tests' => 1,
        'include_promotions' => 1,
    ];

    $preview = $this->actingAs($admin)
        ->get(route('admin.reports.recap-pdf', [...$query, 'preview' => 1]));

    $preview->assertOk();
    $preview->assertHeader('Content-Type', 'application/pdf');
    expect($preview->headers->get('Content-Disposition'))->toStartWith('inline; filename="laporan-santri-2026-12-01-2026-12-31.pdf"');
    expect(substr($preview->getContent(), 0, 4))->toBe('%PDF');

    $download = $this->actingAs($admin)->get(route('admin.reports.recap-pdf', $query));
    $download->assertOk();
    expect($download->headers->get('Content-Disposition'))->toStartWith('attachment; filename="laporan-santri-2026-12-01-2026-12-31.pdf"');
});

test('builder rekap menghormati filter kelompok dan menyertakan data opsional', function () {
    $student = Student::factory()->create();
    $academic = AcademicGroup::factory()->create();
    $chosen = TeachingGroup::factory()->create(['academic_group_id' => $academic->id, 'name' => 'Kelompok Dipilih']);
    $other = TeachingGroup::factory()->create(['academic_group_id' => $academic->id, 'name' => 'Kelompok Lain']);

    foreach ([$chosen, $other] as $group) {
        StudentAttendance::factory()->create([
            'student_id' => $student->id,
            'teaching_group_id' => $group->id,
            'attendance_date' => '2026-12-10',
            'notes' => 'Catatan '.$group->name,
            'setoran' => 'Setoran '.$group->name,
        ]);
    }

    $data = app(RecapReportBuilder::class)->build([
        'type' => 'kelompok',
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'teaching_group_id' => $chosen->id,
        'include_notes' => true,
    ]);

    expect($data['rows'])->toHaveCount(1);
    expect($data['rows'][0]['label'])->toBe('Kelompok Dipilih');
    expect($data['notes'])->toHaveCount(1);
    expect($data['tests'])->toBe([]);
    expect($data['promotions'])->toBe([]);
});
