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
        if (Schema::hasColumn('users', 'totp_secret')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // TOTP Authenticator fields
            $table->text('totp_secret')->nullable()->after('two_factor_verified_at');
            $table->boolean('totp_enabled')->default(false)->after('totp_secret');
            $table->timestamp('totp_activated_at')->nullable()->after('totp_enabled');
            $table->json('totp_backup_codes')->nullable()->after('totp_activated_at');
            $table->json('totp_backup_codes_used')->nullable()->after('totp_backup_codes');

            // Add index for performance
            $table->index('totp_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'totp_secret')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['totp_enabled']);

            $table->dropColumn([
                'totp_secret',
                'totp_enabled',
                'totp_activated_at',
                'totp_backup_codes',
                'totp_backup_codes_used',
            ]);
        });
    }
};
