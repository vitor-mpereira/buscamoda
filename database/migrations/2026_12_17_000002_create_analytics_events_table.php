<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event', 32);
            $table->string('search_type', 8)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('result_count')->nullable();
            $table->string('failure_code', 32)->nullable();
            $table->char('deduplication_key', 64)->nullable()->unique();
            $table->timestampTz('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
