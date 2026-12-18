<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_practical_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_version_id')->unique()->constrained('academy_course_versions', indexName: 'practical_version_fk')->restrictOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->boolean('required')->default(false);
            $table->timestamps();
        });

        Schema::create('academy_practical_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practical_assignment_id')->constrained('academy_practical_assignments', indexName: 'practical_submission_assignment_fk')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('academy_enrollments', indexName: 'practical_submission_enrollment_fk')->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('revision');
            $table->string('status', 24);
            $table->text('response')->nullable();
            $table->string('file_path')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['practical_assignment_id', 'enrollment_id', 'revision'], 'practical_submission_revision_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_practical_submissions');
        Schema::dropIfExists('academy_practical_assignments');
    }
};
