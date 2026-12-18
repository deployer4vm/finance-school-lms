<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['academy_course_versions', 'academy_learning_path_versions'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('category', 120)->nullable();
                $table->string('difficulty', 20)->nullable();
                $table->unsignedInteger('estimated_minutes')->nullable();
                $table->text('learning_outcomes')->nullable();
                $table->text('target_audience')->nullable();
                $table->text('prerequisites')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['category', 'difficulty', 'estimated_minutes', 'learning_outcomes', 'target_audience', 'prerequisites']);
            });
        }
    }
};
