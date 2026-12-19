<?php

use App\Jobs\SendTelegramNotificationJob;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Models\TelegramSetting;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->withoutVite();
});

test('admin dapat mengunduh laporan PDF santri dan men-trigger notifikasi Telegram', function () {
    Queue::fake();
    config(['services.telegram.enabled' => true, 'services.telegram.admin_chat_id' => '123']);
    TelegramSetting::current()->update(['enabled' => true, 'chat_id' => '123']);
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();

    $response = $this->actingAs($admin)
        ->get(route('reports.student-pdf', $student));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/pdf');
    // Filename in code is slugified, so lowercase and dashes
    $response->assertHeader('Content-Disposition', 'attachment; filename="laporan-'.$student->nis.'-'.Str::slug($student->name).'-'.now()->format('Y-m').'.pdf"');

    Queue::assertPushed(SendTelegramNotificationJob::class);
});

test('preview laporan PDF tidak mengirim notifikasi Telegram', function () {
    Queue::fake();
    config(['services.telegram.enabled' => true]);
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();

    $this->actingAs($admin)
        ->get(route('reports.student-pdf', ['student' => $student, 'preview' => 1]))
        ->assertStatus(200);

    Queue::assertNothingPushed();
});

test('pengajar hanya dapat mengunduh laporan santri di kelompoknya', function () {
    $teacher = User::factory()->pengajar()->create();
    $studentInGroup = Student::factory()->create();
    $studentOutGroup = Student::factory()->create();

    $group = TeachingGroup::factory()->create(['teacher_id' => $teacher->id]);
    $group->students()->attach($studentInGroup->id);

    $this->actingAs($teacher)
        ->get(route('reports.student-pdf', $studentInGroup))
        ->assertStatus(200);

    $this->actingAs($teacher)
        ->get(route('reports.student-pdf', $studentOutGroup))
        ->assertStatus(403);
});

test('akademik tanpa scope kelompok dapat mengunduh semua laporan santri', function () {
    $akademik = User::factory()->akademik()->create(); // Tidak punya academicGroupTeacher record
    $student = Student::factory()->create();

    $this->actingAs($akademik)
        ->get(route('reports.student-pdf', $student))
        ->assertStatus(200);
});
