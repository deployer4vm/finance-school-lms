<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_course_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->boolean('share_comment')->default(false);
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
            $table->index(['course_id', 'share_comment', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_course_reviews');
    }
};
