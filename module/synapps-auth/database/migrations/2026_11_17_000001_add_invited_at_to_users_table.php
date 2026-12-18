<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'invited_at')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Set while an emailed invitation is pending; cleared once the user has a password they chose.
            $table->timestamp('invited_at')->nullable()->after('password_change_required');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'invited_at')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('invited_at');
        });
    }
};
