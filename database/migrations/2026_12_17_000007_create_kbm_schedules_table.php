<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kbm_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('teaching_group_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_custom')->default(false);
            $table->timestamps();

            $table->index(['teacher_id', 'day_of_week']);
            $table->index(['teaching_group_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kbm_schedules');
    }
};
