<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            $table->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('useful')->nullable();
            $table->string('reason_code', 32)->nullable();
            $table->text('message')->nullable();
            $table->string('moderation_status', 20)->nullable();
            $table->timestampsTz();
            $table->index(['moderation_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
