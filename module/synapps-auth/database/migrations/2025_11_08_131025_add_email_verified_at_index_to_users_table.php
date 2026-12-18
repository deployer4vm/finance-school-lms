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
        $indexes = Schema::getIndexListing('users');

        if (in_array('users_email_verified_at_index', $indexes)) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Add index on email_verified_at for filtering performance
            $table->index('email_verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $indexes = Schema::getIndexListing('users');

        if (! in_array('users_email_verified_at_index', $indexes)) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['email_verified_at']);
        });
    }
};
