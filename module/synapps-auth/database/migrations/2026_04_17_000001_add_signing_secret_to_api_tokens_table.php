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
        if (Schema::hasColumn('api_tokens', 'signing_secret')) {
            return;
        }

        Schema::table('api_tokens', function (Blueprint $table) {
            $table->text('signing_secret')->nullable()->after('allowed_ips');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('api_tokens', 'signing_secret')) {
            return;
        }

        Schema::table('api_tokens', function (Blueprint $table) {
            $table->dropColumn('signing_secret');
        });
    }
};
