<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_substitutions', function (Blueprint $table): void {
            $table->id();
            $table->date('substitution_date');
            $table->foreignId('teaching_group_id')->constrained('teaching_groups')->cascadeOnDelete();
            $table->foreignId('original_teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('substitute_teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kbm_schedule_id')->nullable()->constrained('kbm_schedules')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['substitution_date', 'teaching_group_id'], 'ts_date_group_idx');
            $table->index(['substitution_date', 'substitute_teacher_id'], 'ts_date_sub_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_substitutions');
    }
};
