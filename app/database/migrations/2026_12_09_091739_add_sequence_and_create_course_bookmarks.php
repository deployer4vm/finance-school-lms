<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('academy_learning_path_versions', 'ordered_progress')) {
            Schema::table('academy_learning_path_versions', function (Blueprint $table): void {
                $table->boolean('ordered_progress')->default(false);
            });
        }

        if (! Schema::hasColumn('commerce_offers', 'free_enrollment_limit')) {
            Schema::table('commerce_offers', function (Blueprint $table): void {
                $table->unsignedInteger('free_enrollment_limit')->nullable();
                $table->timestamp('free_enrollment_closes_at')->nullable();
            });
        }

        Schema::create('academy_course_bookmarks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('academy_courses')->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->unique(['user_id', 'course_id'], 'course_bookmark_owner_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_course_bookmarks');
        Schema::table('commerce_offers', function (Blueprint $table): void {
            $table->dropColumn(['free_enrollment_limit', 'free_enrollment_closes_at']);
        });
        Schema::table('academy_learning_path_versions', function (Blueprint $table): void {
            $table->dropColumn('ordered_progress');
        });
    }
};
