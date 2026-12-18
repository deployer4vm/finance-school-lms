<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('api_devices')) {
            return;
        }

        Schema::create('api_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('device_id', 64)->unique(); // Unique device identifier
            $table->string('device_name'); // User-friendly device name (e.g., "iPhone 14 Pro")
            $table->string('device_type', 50)->nullable(); // mobile, tablet, desktop
            $table->string('platform', 50)->nullable(); // iOS, Android, Web
            $table->string('os_version')->nullable(); // Operating system version
            $table->string('app_version')->nullable(); // App version
            $table->string('ip_address', 45); // Last known IP address
            $table->text('user_agent')->nullable(); // Last known user agent
            $table->timestamp('last_active_at')->nullable(); // Last token refresh
            $table->boolean('is_trusted')->default(false); // Future: trusted device flag
            $table->timestamps();

            // Indexes for performance
            $table->index('user_id');
            $table->index('device_id');
            $table->index('last_active_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_devices');
    }
};
