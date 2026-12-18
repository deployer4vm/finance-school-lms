<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_institution_invitations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('institution_id')->constrained('academy_institutions')->cascadeOnDelete();
            $table->string('email');
            $table->string('cohort', 120)->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('email_requested_at')->nullable();
            $table->timestamps();

            $table->unique(['institution_id', 'email'], 'academy_institution_invitation_email');
            $table->index(['email', 'expires_at'], 'academy_institutions_invitee');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_institution_invitations');
    }
};
