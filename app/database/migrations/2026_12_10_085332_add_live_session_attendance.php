<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academy_resources', function (Blueprint $table): void {
            $table->boolean('host_required')->default(false);
            $table->timestamp('room_opened_at')->nullable();
            $table->timestamp('room_closed_at')->nullable();
        });

        Schema::table('academy_resource_registrations', function (Blueprint $table): void {
            $table->timestamp('first_join_at')->nullable();
            $table->string('attendance_status', 16)->nullable();
            $table->timestamp('attendance_marked_at')->nullable();
            $table->foreignId('attendance_marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['resource_id', 'attendance_status'], 'academy_session_attendance');
        });
    }

    public function down(): void
    {
        Schema::table('academy_resource_registrations', function (Blueprint $table): void {
            $table->dropForeign(['attendance_marked_by']);
            $table->dropIndex('academy_session_attendance');
            $table->dropColumn(['first_join_at', 'attendance_status', 'attendance_marked_at', 'attendance_marked_by']);
        });

        Schema::table('academy_resources', function (Blueprint $table): void {
            $table->dropColumn(['host_required', 'room_opened_at', 'room_closed_at']);
        });
    }
};
