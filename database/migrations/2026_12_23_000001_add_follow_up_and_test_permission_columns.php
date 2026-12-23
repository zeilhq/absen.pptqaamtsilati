<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_attendances', function (Blueprint $table): void {
            $table->boolean('is_followed_up')->default(false)->after('setoran');
            $table->text('follow_up_notes')->nullable()->after('is_followed_up');
            $table->foreignId('followed_up_by')->nullable()->after('follow_up_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('followed_up_at')->nullable()->after('followed_up_by');
        });

        Schema::table('academic_group_teachers', function (Blueprint $table): void {
            $table->boolean('can_input_tests')->default(false)->after('is_own_group');
        });
    }

    public function down(): void
    {
        Schema::table('student_attendances', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('followed_up_by');
            $table->dropColumn(['is_followed_up', 'follow_up_notes', 'followed_up_at']);
        });

        Schema::table('academic_group_teachers', function (Blueprint $table): void {
            $table->dropColumn('can_input_tests');
        });
    }
};
