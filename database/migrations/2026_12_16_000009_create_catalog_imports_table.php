<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_imports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_type')->default('csv');
            $table->string('storage_key')->unique();
            $table->char('idempotency_key', 64);
            $table->boolean('allow_unkeyed')->default(false);
            $table->string('status')->default('pending');
            $table->jsonb('totals')->default('[]');
            $table->jsonb('result_rows')->default('[]');
            $table->jsonb('batch_error')->nullable();
            $table->integer('attempts')->default(0);
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['supplier_id', 'idempotency_key']);
        });

        DB::statement("ALTER TABLE catalog_imports ADD CONSTRAINT catalog_imports_status_check CHECK (status IN ('pending', 'processing', 'completed', 'partial', 'failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_imports');
    }
};
