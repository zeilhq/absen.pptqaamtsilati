<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true);
            $table->string('delivery_mode', 16)->default('realtime');
            $table->string('digest_frequency', 16)->default('daily');
            $table->string('digest_time', 5)->default('17:00');
            $table->json('events')->nullable();
            $table->string('chat_id')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('telegram_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('dedup_key')->unique();
            $table->string('event_type')->index();
            $table->string('delivery_mode', 20)->default('realtime');
            $table->string('chat_id')->nullable();
            $table->text('message');
            $table->json('payload')->nullable();
            $table->string('status', 16)->default('pending');
            $table->foreignId('digest_log_id')->nullable()->constrained('telegram_notification_logs')->nullOnDelete();
            $table->string('provider_message_id')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'created_at']);
            $table->index(['status', 'delivery_mode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_notification_logs');
        Schema::dropIfExists('telegram_settings');
    }
};
