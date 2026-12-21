<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kbm_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_group_id')->nullable()->constrained('academic_groups')->cascadeOnDelete();
            $table->date('holiday_date');
            $table->foreignId('kbm_schedule_id')->constrained('kbm_schedules')->cascadeOnDelete();
            $table->string('reason', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['holiday_date', 'kbm_schedule_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kbm_holidays');
    }
};
