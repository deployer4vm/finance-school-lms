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
        Schema::table('academy_assessments', function (Blueprint $table): void {
            $table->string('question_mode', 16)->default('ordered');
            $table->unsignedTinyInteger('questions_per_attempt')->nullable();
        });

        Schema::table('academy_assessment_questions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('points')->default(1);
        });
    }

    public function down(): void
    {
        if (DB::table('academy_assessments')->where('question_mode', '!=', 'ordered')->orWhere('score_policy', 'latest')->exists()
            || DB::table('academy_assessment_questions')->where('points', '!=', 1)->exists()) {
            throw new RuntimeException('Rolling back would discard assessment delivery or scoring settings.');
        }

        Schema::table('academy_assessment_questions', function (Blueprint $table): void {
            $table->dropColumn('points');
        });

        Schema::table('academy_assessments', function (Blueprint $table): void {
            $table->dropColumn(['question_mode', 'questions_per_attempt']);
        });
    }
};
