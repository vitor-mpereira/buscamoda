<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            $table->string('object_key')->unique();
            $table->char('checksum', 64);
            $table->string('mime');
            $table->integer('width');
            $table->integer('height');
            $table->integer('sort_order')->default(0);
            $table->string('origin');
            $table->timestampTz('authorized_at')->nullable();
            $table->timestampsTz();
            $table->index(['offer_id', 'sort_order']);
        });

        DB::statement('ALTER TABLE offer_images ADD CONSTRAINT offer_images_dimensions_check CHECK (width > 0 AND height > 0 AND sort_order >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_images');
    }
};
