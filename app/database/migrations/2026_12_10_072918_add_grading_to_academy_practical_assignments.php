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
        Schema::table('academy_practical_assignments', function (Blueprint $table): void {
            $table->unsignedTinyInteger('minimum_score')->nullable();
            $table->json('rubric')->nullable();
        });

        Schema::table('academy_practical_submissions', function (Blueprint $table): void {
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('grading_details')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('academy_practical_assignments')->whereNotNull('minimum_score')->orWhereNotNull('rubric')->exists()
            || DB::table('academy_practical_submissions')->whereNotNull('score')->orWhereNotNull('grading_details')->exists()) {
            throw new RuntimeException('Rolling back would discard practical assignment grading settings or scores.');
        }

        Schema::table('academy_practical_submissions', function (Blueprint $table): void {
            $table->dropColumn(['score', 'grading_details']);
        });

        Schema::table('academy_practical_assignments', function (Blueprint $table): void {
            $table->dropColumn(['minimum_score', 'rubric']);
        });
    }
};
