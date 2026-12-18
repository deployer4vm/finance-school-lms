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
        if (! Schema::hasColumn('academy_assessments', 'kind')) {
            Schema::table('academy_assessments', function (Blueprint $table): void {
                $table->string('kind', 16)->default('final');
            });
        }

        if (! Schema::hasIndex('academy_assessments', 'academy_assessments_version_kind_unique')) {
            Schema::table('academy_assessments', function (Blueprint $table): void {
                $table->unique(['course_version_id', 'kind'], 'academy_assessments_version_kind_unique');
            });
        }

        if (Schema::hasIndex('academy_assessments', 'academy_assessments_course_version_id_unique')) {
            Schema::table('academy_assessments', function (Blueprint $table): void {
                $table->dropUnique(['course_version_id']);
            });
        }
    }

    public function down(): void
    {
        if (DB::table('academy_assessments')->where('kind', '!=', 'final')->exists()) {
            throw new RuntimeException('Rolling back assessment kinds would remove access to existing pretest data.');
        }

        Schema::table('academy_assessments', function (Blueprint $table): void {
            $table->unique('course_version_id');
        });
        Schema::table('academy_assessments', function (Blueprint $table): void {
            $table->dropUnique('academy_assessments_version_kind_unique');
            $table->dropColumn('kind');
        });
    }
};
