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
        if (Schema::hasColumn('roles', 'can_access_backend')) {
            return;
        }

        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('can_access_frontend')->default(true)->after('description');
            $table->boolean('can_access_backend')->default(false)->after('can_access_frontend');
        });

        // Fix existing dev and admin roles so they don't lose backend access
        DB::table('roles')->whereIn('slug', ['dev', 'admin'])
            ->update(['can_access_backend' => true]);
    }

    public function down(): void
    {
        if (! Schema::hasColumn('roles', 'can_access_backend')) {
            return;
        }

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['can_access_frontend', 'can_access_backend']);
        });
    }
};
