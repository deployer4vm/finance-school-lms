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
        if (! Schema::hasTable('academy_question_bank_items')) {
            Schema::create('academy_question_bank_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
                // Kept as copy provenance even when the source question is deleted.
                $table->unsignedBigInteger('source_question_id')->nullable();
                $table->string('category', 80)->nullable();
                $table->string('visibility', 12)->default('private');
                $table->boolean('archived')->default(false);
                $table->text('prompt');
                $table->json('choices');
                $table->unsignedTinyInteger('correct_index');
                $table->text('explanation')->nullable();
                $table->timestamps();
                $table->unique(['owner_id', 'source_question_id'], 'academy_question_bank_owner_source_unique');
                $table->index(['owner_id', 'archived']);
                $table->index(['visibility', 'archived', 'category']);
            });
        }

        if (! Schema::hasColumn('academy_assessment_questions', 'bank_item_id')) {
            Schema::table('academy_assessment_questions', function (Blueprint $table): void {
                $table->foreignId('bank_item_id')->nullable()->constrained('academy_question_bank_items')->nullOnDelete();
            });
        }

        if (! Schema::hasIndex('academy_assessment_questions', 'academy_assessment_question_bank_unique')) {
            Schema::table('academy_assessment_questions', function (Blueprint $table): void {
                $table->unique(['assessment_id', 'bank_item_id'], 'academy_assessment_question_bank_unique');
            });
        }
    }

    public function down(): void
    {
        if (DB::table('academy_question_bank_items')->exists()) {
            throw new RuntimeException('Rolling back would remove saved question bank records.');
        }

        Schema::table('academy_assessment_questions', function (Blueprint $table): void {
            $table->dropUnique('academy_assessment_question_bank_unique');
            $table->dropConstrainedForeignId('bank_item_id');
        });
        Schema::dropIfExists('academy_question_bank_items');
    }
};
