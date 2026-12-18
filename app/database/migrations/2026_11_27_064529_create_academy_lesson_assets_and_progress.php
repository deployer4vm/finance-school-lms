<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_lesson_assets', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::table('academy_lessons', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->constrained('academy_lesson_assets')->restrictOnDelete();
        });
        Schema::create('academy_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('academy_enrollments')->restrictOnDelete();
            $table->foreignId('lesson_id')->constrained('academy_lessons')->restrictOnDelete();
            $table->unsignedInteger('last_position_seconds')->default(0);
            $table->unsignedInteger('furthest_position_seconds')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('last_seen_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_lesson_progress');
        Schema::table('academy_lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('asset_id');
        });
        Schema::dropIfExists('academy_lesson_assets');
    }
};
