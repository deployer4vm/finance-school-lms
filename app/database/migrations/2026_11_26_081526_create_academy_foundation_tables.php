<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('academy_courses', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('slug')->unique();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('academy_course_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('title');
            $table->text('overview')->nullable();
            $table->json('completion_rules')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'version']);
            $table->unique(['id', 'course_id'], 'course_version_owner');
        });
        Schema::create('academy_course_instructors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });
        Schema::create('academy_course_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_version_id')->constrained('academy_course_versions')->restrictOnDelete();
            $table->string('title');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['course_version_id', 'position']);
        });
        Schema::create('academy_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_module_id')->constrained('academy_course_modules')->restrictOnDelete();
            $table->string('title');
            $table->enum('type', ['reading', 'document', 'video', 'audio', 'quiz', 'assignment', 'live']);
            $table->longText('body')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('mandatory')->default(true);
            $table->boolean('is_preview')->default(false);
            $table->json('config')->nullable();
            $table->timestamps();
            $table->index(['course_module_id', 'position']);
        });
        Schema::create('academy_learning_paths', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('slug')->unique();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('academy_learning_path_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_path_id')->constrained('academy_learning_paths')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('title');
            $table->text('overview')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['learning_path_id', 'version'], 'learning_path_version_number');
        });
        Schema::create('academy_learning_path_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_path_version_id')->constrained('academy_learning_path_versions')->restrictOnDelete();
            $table->foreignId('course_version_id')->constrained('academy_course_versions')->restrictOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('mandatory')->default(true);
            $table->timestamps();
            $table->unique(['learning_path_version_id', 'course_version_id'], 'path_course_version_unique');
        });
        Schema::create('academy_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->unsignedBigInteger('course_version_id');
            $table->enum('status', ['active', 'in_progress', 'completed', 'suspended', 'cancelled'])->default('active');
            $table->unsignedTinyInteger('active_slot')->nullable()->default(1);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_id', 'active_slot'], 'one_current_course_enrollment');
            $table->foreign(['course_version_id', 'course_id'], 'enrollment_course_version_owner')
                ->references(['id', 'course_id'])->on('academy_course_versions')->restrictOnDelete();
        });
        Schema::create('commerce_subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->char('currency', 3)->nullable();
            $table->unsignedBigInteger('amount_minor')->nullable();
            $table->unsignedInteger('period_days')->nullable();
            $table->timestamps();
        });
        Schema::create('commerce_plan_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained('commerce_subscription_plans')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['subscription_plan_id', 'course_id'], 'subscription_plan_course_unique');
        });
        Schema::create('commerce_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('commerce_subscription_plans')->restrictOnDelete();
            $table->enum('status', ['pending', 'active', 'expired', 'cancelled'])->default('pending');
            $table->timestamp('starts_at');
            $table->timestamp('period_end');
            $table->boolean('cancel_at_period_end')->default(false);
            $table->json('plan_snapshot')->nullable();
            $table->timestamps();
            $table->unique(['id', 'user_id'], 'subscription_owner');
            $table->index(['user_id', 'status', 'period_end']);
        });
        Schema::create('academy_course_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->enum('source_kind', ['purchase', 'learning_path', 'subscription', 'free', 'manual']);
            $table->string('source_key', 100);
            $table->unsignedBigInteger('subscription_id')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_id', 'source_kind', 'source_key'], 'unique_course_access_source');
            $table->foreign(['subscription_id', 'user_id'], 'entitlement_subscription_owner')
                ->references(['id', 'user_id'])->on('commerce_subscriptions')->restrictOnDelete();
            $table->index(['user_id', 'course_id', 'revoked_at'], 'course_access_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['academy_course_entitlements', 'commerce_subscriptions', 'commerce_plan_courses', 'commerce_subscription_plans', 'academy_enrollments', 'academy_learning_path_courses', 'academy_learning_path_versions', 'academy_learning_paths', 'academy_lessons', 'academy_course_modules', 'academy_course_instructors', 'academy_course_versions', 'academy_courses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
