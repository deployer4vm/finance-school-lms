<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_lesson_questions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('enrollment_id')->constrained('academy_enrollments')->restrictOnDelete();
            $table->foreignId('lesson_id')->constrained('academy_lessons')->restrictOnDelete();
            $table->uuid('submission_token');
            $table->text('body');
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('shared_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'submission_token'], 'academy_lesson_question_submission');
            $table->index(['lesson_id', 'shared_at'], 'academy_lesson_question_threads');
        });

        Schema::create('academy_lesson_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained('academy_lesson_questions')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('submission_token');
            $table->text('body');
            $table->timestamps();
            $table->unique(['question_id', 'author_id', 'submission_token'], 'academy_lesson_answer_submission');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_lesson_answers');
        Schema::dropIfExists('academy_lesson_questions');
    }
};
