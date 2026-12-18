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
        if (! Schema::hasTable('commerce_vouchers')) {
            Schema::create('commerce_vouchers', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('product_type', 20)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('discount_type', 12);
                $table->unsignedBigInteger('discount_value');
                $table->unsignedInteger('max_uses')->nullable();
                $table->timestamp('expires_at');
                $table->timestamp('disabled_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('commerce_orders', 'voucher_id')) {
            Schema::table('commerce_orders', function (Blueprint $table): void {
                $table->foreignId('voucher_id')->nullable()->constrained('commerce_vouchers')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::table('commerce_vouchers')->exists()) {
            throw new RuntimeException('Rolling back would discard voucher settings or order allocations.');
        }
        Schema::table('commerce_orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('voucher_id');
        });
        Schema::dropIfExists('commerce_vouchers');
    }
};
