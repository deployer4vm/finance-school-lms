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
        if (Schema::hasTable('api_tokens')) {
            return;
        }

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable'); // user_id + user_type
            $table->string('name'); // Token description/device name
            $table->string('token', 64)->unique(); // SHA-256 hashed token
            $table->string('type', 20)->default('access'); // access|refresh|temporary
            $table->text('abilities')->nullable(); // JSON (unused, permissions from roles)
            $table->string('device_id', 64)->nullable(); // Link to api_devices
            $table->timestamp('last_used_at')->nullable(); // Last request timestamp
            $table->timestamp('expires_at')->nullable(); // Token expiry
            $table->timestamps();

            // Indexes for performance (morphs() already creates tokenable index)
            $table->index('type');
            $table->index('expires_at');
            $table->index('device_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
    }
};
