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
        if (Schema::hasTable('api_2fa_sessions')) {
            return;
        }

        Schema::create('api_2fa_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('temp_token', 64)->unique(); // SHA-256 hashed temporary token
            $table->string('otp_code', 6); // 6-digit OTP
            $table->timestamp('otp_expires_at'); // OTP expiry (default 10 min from creation)
            $table->string('ip_address', 45); // Client IP address
            $table->text('user_agent')->nullable(); // Client user agent
            $table->string('device_name')->nullable(); // Device name from client
            $table->string('device_id')->nullable(); // Device identifier (UUID)
            $table->timestamp('created_at')->nullable(); // Session creation time

            // Indexes for performance
            $table->index('temp_token');
            $table->index('user_id');
            $table->index('otp_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_2fa_sessions');
    }
};
