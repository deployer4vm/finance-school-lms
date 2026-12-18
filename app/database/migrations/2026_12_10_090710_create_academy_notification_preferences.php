<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_notification_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->boolean('live_reminders')->default(false);
            $table->timestamp('updated_at');
        });

        Schema::create('academy_live_reminders', function (Blueprint $table): void {
            $table->foreignId('registration_id')->constrained('academy_resource_registrations')->cascadeOnDelete();
            $table->timestamp('session_starts_at');
            $table->timestamp('delivered_at');
            $table->primary(['registration_id', 'session_starts_at'], 'academy_live_reminders_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_live_reminders');
        Schema::dropIfExists('academy_notification_preferences');
    }
};
