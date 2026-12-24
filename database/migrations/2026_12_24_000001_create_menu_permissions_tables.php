<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_menu_permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('role');
            $table->string('menu_key');
            $table->boolean('allowed')->default(true);
            $table->timestamps();

            $table->unique(['role', 'menu_key']);
        });

        Schema::create('user_menu_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('menu_key');
            $table->boolean('allowed')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'menu_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_menu_permissions');
        Schema::dropIfExists('role_menu_permissions');
    }
};
