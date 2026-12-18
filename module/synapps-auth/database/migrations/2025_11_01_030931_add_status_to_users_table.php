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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'status')) {
                // Status: 0 = Inactive, 1 = Active (default), 2 = Banned
                $table->tinyInteger('status')->default(1)->after('email_verified_at');
                $table->index('status');
            }

            if (! Schema::hasColumn('users', 'status_changed_at')) {
                // Track status changes
                $table->timestamp('status_changed_at')->nullable()->after('status');
                $table->foreignId('status_changed_by')->nullable()->after('status_changed_at')->constrained('users')->nullOnDelete();
                $table->text('status_reason')->nullable()->after('status_changed_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'status_changed_by')) {
                $table->dropForeign(['status_changed_by']);
            }

            if (Schema::hasColumn('users', 'status')) {
                $table->dropIndex(['status']);
            }

            $columns = array_filter(
                ['status', 'status_changed_at', 'status_changed_by', 'status_reason'],
                fn ($col) => Schema::hasColumn('users', $col)
            );

            if ($columns) {
                $table->dropColumn(array_values($columns));
            }
        });
    }
};
