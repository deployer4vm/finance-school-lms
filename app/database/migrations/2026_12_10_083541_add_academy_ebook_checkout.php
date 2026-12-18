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
            $table->unsignedBigInteger('ebook_price_minor')->nullable();
            $table->boolean('ebook_sales_open')->default(true);
        });

        Schema::table('commerce_orders', function (Blueprint $table): void {
            $table->foreignId('academy_resource_id')->nullable()->constrained('academy_resources')->restrictOnDelete();
            $table->index(['user_id', 'academy_resource_id', 'status'], 'commerce_ebook_access');
        });
    }

    public function down(): void
    {
        Schema::table('commerce_orders', function (Blueprint $table): void {
            $table->dropForeign(['academy_resource_id']);
            $table->dropIndex('commerce_ebook_access');
            $table->dropColumn('academy_resource_id');
        });

        Schema::table('academy_resources', function (Blueprint $table): void {
            $table->dropColumn(['ebook_price_minor', 'ebook_sales_open']);
        });
    }
};
