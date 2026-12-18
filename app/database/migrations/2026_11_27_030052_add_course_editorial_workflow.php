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
        Schema::table('academy_course_versions', function (Blueprint $table) {
            $table->string('workflow_status', 20)->default('draft')->index();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
        });
        DB::table('academy_course_versions')->whereNotNull('published_at')->update(['workflow_status' => 'published']);
        Schema::create('academy_course_reviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });
        Schema::create('academy_course_workflow_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_version_id')->constrained('academy_course_versions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_course_workflow_events');
        Schema::dropIfExists('academy_course_reviewers');
        Schema::table('academy_course_versions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropIndex(['workflow_status']);
            $table->dropColumn(['workflow_status', 'submitted_at', 'reviewed_at', 'review_note']);
        });
    }
};
