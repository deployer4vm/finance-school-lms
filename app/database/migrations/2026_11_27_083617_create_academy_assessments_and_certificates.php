<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_version_id')->unique()->constrained('academy_course_versions')->restrictOnDelete();
            $table->string('title');
            $table->unsignedTinyInteger('passing_percentage');
            $table->unsignedSmallInteger('max_attempts');
            $table->unsignedInteger('cooldown_minutes');
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->string('score_policy', 20);
            $table->timestamps();
        });
        Schema::create('academy_assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('academy_assessments')->restrictOnDelete();
            $table->text('prompt');
            $table->json('choices');
            $table->unsignedTinyInteger('correct_index');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::create('academy_assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('academy_assessments')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('academy_enrollments')->restrictOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->string('status', 20)->default('in_progress');
            $table->json('snapshot');
            $table->json('answers')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedSmallInteger('correct_count')->nullable();
            $table->unsignedSmallInteger('score_basis_points')->nullable();
            $table->boolean('passed')->default(false);
            $table->timestamps();
            $table->unique(['enrollment_id', 'assessment_id', 'attempt_number'], 'assessment_attempt_sequence');
        });
        Schema::create('academy_certificates', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('number')->unique();
            $table->string('verification_token', 64)->unique();
            $table->foreignId('enrollment_id')->unique()->constrained('academy_enrollments')->restrictOnDelete();
            $table->string('student_name');
            $table->string('course_title');
            $table->unsignedInteger('course_version');
            $table->string('issuer_name');
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
        });
        Schema::create('academy_certificate_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificate_id')->constrained('academy_certificates')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_certificate_events');
        Schema::dropIfExists('academy_certificates');
        Schema::dropIfExists('academy_assessment_attempts');
        Schema::dropIfExists('academy_assessment_questions');
        Schema::dropIfExists('academy_assessments');
    }
};
