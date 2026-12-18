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
            $table->unsignedSmallInteger('ebook_page_count')->nullable();
            $table->boolean('download_enabled')->default(true);
        });

        Schema::create('academy_ebook_positions', function (Blueprint $table): void {
            $table->foreignId('resource_id')->constrained('academy_resources')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('edition', 64);
            $table->unsignedSmallInteger('page');
            $table->timestamp('saved_at');
            $table->primary(['resource_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_ebook_positions');
        Schema::table('academy_resources', function (Blueprint $table): void {
            $table->dropColumn(['ebook_page_count', 'download_enabled']);
        });
    }
};
