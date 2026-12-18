<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'password_changed_at')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('password_changed_at')->nullable()->after('password_change_required');
            $table->boolean('password_expiry_enabled')->default(false)->after('password_changed_at');
            $table->unsignedSmallInteger('password_expiry_days')->nullable()->after('password_expiry_enabled');
        });

        // Start every existing user's clock now so enabling expiry never locks everyone out at once
        DB::table('users')->update(['password_changed_at' => now()]);
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'password_changed_at')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['password_changed_at', 'password_expiry_enabled', 'password_expiry_days']);
        });
    }
};
