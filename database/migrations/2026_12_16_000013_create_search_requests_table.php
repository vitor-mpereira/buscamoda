<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->char('owner_hash', 64);
            $table->string('status', 16);
            $table->string('temporary_object_key')->nullable();
            $table->string('model_key');
            $table->string('model_version');
            $table->vector('vector', 768)->nullable();
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
            $table->index(['owner_hash', 'status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_requests');
    }
};
