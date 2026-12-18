<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_institutions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 120)->unique();
            $table->timestamps();
        });
        Schema::create('academy_institution_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained('academy_institutions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('role', 20);
            $table->string('cohort', 120)->nullable();
            $table->timestamps();
            $table->unique(['institution_id', 'user_id'], 'institution_member_unique');
            $table->index(['user_id', 'role']);
        });
        Schema::create('academy_institution_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained('academy_institutions')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('academy_courses')->restrictOnDelete();
            $table->unsignedInteger('capacity');
            $table->date('due_date')->nullable();
            $table->timestamps();
            $table->unique(['institution_id', 'course_id'], 'institution_course_unique');
            $table->unique(['institution_id', 'id'], 'institution_package_owner');
        });
        Schema::create('academy_institution_seats', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('institution_id');
            $table->unsignedBigInteger('package_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['package_id', 'user_id'], 'institution_seat_owner');
            $table->index(['institution_id', 'user_id']);
            $table->index(['institution_id', 'package_id']);
            $table->foreign(['institution_id', 'package_id'], 'seat_package_institution_fk')
                ->references(['institution_id', 'id'])->on('academy_institution_packages')->restrictOnDelete();
            $table->foreign(['institution_id', 'user_id'], 'seat_member_institution_fk')
                ->references(['institution_id', 'user_id'])->on('academy_institution_members')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_institution_seats');
        Schema::dropIfExists('academy_institution_packages');
        Schema::dropIfExists('academy_institution_members');
        Schema::dropIfExists('academy_institutions');
    }
};
