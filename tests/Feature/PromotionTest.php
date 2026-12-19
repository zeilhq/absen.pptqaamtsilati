<?php

use App\Jobs\SendTelegramNotificationJob;
use App\Models\AcademicGroup;
use App\Models\AcademicLevel;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Models\TeachingGroup;
use App\Models\TelegramNotificationLog;
use App\Models\TelegramSetting;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withoutVite();
});

function promotionSetup(): array
{
    $leader = User::factory()->akademik()->create();
    $destLeader = User::factory()->akademik()->create(['telegram_chat_id' => 'leader-chat']);
    $yanbu = AcademicGroup::factory()->create(['name' => "Yanbu'a", 'code' => 'yanbu', 'leader_id' => $leader->id]);
    $amtsilati = AcademicGroup::factory()->create(['name' => 'Amtsilati', 'code' => 'amtsilati', 'leader_id' => $destLeader->id]);
    $yanbuLevel = AcademicLevel::factory()->create(['academic_group_id' => $yanbu->id, 'name' => 'Jilid 1', 'order' => 1]);
    $amtsilatiLevel = AcademicLevel::factory()->create(['academic_group_id' => $amtsilati->id, 'name' => 'Amtsilati 1', 'order' => 1]);

    $student = Student::factory()->create([
        'current_academic_group_id' => $yanbu->id,
        'current_level_id' => $yanbuLevel->id,
    ]);
    $oldGroup = TeachingGroup::factory()->create(['academic_group_id' => $yanbu->id]);
    $oldGroup->students()->attach($student->id);

    return compact('leader', 'destLeader', 'yanbu', 'amtsilati', 'yanbuLevel', 'amtsilatiLevel', 'student', 'oldGroup');
}

test('checklist kenaikan disimpan per peran lalu pindahkan memindahkan santri dan memberi tahu ketua tujuan', function () {
    Queue::fake();
    config(['services.telegram.enabled' => true, 'services.telegram.admin_chat_id' => 'admin-chat']);
    TelegramSetting::current()->update(['enabled' => true, 'chat_id' => 'admin-chat']);

    $admin = User::factory()->admin()->create();
    ['leader' => $leader, 'destLeader' => $destLeader, 'yanbu' => $yanbu, 'amtsilati' => $amtsilati, 'amtsilatiLevel' => $amtsilatiLevel, 'student' => $student, 'oldGroup' => $oldGroup] = promotionSetup();

    $allChecked = [
        ['key' => 'admin_administration', 'checked' => true],
        ['key' => 'admin_tests', 'checked' => true],
        ['key' => 'leader_reading', 'checked' => true],
        ['key' => 'leader_readiness', 'checked' => true],
    ];

    $this->actingAs($admin)
        ->get(route('admin.promotions.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Promotions')
            ->where('students.0.student_id', $student->id)
            ->where('students.0.to_academic_group', 'Amtsilati')
            ->where('students.0.destination_leader', $destLeader->name));

    $this->actingAs($admin)
        ->put(route('admin.promotions.update', $student), ['checklist' => $allChecked, 'notes' => 'Berkas lengkap'])
        ->assertRedirect();

    $record = StudentPromotion::query()->first();
    expect($record)->not->toBeNull();
    /** @var array<string, bool> $adminChecked */
    $adminChecked = collect($record->checklist)->pluck('checked', 'key')->all();
    expect($adminChecked)->toMatchArray([
        'admin_administration' => true,
        'admin_tests' => true,
        'leader_reading' => false,
        'leader_readiness' => false,
    ]);
    expect($student->fresh()->promotion_status)->toBe('normal');

    // Belum siap: tombol pindahkan tidak boleh mengeksekusi.
    $this->actingAs($admin)
        ->from(route('admin.promotions.index'))
        ->post(route('admin.promotions.promote', $student))
        ->assertRedirect(route('admin.promotions.index'))
        ->assertSessionHas('error');
    expect($student->fresh()->current_academic_group_id)->toBe($yanbu->id);

    $this->actingAs($leader)
        ->put(route('akademik.promotions.update', $student), ['checklist' => $allChecked, 'notes' => 'Sudah diverifikasi'])
        ->assertRedirect();

    $record->refresh();
    $leaderChecked = collect($record->checklist)->pluck('checked', 'key')->all();
    expect($leaderChecked)->toMatchArray([
        'admin_administration' => true,
        'admin_tests' => true,
        'leader_reading' => true,
        'leader_readiness' => true,
    ]);
    expect($student->fresh()->promotion_status)->toBe('ready');

    $this->actingAs($admin)
        ->post(route('admin.promotions.promote', $student))
        ->assertRedirect();

    $student->refresh();
    $record->refresh();

    expect($student->current_academic_group_id)->toBe($amtsilati->id);
    expect($student->current_level_id)->toBe($amtsilatiLevel->id);
    expect($student->promotion_status)->toBe('promoted');
    expect($oldGroup->students()->whereKey($student->id)->exists())->toBeFalse();
    expect($record->status)->toBe('promoted');
    expect($record->promoted_at)->not->toBeNull();
    expect(TelegramNotificationLog::query()->where('chat_id', 'leader-chat')->exists())->toBeTrue();
    Queue::assertPushed(SendTelegramNotificationJob::class);
});

test('ketua akademik tidak dapat mengisi checklist santri dari akademik lain', function () {
    $admin = User::factory()->admin()->create();
    ['leader' => $leader, 'student' => $student] = promotionSetup();

    $other = AcademicGroup::factory()->create(['name' => 'Taqiyyah', 'code' => 'taqiyyah']);
    Student::factory()->create(['current_academic_group_id' => $other->id]);

    $this->actingAs($leader)
        ->put(route('akademik.promotions.update', Student::query()->where('current_academic_group_id', $other->id)->firstOrFail()), [
            'checklist' => [['key' => 'leader_reading', 'checked' => true]],
        ])
        ->assertForbidden();

    $this->actingAs($leader)
        ->get(route('akademik.promotions.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Promotions')
            ->has('students', 1)
            ->where('students.0.student_id', $student->id));

    expect($admin->isAdmin())->toBeTrue();
});
