<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_embeddings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('image_id')->constrained('offer_images')->cascadeOnDelete();
            $table->string('model_key');
            $table->string('model_version');
            $table->char('image_checksum', 64);
            $table->vector('vector', 768)->nullable();
            $table->string('status', 16);
            $table->string('error_code', 32)->nullable();
            $table->timestampTz('indexed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['image_id', 'model_key', 'model_version']);
        });

        DB::statement("ALTER TABLE image_embeddings ADD CONSTRAINT image_embeddings_valid_result CHECK (
            (status = 'ready' AND vector IS NOT NULL AND indexed_at IS NOT NULL AND error_code IS NULL)
            OR (status = 'failed' AND vector IS NULL AND indexed_at IS NULL AND error_code IS NOT NULL)
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('image_embeddings');
    }
};
