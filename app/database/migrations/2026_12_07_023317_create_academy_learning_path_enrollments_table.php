<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academy_learning_path_versions', function (Blueprint $table): void {
            $table->unique(['learning_path_id', 'id'], 'path_version_owner');
        });

        Schema::create('academy_learning_path_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('learning_path_id')->constrained('academy_learning_paths')->restrictOnDelete();
            $table->unsignedBigInteger('learning_path_version_id');
            $table->timestamps();
            $table->unique(['user_id', 'learning_path_id'], 'one_learning_path_enrollment');
            $table->index(['learning_path_id', 'learning_path_version_id'], 'path_enrollment_version_lookup');
            $table->foreign(['learning_path_id', 'learning_path_version_id'], 'path_enrollment_version_owner')
                ->references(['learning_path_id', 'id'])->on('academy_learning_path_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_learning_path_enrollments');

        Schema::table('academy_learning_path_versions', function (Blueprint $table): void {
            $table->dropUnique('path_version_owner');
        });
    }
};
