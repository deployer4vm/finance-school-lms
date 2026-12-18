<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_daily_quizzes', function (Blueprint $table): void {
            $table->id();
            $table->date('quiz_date')->unique();
            $table->text('question');
            $table->json('choices');
            $table->unsignedTinyInteger('correct_index');
            $table->text('explanation')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
        Schema::create('academy_daily_quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_quiz_id')->constrained('academy_daily_quizzes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('answer_index');
            $table->boolean('is_correct');
            $table->timestamps();
            $table->unique(['user_id', 'daily_quiz_id'], 'daily_quiz_attempt_unique');
        });
        Schema::create('academy_sponsorship_programs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->string('title', 160);
            $table->string('sponsor_reference', 160)->nullable();
            $table->string('status', 20);
            $table->unsignedInteger('capacity');
            $table->unsignedSmallInteger('access_days')->nullable();
            $table->boolean('show_public_report')->default(false);
            $table->timestamps();
        });
        Schema::create('academy_sponsorship_awards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sponsorship_program_id')->constrained('academy_sponsorship_programs', indexName: 'sponsor_award_program_fk')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('awarded_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['sponsorship_program_id', 'user_id'], 'sponsor_award_participant');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_sponsorship_awards');
        Schema::dropIfExists('academy_sponsorship_programs');
        Schema::dropIfExists('academy_daily_quiz_attempts');
        Schema::dropIfExists('academy_daily_quizzes');
    }
};
