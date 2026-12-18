<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academy_resources', function (Blueprint $table): void {
            $table->string('ebook_preview_path')->nullable();
        });

        Schema::table('academy_ebook_positions', function (Blueprint $table): void {
            $table->index('user_id', 'academy_ebook_positions_by_reader');
        });
    }

    public function down(): void
    {
        Schema::table('academy_ebook_positions', function (Blueprint $table): void {
            $table->dropIndex('academy_ebook_positions_by_reader');
        });

        Schema::table('academy_resources', function (Blueprint $table): void {
            $table->dropColumn('ebook_preview_path');
        });
    }
};
