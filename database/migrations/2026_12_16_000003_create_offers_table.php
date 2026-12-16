<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('external_sku')->nullable();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('color')->nullable();
            $table->string('material')->nullable();
            $table->string('size_info')->nullable();
            $table->integer('unit_price_cents')->nullable();
            $table->char('currency', 3)->default('BRL');
            $table->integer('min_order_qty')->nullable();
            $table->string('availability')->default('unknown');
            $table->string('status')->default('draft');
            $table->text('source_url')->nullable();
            $table->timestampTz('observed_at')->nullable();
            $table->timestampTz('last_confirmed_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampsTz();
            $table->unique(['supplier_id', 'external_sku']);
            $table->index(['category_id', 'status']);
            $table->index(['status', 'expires_at']);
            $table->index('unit_price_cents');
        });

        DB::statement('ALTER TABLE offers ADD CONSTRAINT offers_price_check CHECK (unit_price_cents >= 0)');
        DB::statement('ALTER TABLE offers ADD CONSTRAINT offers_min_order_check CHECK (min_order_qty > 0)');
        DB::statement("ALTER TABLE offers ADD CONSTRAINT offers_currency_check CHECK (currency = 'BRL')");
        DB::statement("ALTER TABLE offers ADD CONSTRAINT offers_availability_check CHECK (availability IN ('available', 'unavailable', 'unknown'))");
        DB::statement("ALTER TABLE offers ADD CONSTRAINT offers_status_check CHECK (status IN ('draft', 'published', 'paused', 'archived'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
