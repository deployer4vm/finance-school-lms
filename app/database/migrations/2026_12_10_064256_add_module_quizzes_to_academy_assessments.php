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
        if (! Schema::hasColumn('academy_assessments', 'course_module_id')) {
            Schema::table('academy_assessments', function (Blueprint $table): void {
                $table->foreignId('course_module_id')->nullable()->constrained('academy_course_modules')->restrictOnDelete();
                $table->boolean('required_for_completion')->default(false);
            });
        }

        if (! Schema::hasColumn('academy_assessments', 'module_scope')) {
            Schema::table('academy_assessments', function (Blueprint $table): void {
                $table->unsignedBigInteger('module_scope')->virtualAs('coalesce(course_module_id, 0)');
            });
        }

        if (! Schema::hasIndex('academy_assessments', 'academy_assessments_version_kind_module_unique')) {
            Schema::table('academy_assessments', function (Blueprint $table): void {
                $table->unique(['course_version_id', 'kind', 'module_scope'], 'academy_assessments_version_kind_module_unique');
            });
        }

        if (Schema::hasIndex('academy_assessments', 'academy_assessments_version_kind_unique')) {
            Schema::table('academy_assessments', function (Blueprint $table): void {
                $table->dropUnique('academy_assessments_version_kind_unique');
            });
        }

        if (! Schema::hasColumn('academy_assessment_questions', 'explanation')) {
            Schema::table('academy_assessment_questions', function (Blueprint $table): void {
                $table->text('explanation')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (DB::table('academy_assessments')->where('kind', 'module')->exists()) {
            throw new RuntimeException('Rolling back would remove access to existing module quizzes.');
        }

        Schema::table('academy_assessments', function (Blueprint $table): void {
            $table->unique(['course_version_id', 'kind'], 'academy_assessments_version_kind_unique');
        });
        Schema::table('academy_assessments', function (Blueprint $table): void {
            $table->dropUnique('academy_assessments_version_kind_module_unique');
            $table->dropColumn('module_scope');
        });
        Schema::table('academy_assessments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('course_module_id');
            $table->dropColumn('required_for_completion');
        });
        Schema::table('academy_assessment_questions', function (Blueprint $table): void {
            $table->dropColumn('explanation');
        });
    }
};
