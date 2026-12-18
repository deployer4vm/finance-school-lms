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
        Schema::create('academy_course_access_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('academy_courses', indexName: 'access_codes_course_fk')->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users', indexName: 'access_codes_issuer_fk')->restrictOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users', indexName: 'access_codes_revoker_fk')->restrictOnDelete();
            $table->foreignId('entitlement_id')->nullable()->unique('access_codes_entitlement_unique')
                ->constrained('academy_course_entitlements', indexName: 'access_codes_entitlement_fk')->restrictOnDelete();
            $table->string('label', 100);
            $table->char('code_hash', 64)->unique('access_codes_hash_unique');
            $table->unsignedSmallInteger('access_days');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('academy_course_access_codes')->exists()) {
            throw new RuntimeException('Rolling back would discard course access codes and their redemption history.');
        }

        Schema::dropIfExists('academy_course_access_codes');
    }
};
