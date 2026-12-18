<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('category', 20);
            $table->string('subject', 150);
            $table->text('body');
            $table->string('status', 20);
            $table->text('reply')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('academy_resources', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('kind', 24);
            $table->string('title', 160);
            $table->text('summary')->nullable();
            $table->text('content')->nullable();
            $table->string('status', 24);
            $table->foreignId('access_course_id')->nullable()->constrained('academy_courses')->restrictOnDelete();
            $table->string('attachment_path')->nullable();
            $table->string('join_url', 2048)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'kind']);
        });

        Schema::create('academy_resource_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resource_id')->constrained('academy_resources')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('registered_at');
            $table->unique(['resource_id', 'user_id'], 'resource_registration_unique');
        });

        Schema::create('academy_delivery_inputs', function (Blueprint $table): void {
            $table->string('feature', 50)->primary();
            $table->string('status', 24);
            $table->string('owner', 120)->nullable();
            $table->string('reference', 1000)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_delivery_inputs');
        Schema::dropIfExists('academy_resource_registrations');
        Schema::dropIfExists('academy_resources');
        Schema::dropIfExists('academy_support_tickets');
    }
};
