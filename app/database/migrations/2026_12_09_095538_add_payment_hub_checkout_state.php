<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commerce_orders', function (Blueprint $table): void {
            $table->string('payment_provider', 24)->nullable();
            $table->char('hub_order_id', 26)->nullable()->unique();
            $table->text('hub_request')->nullable();
            $table->text('hub_instructions')->nullable();
            $table->timestamp('hub_checked_at')->nullable();
            $table->index(['payment_provider', 'status', 'hub_checked_at'], 'commerce_hub_reconciliation');
        });

        Schema::create('commerce_hub_events', function (Blueprint $table): void {
            $table->string('event_id', 120)->primary();
            $table->foreignId('order_id')->constrained('commerce_orders')->restrictOnDelete();
            $table->char('payload_hash', 64);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commerce_hub_events');
        Schema::table('commerce_orders', function (Blueprint $table): void {
            $table->dropUnique(['hub_order_id']);
            $table->dropIndex('commerce_hub_reconciliation');
            $table->dropColumn(['payment_provider', 'hub_order_id', 'hub_request', 'hub_instructions', 'hub_checked_at']);
        });
    }
};
