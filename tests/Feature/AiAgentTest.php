<?php

namespace Tests\Feature;

use App\Enums\AiActionStatus;
use App\Models\AcademicGroup;
use App\Models\AiActionLog;
use App\Models\AiConversation;
use App\Models\AiPendingAction;
use App\Models\KbmSchedule;
use App\Models\Student;
use App\Models\StudentTest;
use App\Models\User;
use App\Services\Ai\AiAgentService;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiResponse;
use App\Services\Ai\AiToolCall;
use Mockery;

test('admin dapat melakukan chat dan AI mengusulkan write tool', function () {
    config(['services.ai.enabled' => true, 'services.ai.api_key' => 'fake']);
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();

    // Mock client untuk merespons dengan tool call (schedule.save)
    $mockClient = Mockery::mock(AiClient::class);
    $mockClient->shouldReceive('chat')
        ->once()
        ->andReturn(new AiResponse(null, [
            new AiToolCall('call_123', 'schedule.save', [
                'academic_group_id' => $academic->id,
                'day_of_week' => 1,
                'start_time' => '08:00',
                'end_time' => '09:00',
            ]),
        ]));

    // Round kedua untuk penyelesaian
    $mockClient->shouldReceive('chat')
        ->once()
        ->andReturn(new AiResponse('Saya sudah menyiapkan usulan jadwal.', []));

    $this->app->instance(AiClient::class, $mockClient);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.chat'), [
            'message' => 'Tambah jadwal Senin jam 8',
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('message.content', 'Saya sudah menyiapkan usulan jadwal.')
        ->assertJsonCount(1, 'pending_actions');

    expect(AiConversation::count())->toBe(1);
    expect(AiPendingAction::count())->toBe(1);
});

test('admin dapat mengonfirmasi usulan write tool', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();
    $action = AiPendingAction::factory()->create([
        'user_id' => $admin->id,
        'tool_name' => 'schedule.save',
        'arguments' => [
            'academic_group_id' => $academic->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ],
        'status' => AiActionStatus::Pending,
        'expires_at' => now()->addMinutes(15),
    ]);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.confirm', $action));

    $response->assertStatus(200);

    $action->refresh();
    expect($action->status)->toBe(AiActionStatus::Confirmed);
    expect($action->resolved_at)->not->toBeNull();
    expect(AiActionLog::count())->toBe(1);
    expect(KbmSchedule::count())->toBe(1);
});

test('admin dapat membatalkan usulan write tool', function () {
    $admin = User::factory()->admin()->create();
    $action = AiPendingAction::factory()->create([
        'user_id' => $admin->id,
        'status' => AiActionStatus::Pending,
        'expires_at' => now()->addMinutes(15),
    ]);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.cancel', $action));

    $response->assertStatus(200);

    $action->refresh();
    expect($action->status)->toBe(AiActionStatus::Cancelled);
});

test('usulan yang kedaluwarsa tidak dapat dikonfirmasi', function () {
    $admin = User::factory()->admin()->create();
    $action = AiPendingAction::factory()->create([
        'user_id' => $admin->id,
        'status' => AiActionStatus::Pending,
        'expires_at' => now()->subMinute(),
    ]);

    app(AiAgentService::class)->expireStale();

    $response = $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.confirm', $action));

    $response->assertStatus(422);
    expect($action->fresh()->status->value)->toBe('expired');
});

test('konfirmasi usulan kedaluwarsa menandai status expired', function () {
    $admin = User::factory()->admin()->create();
    $action = AiPendingAction::factory()->create([
        'user_id' => $admin->id,
        'status' => AiActionStatus::Pending,
        'expires_at' => now()->subMinute(),
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.confirm', $action))
        ->assertStatus(422);

    expect($action->fresh()->status)->toBe(AiActionStatus::Expired);
});

test('eksekusi gagal mencatat audit dan menandai aksi failed', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();
    $action = AiPendingAction::factory()->create([
        'user_id' => $admin->id,
        'tool_name' => 'schedule.save',
        'arguments' => [
            'academic_group_id' => $academic->id,
            'teacher_id' => 999999,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ],
        'source_prompt' => 'Tambah jadwal untuk pengajar 999999',
        'status' => AiActionStatus::Pending,
        'expires_at' => now()->addMinutes(15),
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.confirm', $action))
        ->assertStatus(422);

    expect($action->fresh()->status)->toBe(AiActionStatus::Failed);

    $log = AiActionLog::query()->firstOrFail();
    expect($log->status)->toBe('failed');
    expect($log->source_prompt)->toBe('Tambah jadwal untuk pengajar 999999');
    expect(KbmSchedule::count())->toBe(0);
});

test('chat write tool mengembalikan preview nilai lama baru dan source prompt', function () {
    config(['services.ai.enabled' => true, 'services.ai.api_key' => 'fake']);
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();

    $mockClient = Mockery::mock(AiClient::class);
    $mockClient->shouldReceive('chat')
        ->once()
        ->andReturn(new AiResponse(null, [
            new AiToolCall('call_1', 'schedule.save', [
                'academic_group_id' => $academic->id,
                'day_of_week' => 1,
                'start_time' => '08:00',
                'end_time' => '09:00',
            ]),
        ]));
    $mockClient->shouldReceive('chat')
        ->once()
        ->andReturn(new AiResponse('Usulan jadwal siap diperiksa.', []));

    $this->app->instance(AiClient::class, $mockClient);

    $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.chat'), [
            'message' => 'Tambah jadwal Senin jam 8 sampai 9',
        ])
        ->assertOk()
        ->assertJsonPath('pending_actions.0.source_prompt', 'Tambah jadwal Senin jam 8 sampai 9')
        ->assertJsonPath('pending_actions.0.preview.after.Akademik', $academic->name)
        ->assertJsonPath('pending_actions.0.preview.after.Hari', 'Senin')
        ->assertJsonPath('pending_actions.0.preview.after.Jam', '08:00–09:00 WIB');

    $action = AiPendingAction::query()->firstOrFail();
    expect($action->source_prompt)->toBe('Tambah jadwal Senin jam 8 sampai 9');
    expect($action->preview['after']['Hari'])->toBe('Senin');
});

test('konfirmasi write tool mencatat audit before after source prompt', function () {
    $admin = User::factory()->admin()->create();
    $academic = AcademicGroup::factory()->create();
    $action = AiPendingAction::factory()->create([
        'user_id' => $admin->id,
        'tool_name' => 'schedule.save',
        'arguments' => [
            'academic_group_id' => $academic->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ],
        'preview' => [
            'before' => ['Hari' => 'Selasa', 'Jam' => '07:00–08:00 WIB'],
            'after' => ['Hari' => 'Senin', 'Jam' => '08:00–09:00 WIB'],
        ],
        'source_prompt' => 'Ganti jadwal ke Senin jam 8',
        'status' => AiActionStatus::Pending,
        'expires_at' => now()->addMinutes(15),
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.confirm', $action))
        ->assertOk()
        ->assertJsonPath('pending_action.source_prompt', 'Ganti jadwal ke Senin jam 8');

    $log = AiActionLog::query()->firstOrFail();
    expect($log->status)->toBe('success');
    expect($log->source_prompt)->toBe('Ganti jadwal ke Senin jam 8');
    expect($log->before)->not->toBeNull();
    expect($log->after)->not->toBeNull();
});

test('usulan student_test.save dinomori otomatis dan dieksekusi setelah konfirmasi', function () {
    config(['services.ai.enabled' => true, 'services.ai.api_key' => 'fake']);
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();
    $academic = AcademicGroup::factory()->create();

    StudentTest::factory()->create([
        'student_id' => $student->id,
        'academic_group_id' => $academic->id,
        'test_name' => 'Tes Jilid 1',
        'attempt_number' => 1,
    ]);

    $mockClient = Mockery::mock(AiClient::class);
    $mockClient->shouldReceive('chat')
        ->once()
        ->andReturn(new AiResponse(null, [
            new AiToolCall('call_test', 'student_test.save', [
                'student_id' => $student->id,
                'academic_group_id' => $academic->id,
                'test_name' => 'Tes Jilid 1',
                'result' => 'lulus',
                'score' => '90',
                'test_date' => '2026-12-17',
            ]),
        ]));
    $mockClient->shouldReceive('chat')
        ->once()
        ->andReturn(new AiResponse('Usulan hasil tes siap dikonfirmasi.', []));

    $this->app->instance(AiClient::class, $mockClient);

    $chat = $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.chat'), ['message' => 'Catat tes Jilid 1 lulus'])
        ->assertOk()
        ->assertJsonPath('pending_actions.0.tool_name', 'student_test.save')
        ->assertJsonPath('pending_actions.0.preview.before.Jumlah percobaan sebelumnya', 1)
        ->assertJsonPath('pending_actions.0.preview.after.Tes ke', 2);

    expect(StudentTest::count())->toBe(1);

    $actionId = $chat->json('pending_actions.0.id');
    $action = AiPendingAction::query()->findOrFail($actionId);

    $this->actingAs($admin)
        ->postJson(route('admin.ai-agent.confirm', $action))
        ->assertOk();

    expect(StudentTest::count())->toBe(2);
    $saved = StudentTest::query()->orderByDesc('attempt_number')->first();
    expect($saved->attempt_number)->toBe(2);
    expect($saved->result)->toBe('lulus');
    expect($saved->created_by)->toBe($admin->id);
    expect(AiActionLog::query()->where('source_prompt', 'Catat tes Jilid 1 lulus')->exists())->toBeTrue();
});
