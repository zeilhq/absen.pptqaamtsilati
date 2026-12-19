<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
            $table->string('position')->nullable();
            $table->string('division')->nullable();
            $table->text('address')->nullable();
            $table->string('telegram_chat_id')->nullable();
        });

        Schema::table('academic_groups', function (Blueprint $table) {
            $table->string('code')->nullable()->index();
            $table->unsignedBigInteger('leader_id')->nullable()->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('academic_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('parent_name')->nullable();
            $table->string('guardian_phone', 30)->nullable();
            $table->string('class_level', 10)->nullable();
            $table->unsignedBigInteger('current_academic_group_id')->nullable()->index();
            $table->unsignedBigInteger('current_level_id')->nullable()->index();
            $table->string('promotion_status', 20)->default('normal');
        });

        Schema::table('teaching_groups', function (Blueprint $table) {
            $table->unsignedBigInteger('academic_level_id')->nullable()->index();
        });

        Schema::table('kbm_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('academic_group_id')->nullable()->index();
        });

        Schema::table('student_attendances', function (Blueprint $table) {
            $table->text('setoran')->nullable();
        });

        Schema::create('student_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('academic_group_id')->nullable()->index();
            $table->unsignedBigInteger('academic_level_id')->nullable()->index();
            $table->unsignedBigInteger('teaching_group_id')->nullable()->index();
            $table->string('test_name');
            $table->string('stage')->nullable();
            $table->string('score')->nullable();
            $table->string('result', 16)->default('lulus');
            $table->unsignedInteger('attempt_number')->default(1);
            $table->text('notes')->nullable();
            $table->date('test_date');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'test_name']);
        });

        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('from_academic_group_id')->nullable();
            $table->unsignedBigInteger('to_academic_group_id')->nullable();
            $table->unsignedSmallInteger('year');
            $table->string('status', 20)->default('draft');
            $table->json('checklist')->nullable();
            $table->unsignedBigInteger('admin_by')->nullable();
            $table->unsignedBigInteger('leader_by')->nullable();
            $table->timestamp('admin_checked_at')->nullable();
            $table->timestamp('leader_checked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('promoted_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'year']);
        });

        Schema::table('ai_pending_actions', function (Blueprint $table) {
            $table->json('preview')->nullable();
            $table->text('source_prompt')->nullable();
        });

        Schema::table('ai_action_logs', function (Blueprint $table) {
            $table->text('source_prompt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_action_logs', function (Blueprint $table) {
            $table->dropColumn('source_prompt');
        });

        Schema::table('ai_pending_actions', function (Blueprint $table) {
            $table->dropColumn(['preview', 'source_prompt']);
        });

        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('student_tests');

        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropColumn('setoran');
        });
        Schema::table('kbm_schedules', function (Blueprint $table) {
            $table->dropColumn('academic_group_id');
        });
        Schema::table('teaching_groups', function (Blueprint $table) {
            $table->dropColumn('academic_level_id');
        });
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'photo_path', 'address', 'parent_name', 'guardian_phone', 'class_level',
                'current_academic_group_id', 'current_level_id', 'promotion_status',
            ]);
        });
        Schema::dropIfExists('academic_levels');
        Schema::table('academic_groups', function (Blueprint $table) {
            $table->dropColumn(['code', 'leader_id', 'sort_order']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'position', 'division', 'address', 'telegram_chat_id']);
        });
    }
};
