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
        if (Schema::hasColumn('api_tokens', 'allowed_ips')) {
            return;
        }

        Schema::table('api_tokens', function (Blueprint $table) {
            $table->json('allowed_ips')->nullable()->after('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('api_tokens', 'allowed_ips')) {
            return;
        }

        Schema::table('api_tokens', function (Blueprint $table) {
            $table->dropColumn('allowed_ips');
        });
    }
};
