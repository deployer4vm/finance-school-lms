<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fallback_routes')) {
            Schema::create('fallback_routes', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 500)->unique();             // URL path without leading slash
                $table->string('handler', 500);                    // Component FQCN, alias, or view name
                $table->string('handler_type', 20)->default('livewire'); // 'livewire', 'controller', or 'view'
                $table->string('module', 100);                     // Owning module ID
                $table->json('params')->nullable();                // Extra params merged with route params
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fallback_routes');
    }
};
