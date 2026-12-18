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
        Schema::table('academy_learning_path_versions', function (Blueprint $table): void {
            $table->boolean('requires_review')->default(false);
            $table->string('review_status', 20)->default('draft')->index('academy_path_review_status');
            $table->unsignedInteger('review_round')->default(0);
            $table->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('academy_learning_path_versions')->where('requires_review', true)->exists()) {
            throw new RuntimeException('Rolling back would discard learning path review requirements or decisions.');
        }

        Schema::table('academy_learning_path_versions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropIndex('academy_path_review_status');
            $table->dropColumn([
                'requires_review', 'review_status', 'review_round', 'submitted_at', 'reviewed_at', 'review_note',
            ]);
        });
    }
};
