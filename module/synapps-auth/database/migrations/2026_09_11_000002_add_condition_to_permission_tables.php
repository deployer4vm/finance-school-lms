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
        if (! Schema::hasColumn('role_permissions', 'condition')) {
            Schema::table('role_permissions', function (Blueprint $table) {
                $table->json('condition')->nullable()->after('sub_feature_slug');
            });
        }

        if (! Schema::hasColumn('user_permissions', 'condition')) {
            Schema::table('user_permissions', function (Blueprint $table) {
                $table->json('condition')->nullable()->after('expires_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('role_permissions', function (Blueprint $table) {
            $table->dropColumn('condition');
        });

        Schema::table('user_permissions', function (Blueprint $table) {
            $table->dropColumn('condition');
        });
    }
};
