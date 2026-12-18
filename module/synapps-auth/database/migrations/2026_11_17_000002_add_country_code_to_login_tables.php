<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables that record a request IP; the country is stored next to it (GeoIpService). */
    private const array TABLES = ['login_attempts', 'user_activities', 'blocked_ips'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'country_code')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                // ISO 3166-1 alpha-2, e.g. "ID"; null when unknown or GeoIP is off
                $table->char('country_code', 2)->nullable()->after('ip_address');

                if ($tableName === 'login_attempts') {
                    $table->index('country_code');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'country_code')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if ($tableName === 'login_attempts') {
                    $table->dropIndex(['country_code']);
                }

                $table->dropColumn('country_code');
            });
        }
    }
};
