<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_group_teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_group_id')->constrained('teaching_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['teaching_group_id', 'user_id']);
        });

        $now = now();
        $rows = DB::table('teaching_groups')
            ->whereNotNull('teacher_id')
            ->select('id', 'teacher_id')
            ->get();

        foreach ($rows as $row) {
            DB::table('teaching_group_teachers')->insertOrIgnore([
                'teaching_group_id' => $row->id,
                'user_id' => $row->teacher_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_group_teachers');
    }
};
