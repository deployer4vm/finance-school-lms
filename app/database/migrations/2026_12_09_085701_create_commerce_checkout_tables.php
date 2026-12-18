<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commerce_offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->nullable()->unique()->constrained('academy_courses')->restrictOnDelete();
            $table->foreignId('learning_path_id')->nullable()->unique()->constrained('academy_learning_paths')->restrictOnDelete();
            $table->boolean('is_published')->default(false);
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedInteger('access_days')->nullable();
            $table->timestamps();
        });

        Schema::create('commerce_orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('product_type', 20);
            $table->string('product_key', 160);
            $table->string('status', 20);
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            $table->json('product_snapshot');
            $table->foreignId('subscription_id')->nullable()->constrained('commerce_subscriptions')->restrictOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('access_starts_at')->nullable();
            $table->timestamp('access_ends_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'product_type', 'product_key', 'status'], 'commerce_order_lookup');
            $table->index(['status', 'created_at']);
        });

        Schema::create('commerce_order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('commerce_orders')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('provider', 40);
            $table->string('reference', 120);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['provider', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commerce_order_events');
        Schema::dropIfExists('commerce_orders');
        Schema::dropIfExists('commerce_offers');
    }
};
