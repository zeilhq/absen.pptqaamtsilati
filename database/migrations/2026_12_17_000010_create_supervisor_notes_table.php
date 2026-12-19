<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supervisor_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->date('note_date');
            $table->string('title')->nullable();
            $table->text('content');
            $table->timestamps();

            $table->index('note_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisor_notes');
    }
};
