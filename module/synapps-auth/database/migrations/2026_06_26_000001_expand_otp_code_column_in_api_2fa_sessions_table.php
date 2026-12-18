<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('api_2fa_sessions')) {
            return;
        }

        Schema::table('api_2fa_sessions', function (Blueprint $table) {
            $table->string('otp_code', 255)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('api_2fa_sessions')) {
            return;
        }

        Schema::table('api_2fa_sessions', function (Blueprint $table) {
            $table->string('otp_code', 6)->change();
        });
    }
};
